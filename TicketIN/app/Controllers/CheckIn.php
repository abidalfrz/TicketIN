<?php

namespace App\Controllers;

use App\Services\BookingService;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;

class CheckIn extends BaseController
{
    public function index(): string
    {
        $user = session('user');
        $db = db_connect();
        $events = $this->scope($db->table('events e')->select('e.id, e.name, e.starts_at'), $user)
            ->orderBy('e.starts_at')->get()->getResultArray();
        $selected = (int) ($this->request->getGet('event') ?: ($events[0]['id'] ?? 0));
        $history = $this->scope($db->table('check_ins c')->select('c.checked_at, t.code, t.attendee_name, u.name AS officer')
            ->join('e_tickets t', 't.id = c.ticket_id')->join('booking_items i', 'i.id = t.booking_item_id')
            ->join('bookings b', 'b.id = i.booking_id')->join('events e', 'e.id = b.event_id')
            ->join('users u', 'u.id = c.officer_id'), $user)
            ->where('e.id', $selected)->orderBy('c.id', 'DESC')->get(25)->getResultArray();

        return view('checkin', ['title' => 'Check-in peserta', 'events' => $events, 'history' => $history, 'selected' => $selected]);
    }

    public function store(): RedirectResponse
    {
        $event = filter_var($this->request->getPost('event_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $token = strtolower($this->text('token'));
        $back = redirect()->to('check-in?event=' . $event);
        if (! $event || ! preg_match('/^[0-9a-f]{64}$/D', $token)) {
            return $back->with('error', 'Pilih acara dan pindai atau masukkan token QR yang valid.');
        }
        $user = session('user');
        try {
            $ticket = (new BookingService(db_connect()))->checkIn($event, $token, (int) $user['id'], $user['role']);
        } catch (DomainException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', "Check-in berhasil untuk {$ticket['attendee_name']} ({$ticket['code']}).");
    }

    private function scope(BaseBuilder $query, array $user): BaseBuilder
    {
        if ($user['role'] === 'officer') {
            return $query->join('event_officers eo', 'eo.event_id = e.id')->where('eo.officer_id', $user['id']);
        }
        if ($user['role'] === 'organizer') {
            $query->where('e.organizer_id', $user['id']);
        }

        return $query;
    }
}
