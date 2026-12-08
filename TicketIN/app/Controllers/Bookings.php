<?php

namespace App\Controllers;

use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use DomainException;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class Bookings extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        (new BookingService($db))->expire();
        $rows = $db->table('bookings b')->select('b.*, e.name AS event_name')->join('events e','e.id = b.event_id')
            ->where('b.user_id', session('user')['id'])->orderBy('b.id','DESC')->get()->getResultArray();

        return view('bookings', ['title' => 'Pemesanan saya', 'bookings' => $rows]);
    }

    public function store(): RedirectResponse
    {
        $category = filter_var($this->request->getPost('category_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $eventId = filter_var($this->request->getPost('event_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty = filter_var($this->request->getPost('quantity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        $event = $eventId ? db_connect()->table('events')->where(['id' => $eventId, 'status' => 'published'])->get()->getRowArray() : null;
        if (! $event) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = 'events/' . $event['slug'];
        $names = $this->request->getPost('attendee');
        if (! $category || ! $qty || ! is_array($names) || count($names) !== $qty) {
            return redirect()->to($back)->with('error', 'Pilih kategori dan isi nama setiap peserta.');
        }
        $names = array_map(static fn ($name): string => is_string($name) ? trim($name) : '', array_values($names));
        foreach ($names as $name) {
            if ($name === '' || mb_strlen($name) > 100) {
                return redirect()->to($back)->with('error', 'Nama peserta wajib diisi, maksimal 100 karakter.');
            }
        }
        try {
            $code = (new BookingService(db_connect()))->reserve((int) session('user')['id'], $eventId, $category, $names);
        } catch (DomainException $e) {
            return redirect()->to($back)->with('error', $e->getMessage());
        }

        return redirect()->to('customer/bookings/' . $code)->with('success', 'Tiket direservasi. Selesaikan pembayaran sebelum batas waktu.');
    }

    public function show(string $code): string
    {
        $db = db_connect();
        $booking = $this->owned($code);
        (new BookingService($db))->expire((int) $booking['event_id']);
        $booking = $this->owned($code);
        $item = $db->table('booking_items')->where('booking_id', $booking['id'])->get()->getRowArray();
        $payments = $db->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getResultArray();

        return view('booking', [
            'title' => 'Detail pemesanan', 'booking' => $booking, 'item' => $item, 'payments' => $payments,
            'demo' => $this->demoEnabled(),
        ]);
    }

    public function cancel(string $code): RedirectResponse
    {
        $booking = $this->owned($code);
        $back = redirect()->to('customer/bookings/' . $code);
        try {
            (new BookingService(db_connect()))->cancel((int) $booking['id'], (int) session('user')['id']);
        } catch (DomainException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', 'Reservasi ditutup dan kuota dilepas.');
    }

    public function payment(): RedirectResponse
    {
        $code = $this->text('code');
        $booking = $this->owned($code);
        $back = redirect()->to('customer/bookings/' . $code);
        if (! $this->demoEnabled()) {
            return $back->with('error', 'Simulator pembayaran lokal belum diaktifkan.');
        }
        $outcome = $this->text('outcome');
        if (! in_array($outcome, ['paid', 'failed'], true)) {
            return $back->with('error', 'Hasil simulasi tidak valid.');
        }

        $service = new BookingService(db_connect());
        try {
            $reference = $service->startPayment((int) $booking['id'], (int) session('user')['id']);
            $body = json_encode([
                'event_id' => bin2hex(random_bytes(16)), 'reference' => $reference,
                'amount' => (int) $booking['total_amount'], 'status' => $outcome,
            ], JSON_THROW_ON_ERROR);
            $result = $service->applyCallback($body, hash_hmac('sha256', $body, (string) env('ticketin.paymentSecret')));
        } catch (DomainException $e) {
            return $back->with('error', $e->getMessage());
        }
        if ($result !== 'paid') {
            return $back->with('error', 'Pembayaran tidak berhasil. Periksa status dan batas waktu pemesanan.');
        }

        return $back->with('success', 'Pembayaran terverifikasi. E-tiket sudah terbit.');
    }

    public function webhook(): ResponseInterface
    {
        try {
            $result = (new BookingService(db_connect()))->applyCallback(
                $this->request->getBody() ?? '', $this->request->getHeaderLine('X-TicketIN-Signature'),
            );
        } catch (DomainException $e) {
            log_message('warning', 'Callback pembayaran ditolak dengan status {status}.', ['status' => $e->getCode()]);

            return $this->response->setStatusCode($e->getCode() ?: 422)->setJSON(['error' => $e->getMessage()]);
        }

        return $this->response->setJSON(['status' => $result]);
    }

    public function tickets(): ResponseInterface
    {
        $tickets = $this->ticketQuery()->orderBy('t.id', 'DESC')->get()->getResultArray();
        foreach ($tickets as &$ticket) {
            $ticket['qr'] = $this->qr($ticket['qr_token']);
        }
        unset($ticket);

        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('tickets', ['title' => 'E-tiket saya', 'tickets' => $tickets]));
    }

    public function pdf(string $code): ResponseInterface
    {
        $ticket = $this->ticketQuery()->where('t.code', $code)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
        $ticket['qr'] = $this->qr($ticket['qr_token']);
        $pdf = new Dompdf();
        $pdf->loadHtml(view('ticket_pdf', ['ticket' => $ticket]));
        $pdf->setPaper('A5');
        $pdf->render();

        return $this->response->setContentType('application/pdf')->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $ticket['code'] . '.pdf"')->setBody($pdf->output());
    }

    private function owned(string $code): array
    {
        return db_connect()->table('bookings b')->select('b.*, e.name AS event_name')->join('events e', 'e.id = b.event_id')
            ->where(['b.code' => $code, 'b.user_id' => session('user')['id']])->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    private function ticketQuery(): \CodeIgniter\Database\BaseBuilder
    {
        return db_connect()->table('e_tickets t')->select('t.*, i.ticket_name, b.code AS booking_code, e.name AS event_name, e.starts_at, e.venue, e.address')
            ->join('booking_items i', 'i.id = t.booking_item_id')->join('bookings b', 'b.id = i.booking_id')
            ->join('events e','e.id = b.event_id')->where(['b.user_id' => session('user')['id'], 'b.status' => 'paid']);
    }

    private function qr(string $token): string
    {
        $code = new QrCode($token, new Encoding('ISO-8859-1'), ErrorCorrectionLevel::Medium, size: 280, margin: 36);

        return (new PngWriter())->write($code)->getDataUri();
    }

    private function demoEnabled(): bool
    {
        return ENVIRONMENT === 'development' && env('ticketin.demoPayments', false) && strlen((string) env('ticketin.paymentSecret','')) >= 32;
    }
}
