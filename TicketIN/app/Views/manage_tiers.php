<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <a href="<?= site_url('admin/events') ?>">← Kelola acara</a>
    <h1 class="mt-2 mb-1">Kategori tiket</h1><p class="muted mb-4"><?= esc($event['name']) ?></p>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="d-grid gap-3">
                <?php foreach (array_merge([[]], $tiers) as $tier): ?>
                    <form method="post" class="surface p-4" action="<?= site_url('admin/events/' . $event['id'] . '/tickets' . (isset($tier['id']) ? '/' . $tier['id'] : '')) ?>">
                        <?= csrf_field() ?>
                        <?php $prefix = 'tier-' . ($tier['id'] ?? 'new') . '-'; ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="h5 mb-0"><?= esc($tier['name'] ?? 'Tambah kategori tiket') ?></h2>
                            <?php if ($tier): ?><small><?= esc($tier['sold_qty']) ?> terjual · <?= esc($tier['reserved_qty']) ?> direservasi</small><?php endif ?>
                        </div>
                        <div class="row g-3">
                            <?php foreach (['name'=>['Nama','text',70],'price'=>['Harga (Rp)','number',100000000],'quota'=>['Kuota','number',1000000],'max_per_order'=>['Maksimal per pesanan','number',10],'sale_start'=>['Penjualan mulai','datetime-local',0],'sale_end'=>['Penjualan selesai','datetime-local',0]] as $field=>[$label,$type,$max]): ?>
                                <div class="col-md-4">
                                    <label for="<?= $prefix . $field ?>" class="form-label"><?= $label ?></label>
                                    <?php $value = $tier[$field] ?? ''; if ($type === 'datetime-local') $value = str_replace(' ','T',substr((string)$value,0,16)); ?>
                                    <input id="<?= $prefix . $field ?>" name="<?= $field ?>" type="<?= $type ?>" class="form-control" value="<?= esc($value,'attr') ?>" required
                                        <?= $type==='number' ? 'min="' . ($field==='price'?0:1) . '" max="' . $max . '"' : ($type==='text' ? 'maxlength="70"' : '') ?>>
                                </div>
                            <?php endforeach ?>
                            <div class="col-sm-5">
                                <label for="<?= $prefix ?>active" class="form-label">Status</label>
                                <select id="<?= $prefix ?>active" name="active" class="form-select"><option value="1">Aktif</option><option value="0" <?= isset($tier['active']) && !$tier['active'] ? 'selected' : '' ?>>Nonaktif</option></select>
                            </div>
                            <div class="col-sm-7 d-flex align-items-end"><button class="btn btn-primary">Simpan kategori tiket</button></div>
                        </div>
                    </form>
                <?php endforeach ?>
            </div>
        </div>
        <div class="col-lg-4">
            <aside class="surface p-4">
                <h2 class="h5">Petugas check-in</h2>
                <form action="<?= site_url('admin/events/' . $event['id'] . '/officers') ?>" method="post" class="mb-3">
                    <?= csrf_field() ?>
                    <label for="officer_id" class="form-label">Pilih petugas</label>
                    <select class="form-select mb-2" id="officer_id" name="officer_id" required>
                        <option value="">Pilih akun aktif</option>
                        <?php foreach ($officers as $row): ?><option value="<?= esc($row['id'],'attr') ?>"><?= esc($row['name']) ?></option><?php endforeach ?>
                    </select>
                    <button class="btn btn-primary btn-sm" name="action" value="assign">Tugaskan</button>
                </form>
                <?php foreach ($assigned as $row): ?>
                    <form class="d-flex align-items-center justify-content-between gap-2 py-2 border-top" action="<?= site_url('admin/events/' . $event['id'] . '/officers') ?>" method="post">
                        <?= csrf_field() ?><input type="hidden" name="officer_id" value="<?= esc($row['id'],'attr') ?>">
                        <span><?= esc($row['name']) ?></span><button class="btn btn-outline-danger btn-sm" name="action" value="remove">Lepas</button>
                    </form>
                <?php endforeach ?>
            </aside>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
