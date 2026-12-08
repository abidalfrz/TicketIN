<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <h1 class="mb-4">Kategori acara</h1>
    <div class="surface p-4 d-grid gap-3" style="max-width:44rem">
        <form action="<?= site_url('admin/categories') ?>" method="post">
            <?= csrf_field() ?><label for="category-new" class="form-label">Nama kategori baru</label>
            <div class="d-flex gap-2"><input class="form-control" id="category-new" name="name" required maxlength="60"><button class="btn btn-primary">Tambah</button></div>
        </form>
        <?php foreach ($rows as $row): ?>
            <div class="d-flex align-items-end flex-wrap gap-2">
                <form class="d-flex gap-2 flex-grow-1" action="<?= site_url('admin/categories/' . $row['id']) ?>" method="post">
                    <?= csrf_field() ?><label for="category-<?= $row['id'] ?>" class="visually-hidden">Nama kategori <?= esc($row['name']) ?></label>
                    <input class="form-control" id="category-<?= $row['id'] ?>" name="name" value="<?= esc($row['name'],'attr') ?>" required maxlength="60">
                    <button class="btn btn-outline-primary">Simpan</button>
                </form>
                <form action="<?= site_url('admin/categories/' . $row['id']) ?>" method="post" onsubmit="return confirm('Hapus kategori ini?')">
                    <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-outline-danger" aria-label="Hapus <?= esc($row['name'],'attr') ?>">Hapus</button>
                </form>
            </div>
        <?php endforeach ?>
    </div>
</section>
<?= $this->endSection() ?>
