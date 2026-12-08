<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <h1 class="mb-4"><?= esc($title) ?></h1>
    <div class="table-responsive surface">
        <table class="table align-middle"><thead><tr><th>Booking</th><th>Acara</th><th>Customer</th><th>Nominal</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?>
            <tr><td><code><?= esc($row['code']) ?></code><?php if ($type==='payments'): ?><br><small><?= esc($row['reference']) ?></small><?php endif ?></td>
            <td><?= esc($row['event_name']) ?></td><td><?= esc($row['customer']) ?></td><td><?= rp($row['amount'] ?? $row['total_amount']) ?></td>
            <?php $status = $row['payment_status'] ?? $row['status']; ?>
            <td><span class="status-tag status-<?= esc($status,'attr') ?>"><?= esc(status_tiket($status)) ?></span></td></tr>
        <?php endforeach ?>
        <?php if (!$rows): ?><tr><td colspan="5">Belum ada transaksi.</td></tr><?php endif ?></tbody></table>
    </div>
    <div class="mt-4"><?= $pager ?></div>
</section>
<?= $this->endSection() ?>
