<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

class BookingService
{
    public const FEE = 5000;

    public function __construct(private BaseConnection $db)
    {
    }

    public function reserve(int $user, int $event, int $category, array $attendees): string
    {
        $this->expire($event);

        return $this->transaction(function () use ($user, $event, $category, $attendees): string {
            $now = date('Y-m-d H:i:s');
            $tier = $this->db->query(
                'SELECT tc.*, e.status AS event_status, e.starts_at
                 FROM ticket_categories tc JOIN events e ON e.id = tc.event_id
                 WHERE tc.id = ? AND e.id = ? FOR UPDATE',
                [$category, $event],
            )->getRowArray();
            $qty = count($attendees);
            if (! $tier || $tier['event_status'] !== 'published' || ! $tier['active']
                || $now >= $tier['starts_at'] || $now < $tier['sale_start'] || $now >= $tier['sale_end']
            ) {
                throw new DomainException('Kategori ini sedang tidak dijual.');
            }
            if ($qty < 1 || $qty > (int) $tier['max_per_order']) {
                throw new DomainException('Jumlah tiket melebihi batas pembelian.');
            }
            if ($qty > $tier['quota'] - $tier['reserved_qty'] - $tier['sold_qty']) {
                throw new DomainException('Sisa tiket tidak mencukupi.');
            }

            $subtotal = (int) $tier['price'] * $qty;
            $code = 'BK-' . strtoupper(bin2hex(random_bytes(8)));
            $minutes = max(1, min(120, (int) env('ticketin.bookingMinutes', 15)));
            $this->db->table('bookings')->insert([
                'code' => $code, 'user_id' => $user, 'event_id' => $event, 'subtotal' => $subtotal,
                'admin_fee' => self::FEE, 'total_amount' => $subtotal + self::FEE, 'created_at' => $now,
                'expired_at' => date('Y-m-d H:i:s', time() + 60 * $minutes),
            ]);
            $id = $this->db->insertID();
            $this->db->table('booking_items')->insert([
                'booking_id' => $id, 'ticket_category_id' => $category, 'ticket_name' => $tier['name'],
                'quantity' => $qty, 'unit_price' => $tier['price'], 'attendees' => json_encode($attendees, JSON_THROW_ON_ERROR),
            ]);
            $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$qty, $category]);

            return $code;
        });
    }

    public function expire(?int $event = null): int
    {
        $query = $this->db->table('bookings')->select('id')->where('status', 'pending')
            ->where('expired_at <=', date('Y-m-d H:i:s'));
        if ($event !== null) {
            $query->where('event_id', $event);
        }

        // shortcut: proses 50 booking per batch, jalankan perintah Spark terjadwal untuk antrean besar.
        $due = $query->orderBy('expired_at')->limit(50)->get()->getResultArray();
        foreach ($due as $row) {
            $this->transaction(function () use ($row): void {
                $booking = $this->lockBooking((int) $row['id']);
                if ($booking['status'] === 'pending' && $booking['expired_at'] <= date('Y-m-d H:i:s')) {
                    $this->release($booking, 'expired');
                }
            });
        }

        return count($due);
    }

    public function cancel(int $id, int $user): void
    {
        $this->transaction(function () use ($id, $user): void {
            $booking = $this->lockBooking($id);
            if ((int) $booking['user_id'] !== $user || $booking['status'] !== 'pending') {
                throw new DomainException('Booking ini tidak dapat dibatalkan.');
            }
            $this->release($booking, $booking['expired_at'] <= date('Y-m-d H:i:s') ? 'expired' : 'cancelled');
        });
    }

    public function startPayment(int $id, int $user): string
    {
        return $this->transaction(function () use ($id, $user): string {
            $booking = $this->lockBooking($id);
            $now = date('Y-m-d H:i:s');
            if ((int) $booking['user_id'] !== $user || $booking['status'] !== 'pending' || $booking['expired_at'] <= $now) {
                throw new DomainException('Booking ini tidak dapat dibayar.');
            }

            $current = $this->db->table('payments')->where(['booking_id' => $id, 'status' => 'pending'])->get()->getRowArray();
            if ($current) {
                return $current['reference'];
            }

            $reference = 'PY-' . strtoupper(bin2hex(random_bytes(8)));
            $this->db->table('payments')->insert([
                'booking_id' => $id, 'reference' => $reference, 'amount' => $booking['total_amount'], 'created_at' => $now,
            ]);

            return $reference;
        });
    }

    public function applyCallback(string $body, string $signature): string
    {
        $secret = (string) env('ticketin.paymentSecret', '');
        if (strlen($secret) < 32 || ! hash_equals(hash_hmac('sha256', $body, $secret), $signature)) {
            throw new DomainException('Tanda tangan pembayaran tidak valid.', 401);
        }
        $data = json_decode($body, true);
        if (! is_array($data)
            || ! is_string($data['event_id'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{10,64}$/D', $data['event_id'])
            || ! is_string($data['reference'] ?? null) || ! preg_match('/^PY-[0-9A-F]{16}$/D', $data['reference'])
            || ! is_int($data['amount'] ?? null) || ! in_array($data['status'] ?? null, ['paid', 'failed'], true)
        ) {
            throw new DomainException('Data pembayaran tidak valid.', 422);
        }

        return $this->transaction(function () use ($data): string {
            $payment = $this->db->table('payments')->where('reference', $data['reference'])->get()->getRowArray();
            if (! $payment || $data['amount'] !== (int) $payment['amount']) {
                throw new DomainException('Referensi atau nominal pembayaran berbeda.', 422);
            }

            $booking = $this->lockBooking((int) $payment['booking_id']);
            $payment = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$payment['id']])->getRowArray();
            $now = date('Y-m-d H:i:s');
            $log = $this->db->table('payment_logs');
            $log->ignore(true)->insert([
                'event_id' => $data['event_id'], 'payment_id' => $payment['id'],
                'result' => 'received', 'processed_at' => $now,
            ]);
            if ($this->db->affectedRows() !== 1) {
                $previous = $this->db->query('SELECT * FROM payment_logs WHERE event_id = ? FOR UPDATE', [$data['event_id']])->getRowArray();
                if (! $previous || (int) $previous['payment_id'] !== (int) $payment['id']) {
                    throw new DomainException('ID callback sudah dipakai untuk transaksi lain.', 409);
                }

                return $previous['result'];
            }

            if ($booking['status'] === 'pending' && $booking['expired_at'] <= $now) {
                $this->release($booking, 'expired');
                $result = 'expired';
            } elseif ($booking['status'] !== 'pending' || $payment['status'] !== 'pending') {
                $result = 'ignored';
            } elseif ($data['status'] === 'failed') {
                $this->db->table('payments')->where('id', $payment['id'])->update(['status' => 'failed']);
                $result = 'failed';
            } else {
                $this->complete($booking, $payment, $now);
                $result = 'paid';
            }
            $log->where('event_id', $data['event_id'])->update(['result' => $result]);

            return $result;
        });
    }

    public function checkIn(int $event, string $token, int $officer, string $role): array
    {
        return $this->transaction(function () use ($event, $token, $officer, $role): array {
            $ticket = $this->db->query(
                'SELECT t.id, t.code, t.used_at, t.attendee_name
                 FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id
                 JOIN bookings b ON b.id = i.booking_id JOIN events e ON e.id = b.event_id
                 WHERE t.qr_token = ? AND b.status = ? AND e.id = ? AND
                 (? = ? OR (? = ? AND e.organizer_id = ?) OR (? = ? AND EXISTS (
                 SELECT 1 FROM event_officers a WHERE a.event_id = e.id AND a.officer_id = ?)))
                 FOR UPDATE',
                [$token, 'paid', $event, $role, 'admin', $role, 'organizer', $officer, $role, 'officer', $officer],
            )->getRowArray();

            if (! $ticket) {
                throw new DomainException('Tiket tidak berlaku untuk acara ini.');
            }
            if ($ticket['used_at'] !== null) {
                throw new DomainException('Tiket sudah digunakan pada ' . $ticket['used_at'] . '.');
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('e_tickets')->where('id', $ticket['id'])->update(['used_at' => $now]);
            $this->db->table('check_ins')->insert(['ticket_id' => $ticket['id'], 'officer_id' => $officer, 'checked_at' => $now]);

            return array_replace($ticket, ['used_at' => $now]);
        });
    }

    private function complete(array $booking, array $payment, string $now): void
    {
        $item = $this->item((int) $booking['id']);
        $this->db->query(
            'UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, sold_qty = sold_qty + ? WHERE id = ? AND reserved_qty >= ?',
            [$item['quantity'], $item['quantity'], $item['ticket_category_id'], $item['quantity']],
        );
        if ($this->db->affectedRows() !== 1) {
            throw new RuntimeException('Reservasi stok tidak konsisten.');
        }
        $this->db->table('payments')->where('id', $payment['id'])->update(['status' => 'paid', 'paid_at' => $now]);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['status' => 'paid']);
        foreach (json_decode($item['attendees'], true, flags: JSON_THROW_ON_ERROR) as $name) {
            $this->db->table('e_tickets')->insert([
                'booking_item_id' => $item['id'], 'code' => 'TK-' . strtoupper(bin2hex(random_bytes(8))),
                'attendee_name' => $name, 'qr_token' => bin2hex(random_bytes(32)), 'issued_at' => $now,
            ]);
        }
    }

    private function release(array $booking, string $status): void
    {
        $item = $this->item((int) $booking['id']);
        $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ? WHERE id = ? AND reserved_qty >= ?',
            [$item['quantity'], $item['ticket_category_id'], $item['quantity']]);
        if ($this->db->affectedRows() !== 1) {
            throw new RuntimeException('Reservasi stok tidak konsisten.');
        }
        $this->db->table('bookings')->where('id', $booking['id'])->update(['status' => $status]);
        $this->db->table('payments')->where(['booking_id' => $booking['id'], 'status' => 'pending'])->update(['status' => 'expired']);
    }

    private function lockBooking(int $id): array
    {
        return $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$id])->getRowArray()
            ?? throw new DomainException('Booking tidak ditemukan.', 404);
    }

    private function item(int $id): array
    {
        return $this->db->table('booking_items')->where('booking_id', $id)->get()->getRowArray();
    }

    private function transaction(callable $operation): mixed
    {
        $this->db->transException(true)->transBegin();
        try {
            $result = $operation();
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Transaksi database gagal.');
            }

            return $result;
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
