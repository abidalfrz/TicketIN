<?php

function rp(int|string $value): string
{
    return 'Rp' . number_format((int) $value, 0, ',', '.');
}

function jadwal(string $value, string $format = 'd M Y · H:i'): string
{
    return date($format, strtotime($value));
}

function status_tiket(string $status): string
{
    return [
        'draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip', 'active' => 'Aktif',
        'pending' => 'Menunggu pembayaran', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan', 'failed' => 'Gagal', 'used' => 'Digunakan', 'valid' => 'Valid',
    ][$status] ?? $status;
}
