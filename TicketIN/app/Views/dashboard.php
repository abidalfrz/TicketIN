<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div><p class="muted mb-1"><?= esc(\App\Models\UserModel::ROLES[session('user')['role']]) ?></p><h1 class="mb-0">Dashboard pengelola</h1></div>
        <a class="btn btn-primary" href="<?= site_url('admin/events/new') ?>">Tambah acara</a>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach (['Acara'=>count($rows),'Tiket terjual'=>array_sum(array_column($rows,'sold')),'Pendapatan'=>rp(array_sum(array_column($rows,'revenue'))),'Check-in'=>array_sum(array_column($rows,'checked'))] as $label=>$value): ?>
            <div class="col-6 col-lg-3"><div class="surface metric"><small><?= esc($label) ?></small><strong><?= esc($value) ?></strong></div></div>
        <?php endforeach ?>
    </div>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="surface p-4 h-100">
                <h2 class="h4 mb-3">Penjualan per acara</h2>
                <?php $max = max([1, ...array_map('intval', array_column($rows, 'sold'))]); ?>
                <?php foreach ($rows as $row): ?>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between gap-2"><label for="sold-<?= esc(sha1($row['name'] . $row['starts_at']),'attr') ?>"><?= esc($row['name']) ?></label><strong><?= esc($row['sold']) ?></strong></div>
                        <progress id="sold-<?= esc(sha1($row['name'] . $row['starts_at']),'attr') ?>" value="<?= esc($row['sold'],'attr') ?>" max="<?= $max ?>" class="w-100"></progress>
                    </div>
                <?php endforeach ?>
                <?php if (!$rows): ?><p class="muted">Belum ada acara.</p><?php endif ?>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="surface p-4 h-100">
                <h2 class="h4 mb-3">Booking terbaru</h2>
                <div class="table-responsive"><table class="table"><thead><tr><th>Acara</th><th>Total</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($recent as $row): ?><tr>
                    <td><?= esc($row['event_name']) ?><br><code><?= esc($row['code']) ?></code></td>
                    <td><?= rp($row['total_amount']) ?></td><td><?= esc(status_tiket($row['status'])) ?></td>
                </tr><?php endforeach ?>
                <?php if (!$recent): ?><tr><td colspan="3">Belum ada booking.</td></tr><?php endif ?></tbody></table></div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
