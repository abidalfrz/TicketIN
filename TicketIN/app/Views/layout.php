<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> · TicketIN</title>
    <link rel="stylesheet" href="<?= base_url('assets/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/ticketin.css') ?>">
</head>
<body>
<a class="visually-hidden-focusable p-2" href="#konten">Lewati ke konten</a>
<header class="site-header">
    <nav class="container site-nav" aria-label="Navigasi utama">
        <a class="brand" href="<?= site_url('/') ?>"><span class="brand-symbol" aria-hidden="true"></span>TicketIN</a>
        <div class="navigation">
            <a href="<?= site_url('events') ?>">Jelajahi acara</a>
            <?php $user = session('user'); ?>
            <?php if (!$user): ?>
                <a href="<?= site_url('login') ?>">Masuk</a>
                <a class="btn btn-primary btn-sm" href="<?= site_url('register') ?>">Daftar</a>
            <?php else: ?>
                <?php if ($user['role'] === 'customer'): ?>
                    <a href="<?= site_url('customer/bookings') ?>">Pemesanan saya</a>
                    <a href="<?= site_url('customer/tickets') ?>">E-tiket saya</a>
                <?php elseif ($user['role'] === 'officer'): ?>
                    <a href="<?= site_url('check-in') ?>">Check-in</a>
                <?php else: ?>
                    <a href="<?= site_url('admin/dashboard') ?>">Dashboard</a>
                <?php endif ?>
                <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="btn btn-outline-primary btn-sm" type="submit">Keluar</button></form>
            <?php endif ?>
        </div>
    </nav>
    <?php if (in_array(service('uri')->getSegment(1), ['admin','check-in'], true) && in_array($user['role'] ?? '', ['admin','organizer'], true)): ?>
        <nav class="staff-nav" aria-label="Navigasi pengelola">
            <div class="container d-flex flex-wrap column-gap-4">
                <?php foreach (['admin/dashboard'=>'Ringkasan','admin/events'=>'Acara','admin/bookings'=>'Booking','admin/payments'=>'Pembayaran','admin/reports'=>'Laporan','check-in'=>'Check-in'] as $route=>$label): ?>
                    <a href="<?= site_url($route) ?>"><?= esc($label) ?></a>
                <?php endforeach ?>
                <?php if ($user['role']==='admin'): ?>
                    <a href="<?= site_url('admin/users') ?>">Pengguna</a>
                    <a href="<?= site_url('admin/categories') ?>">Kategori acara</a>
                <?php endif ?>
            </div>
        </nav>
    <?php endif ?>
</header>
<main id="konten">
    <?php if (session('success') || session('error') || session('errors')): ?>
        <div class="container pt-3">
            <?php if ($message = session('success')): ?><div role="status" class="alert alert-success mb-0"><?= esc($message) ?></div><?php endif ?>
            <?php if ($message = session('error')): ?><div role="alert" class="alert alert-danger mb-0"><?= esc($message) ?></div><?php endif ?>
            <?php if ($errors = session('errors')): ?>
                <ul role="alert" class="alert alert-danger mb-0 ps-5">
                    <?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?>
                </ul>
            <?php endif ?>
        </div>
    <?php endif ?>
    <?= $this->renderSection('content') ?>
</main>
<footer class="site-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2"><strong>TicketIN</strong><span>Pemesanan tiket acara</span></div>
</footer>
<?= $this->renderSection('scripts') ?>
</body>
</html>
