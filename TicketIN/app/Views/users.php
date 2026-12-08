<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">Pengguna</h1>
        <form class="search-form" method="get" role="search"><label for="q" class="visually-hidden">Nama atau email</label>
            <input class="form-control" id="q" name="q" type="search" value="<?= esc($q,'attr') ?>" placeholder="Nama atau email">
            <button class="btn btn-primary">Cari</button>
        </form>
    </div>
    <div class="d-grid gap-3">
        <?php foreach (array_merge([[]],$rows) as $row): ?>
            <?php $prefix = 'user-' . ($row['id'] ?? 'new') . '-'; ?>
            <details class="surface p-3" <?= !$row ? 'open' : '' ?>>
                <summary class="fw-bold"><?= esc($row['name'] ?? 'Tambah pengguna') ?>
                    <?php if ($row): ?><small class="ms-2"><?= esc($row['email']) ?> · <?= esc(\App\Models\UserModel::ROLES[$row['role']]) ?> · <?= $row['active']?'Aktif':'Nonaktif' ?></small><?php endif ?>
                </summary>
                <form action="<?= site_url('admin/users' . (isset($row['id']) ? '/' . $row['id'] : '')) ?>" method="post" class="row g-3 mt-1">
                    <?= csrf_field() ?>
                    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>name">Nama lengkap</label><input class="form-control" id="<?= $prefix ?>name" name="name" value="<?= esc($row['name'] ?? '','attr') ?>" required maxlength="100"></div>
                    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>email">Email</label><input class="form-control" type="email" id="<?= $prefix ?>email" name="email" value="<?= esc($row['email'] ?? '','attr') ?>" required maxlength="160"></div>
                    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>password">Kata sandi <?= $row ? 'baru (opsional)' : '' ?></label><input class="form-control" type="password" id="<?= $prefix ?>password" name="password" minlength="8" maxlength="72" autocomplete="new-password" <?= !$row?'required':'' ?>></div>
                    <div class="col-md-4">
                        <label class="form-label" for="<?= $prefix ?>role">Peran</label><select class="form-select" id="<?= $prefix ?>role" name="role">
                            <?php foreach (\App\Models\UserModel::ROLES as $key=>$label): ?><option value="<?= $key ?>" <?= ($row['role'] ?? 'customer')===$key?'selected':'' ?>><?= esc($label) ?></option><?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="<?= $prefix ?>active">Status akun</label>
                        <select class="form-select" id="<?= $prefix ?>active" name="active"><option value="1">Aktif</option><option value="0" <?= isset($row['active']) && !$row['active']?'selected':'' ?>>Nonaktif</option></select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary">Simpan pengguna</button></div>
                </form>
            </details>
        <?php endforeach ?>
    </div>
    <div class="mt-4"><?= $pager->links() ?></div>
</section>
<?= $this->endSection() ?>
