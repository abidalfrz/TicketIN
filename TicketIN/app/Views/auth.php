<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <div class="surface p-4 p-md-5 mx-auto" style="max-width: 32rem">
        <h1 class="h2 mb-4"><?= esc($title) ?></h1>
        <form action="<?= site_url('auth/' . $mode) ?>" method="post">
            <?= csrf_field() ?>
            <?php if ($mode === 'register'): ?>
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control mb-3" id="name" name="name" autocomplete="name" value="<?= esc(session('form')['name'] ?? '', 'attr') ?>" required maxlength="100">
            <?php endif ?>
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" id="email" name="email" type="email" autocomplete="email" value="<?= esc(session('form')['email'] ?? session('email') ?? '', 'attr') ?>" required maxlength="160">
            <label class="form-label" for="password">Kata sandi</label>
            <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>" required maxlength="72">
            <?php if ($mode === 'register'): ?>
                <label class="form-label" for="confirmation">Konfirmasi kata sandi</label>
                <input class="form-control mb-3" id="confirmation" name="confirmation" type="password" autocomplete="new-password" required maxlength="72">
            <?php endif ?>
            <button class="btn btn-primary w-100" type="submit"><?= $mode === 'register' ? 'Daftar akun' : 'Masuk' ?></button>
        </form>
        <p class="small muted mt-3 mb-0"><?= $mode === 'register' ? 'Sudah punya akun?' : 'Belum punya akun?' ?> <a href="<?= site_url($mode === 'register' ? 'login' : 'register') ?>"><?= $mode === 'register' ? 'Masuk' : 'Daftar' ?></a></p>
    </div>
</section>
<?= $this->endSection() ?>
