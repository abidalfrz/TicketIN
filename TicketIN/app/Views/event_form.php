<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php
$event ??= [];
$value = static fn(string $field): string => (string) old($field, $event[$field] ?? '', false);
?>
<section class="container py-5">
    <a href="<?= site_url('admin/events') ?>">← Kelola acara</a>
    <h1 class="mt-2 mb-4"><?= esc($title) ?></h1>
    <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/events' . (isset($event['id']) ? '/' . $event['id'] : '')) ?>" class="surface p-4" style="max-width:55rem">
        <?= csrf_field() ?>
        <?php if (isset($event['id'])): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
        <div class="row g-3">
            <div class="col-md-8">
                <label for="name" class="form-label">Nama acara</label>
                <input id="name" name="name" class="form-control" value="<?= esc($value('name'),'attr') ?>" required maxlength="140">
            </div>
            <div class="col-md-4">
                <label for="category_id" class="form-label">Kategori acara</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $cat): ?><option value="<?= esc($cat['id'],'attr') ?>" <?= (string)$cat['id']===$value('category_id')?'selected':'' ?>><?= esc($cat['name']) ?></option><?php endforeach ?>
                </select>
            </div>
            <?php if (session('user')['role']==='admin'): ?>
                <div class="col-md-6">
                    <label for="organizer_id" class="form-label">Organizer</label>
                    <select class="form-select" id="organizer_id" name="organizer_id" required>
                        <option value="">Pilih organizer aktif</option>
                        <?php foreach ($organizers as $row): ?><option value="<?= esc($row['id'],'attr') ?>" <?= (string)$row['id']===$value('organizer_id')?'selected':'' ?>><?= esc($row['name']) ?></option><?php endforeach ?>
                    </select>
                </div>
            <?php endif ?>
            <?php foreach (['starts_at'=>'Mulai (WIB)','ends_at'=>'Selesai (WIB)'] as $field=>$label): ?>
                <div class="col-md-6">
                    <label for="<?= $field ?>" class="form-label"><?= $label ?></label>
                    <input id="<?= $field ?>" name="<?= $field ?>" class="form-control" type="datetime-local" value="<?= esc(str_replace(' ', 'T',substr($value($field),0,16)),'attr') ?>" required>
                </div>
            <?php endforeach ?>
            <div class="col-md-6"><label for="venue" class="form-label">Lokasi</label><input id="venue" name="venue" class="form-control" value="<?= esc($value('venue'),'attr') ?>" required maxlength="120"></div>
            <div class="col-md-6"><label for="address" class="form-label">Alamat</label><input id="address" name="address" class="form-control" value="<?= esc($value('address'),'attr') ?>" required maxlength="220"></div>
            <div class="col-12"><label for="description" class="form-label">Deskripsi</label><textarea id="description" name="description" class="form-control" rows="4" required maxlength="4000"><?= esc($value('description')) ?></textarea></div>
            <div class="col-md-7">
                <label for="poster" class="form-label">Poster JPG, PNG, atau WebP</label>
                <input id="poster" name="poster" class="form-control" type="file" accept="image/jpeg,image/png,image/webp">
                <small>Maksimal 2 MB.</small>
            </div>
            <div class="col-md-5">
                <label for="status" class="form-label">Status publikasi</label>
                <select id="status" name="status" class="form-select">
                    <?php foreach (['draft','published','archived'] as $status): ?><option value="<?= $status ?>" <?= $status===$value('status')?'selected':'' ?>><?= esc(status_tiket($status)) ?></option><?php endforeach ?>
                </select>
            </div>
            <div><button class="btn btn-primary" type="submit">Simpan acara</button></div>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
