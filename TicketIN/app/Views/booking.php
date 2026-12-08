<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <a href="<?= site_url('customer/bookings') ?>">← Pemesanan saya</a>
    <div class="d-flex flex-wrap align-items-center gap-3 mt-3 mb-4">
        <h1 class="mb-0"><?= esc($booking['event_name']) ?></h1>
        <span class="status-tag status-<?= esc($booking['status'],'attr') ?>"><?= esc(status_tiket($booking['status'])) ?></span>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="surface p-4 mb-4">
                <h2 class="h4">Booking <code><?= esc($booking['code']) ?></code></h2>
                <p><?= esc($item['ticket_name']) ?> · <?= esc($item['quantity']) ?> tiket × <?= rp($item['unit_price']) ?></p>
                <h3 class="h6">Peserta</h3>
                <ol class="mb-0"><?php foreach (json_decode($item['attendees'],true) as $name): ?><li><?= esc($name) ?></li><?php endforeach ?></ol>
            </div>
            <?php if ($payments): ?>
                <div class="surface p-4">
                    <h2 class="h4">Riwayat pembayaran</h2>
                    <?php foreach ($payments as $payment): ?>
                        <div class="d-flex flex-wrap justify-content-between gap-2 py-2 border-top">
                            <code><?= esc($payment['reference']) ?></code><span><?= rp($payment['amount']) ?></span><span><?= esc(status_tiket($payment['status'])) ?></span>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
        <div class="col-lg-5">
            <div class="surface p-4">
                <h2 class="h4">Ringkasan pembayaran</h2>
                <dl class="row vertical-rule mt-3 mb-3">
                    <dt class="col-7">Subtotal</dt><dd class="col-5 text-end"><?= rp($booking['subtotal']) ?></dd>
                    <dt class="col-7">Biaya admin</dt><dd class="col-5 text-end"><?= rp($booking['admin_fee']) ?></dd>
                    <dt class="col-7">Total</dt><dd class="col-5 text-end booking-price"><?= rp($booking['total_amount']) ?></dd>
                </dl>
                <?php if ($booking['status'] === 'pending'): ?>
                    <p class="small">Batas pembayaran <strong><?= esc(jadwal($booking['expired_at'])) ?> WIB</strong></p>
                    <?php if ($demo): ?>
                        <form action="<?= site_url('customer/payments') ?>" method="post" class="d-grid gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="code" value="<?= esc($booking['code'],'attr') ?>">
                            <button class="btn btn-primary" type="submit" name="outcome" value="paid">Simulasikan pembayaran berhasil</button>
                            <button class="btn btn-outline-primary" type="submit" name="outcome" value="failed">Simulasikan pembayaran gagal</button>
                        </form>
                    <?php else: ?><p class="muted">Simulator pembayaran lokal belum aktif.</p><?php endif ?>
                    <form class="mt-3" action="<?= site_url('customer/bookings/' . $booking['code'] . '/cancel') ?>" method="post">
                        <?= csrf_field() ?><button class="btn btn-outline-danger btn-sm" type="submit">Batalkan booking</button>
                    </form>
                <?php elseif ($booking['status'] === 'paid'): ?>
                    <a class="btn btn-primary w-100" href="<?= site_url('customer/tickets') ?>">Buka e-tiket</a>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
