<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <h1 class="mb-4">E-tiket saya</h1>
    <?php if (!$tickets): ?><div class="surface p-4">E-tiket tampil setelah pembayaran terverifikasi.</div><?php endif ?>
    <div class="row g-4">
        <?php foreach ($tickets as $ticket): ?>
            <div class="col-md-6 col-xl-4">
                <article class="surface p-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <code><?= esc($ticket['code']) ?></code>
                        <span class="status-tag status-<?= $ticket['used_at'] ? 'used' : 'valid' ?>"><?= $ticket['used_at'] ? 'Digunakan' : 'Valid' ?></span>
                    </div>
                    <h2 class="h4 mt-2"><?= esc($ticket['event_name']) ?></h2>
                    <p class="muted mb-2"><?= esc(jadwal($ticket['starts_at'])) ?> WIB · <?= esc($ticket['venue']) ?></p>
                    <p><strong><?= esc($ticket['attendee_name']) ?></strong> · <?= esc($ticket['ticket_name']) ?></p>
                    <img class="qr my-3" src="<?= esc($ticket['qr'],'attr') ?>" alt="Kode QR tiket <?= esc($ticket['code'],'attr') ?>" width="148" height="148">
                    <a class="btn btn-outline-primary w-100" href="<?= site_url('customer/tickets/' . $ticket['code'] . '/pdf') ?>">Unduh PDF</a>
                </article>
            </div>
        <?php endforeach ?>
    </div>
</section>
<?= $this->endSection() ?>
