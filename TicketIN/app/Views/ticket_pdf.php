<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-tiket <?= esc($ticket['code']) ?></title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #102846; font-size: 12px; }
        header { background: #123b72; color: white; padding: 18px; }
        main { padding: 18px; border: 1px solid #dbe4ef; }
        h1 { font-size: 23px; margin: 0 0 12px; }
        .qr { text-align: center; }
        .qr img { width: 160px; }
    </style>
</head>
<body>
<header><strong>TicketIN</strong> &nbsp; E-tiket · <?= esc($ticket['code']) ?></header>
<main>
    <h1><?= esc($ticket['event_name']) ?></h1>
    <p><strong>Peserta</strong> <?= esc($ticket['attendee_name']) ?> · <?= esc($ticket['ticket_name']) ?></p>
    <p><strong>Jadwal</strong> <?= esc(jadwal($ticket['starts_at'])) ?> WIB</p>
    <p><strong>Lokasi</strong> <?= esc($ticket['venue']) ?> · <?= esc($ticket['address']) ?></p>
    <p><strong>Booking</strong> <?= esc($ticket['booking_code']) ?> · <?= $ticket['used_at'] ? 'Digunakan' : 'Valid' ?></p>
    <div class="qr"><img src="<?= esc($ticket['qr'],'attr') ?>" alt="QR tiket"><p>Tunjukkan kode QR ini kepada petugas.</p></div>
</main>
</body>
</html>
