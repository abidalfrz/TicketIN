<?php if ($print): ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Laporan TicketIN</title><style>
body{font:13px DejaVu Sans,sans-serif;color:#102846} table{width:100%;border-collapse:collapse}
th,td{border:1px solid #cbd7e5;padding:7px;text-align:left} th{background:#eaf2fc}
</style></head><body>
<?php else: ?>
<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php endif ?>
<section class="container py-5">
    <h1 class="mb-4">Laporan acara</h1>
    <?php if (!$print): ?>
        <div class="surface p-3 mb-4 d-flex align-items-end flex-wrap justify-content-between gap-3">
            <form method="get" action="<?= site_url('admin/reports') ?>" class="d-flex align-items-end flex-wrap gap-2">
                <div><label for="from" class="form-label">Jadwal mulai dari</label><input class="form-control" id="from" name="from" type="date" value="<?= esc($from,'attr') ?>"></div>
                <div><label for="to" class="form-label">Sampai tanggal</label><input class="form-control" id="to" name="to" type="date" value="<?= esc($to,'attr') ?>"></div>
                <button class="btn btn-primary">Terapkan</button>
            </form>
            <?php $query = http_build_query(['from'=>$from,'to'=>$to]); ?>
            <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= site_url('admin/reports/pdf?' . $query) ?>">Unduh PDF</a><a class="btn btn-outline-primary" href="<?= site_url('admin/reports/csv?' . $query) ?>">Unduh CSV</a></div>
        </div>
    <?php endif ?>
    <div class="surface table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Acara</th><th>Jadwal</th><th>Tiket terjual</th><th>Pendapatan</th><th>Check-in</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?><tr>
                <td><?= esc($row['name']) ?></td><td><?= esc(jadwal($row['starts_at'])) ?></td>
                <td><?= esc($row['sold']) ?></td><td><?= rp($row['revenue']) ?></td><td><?= esc($row['checked']) ?></td>
            </tr><?php endforeach ?>
            <?php if (!$rows): ?><tr><td colspan="5">Tidak ada acara dalam rentang ini.</td></tr><?php endif ?></tbody>
            <tfoot><tr><th colspan="2">Total</th><th><?= array_sum(array_column($rows,'sold')) ?></th><th><?= rp(array_sum(array_column($rows,'revenue'))) ?></th><th><?= array_sum(array_column($rows,'checked')) ?></th></tr></tfoot>
        </table>
    </div>
</section>
<?php if ($print): ?></body></html><?php else: ?><?= $this->endSection() ?><?php endif ?>
