<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpireBookings extends BaseCommand
{
    protected $group = 'TicketIN';
    protected $name = 'bookings:expire';
    protected $description = 'Menutup booking yang kedaluwarsa dan melepas reservasi tiket.';

    public function run(array $params): void
    {
        $service = new BookingService(db_connect());
        $total = 0;
        do {
            $batch = $service->expire();
            $total += $batch;
        } while ($batch === 50);

        CLI::write("Booking jatuh tempo diperiksa: {$total}.");
    }
}
