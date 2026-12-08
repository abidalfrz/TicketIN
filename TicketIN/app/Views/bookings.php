<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="mb-1">Pemesanan saya</h1><p class="muted mb-0"><?= esc(session('user')['name']) ?> · <?= esc(session('user')['email']) ?></p></div>
        <a class="btn btn-primary" href="<?= site_url('events') ?>">Jelajahi acara</a>
    </div>
    <?php if (!$bookings): ?><div class="surface p-4">Belum ada pemesanan.</div><?php else: ?>
        <div class="table-responsive surface">
            <table class="table align-middle"><thead><tr><th>Booking</th><th>Acara</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($bookings as $row): ?>
                <tr><td><code><?= esc($row['code']) ?></code></td><td><?= esc($row['event_name']) ?></td><td><?= rp($row['total_amount']) ?></td>
                <td><span class="status-tag status-<?= esc($row['status'],'attr') ?>"><?= esc(status_tiket($row['status'])) ?></span></td>
                <td><a href="<?= site_url('customer/bookings/' . $row['code']) ?>">Detail</a></td></tr>
            <?php endforeach ?></tbody></table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
