<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <h1 class="mb-4">Check-in peserta</h1>
    <?php if (!$events): ?><div class="surface p-4">Belum ada penugasan acara.</div><?php else: ?>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="surface p-4">
                <h2 class="h4">Validasi e-tiket</h2>
                <form action="<?= site_url('check-in') ?>" method="get" class="mb-3">
                    <label class="form-label" for="history-event">Acara</label>
                    <div class="d-flex gap-2">
                        <select class="form-select" id="history-event" name="event">
                            <?php foreach ($events as $event): ?>
                                <option value="<?= esc($event['id'],'attr') ?>" <?= (int)$event['id']===$selected ? 'selected' : '' ?>><?= esc($event['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                        <button class="btn btn-outline-primary">Pilih</button>
                    </div>
                </form>
                <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <button id="camera-toggle" class="btn btn-outline-primary btn-sm" type="button">Nyalakan kamera</button>
                    <label class="form-label mb-0" for="qr-file">Gambar QR</label>
                    <input class="form-control form-control-sm" id="qr-file" type="file" accept="image/*">
                </div>
                <div id="qr-reader" class="qr-reader mb-3"></div>
                <p id="scan-note" role="status" class="small muted">Pindai kamera atau unggah gambar kode QR, lalu validasi token.</p>
                <form action="<?= site_url('check-in') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= $selected ?>">
                    <label class="form-label" for="token">Token QR</label>
                    <input class="form-control mb-3" id="token" name="token" required maxlength="64" minlength="64" autocomplete="off" spellcheck="false">
                    <button class="btn btn-primary w-100" type="submit">Validasi tiket</button>
                </form>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="surface p-4">
                <h2 class="h4 mb-3">Riwayat check-in</h2>
                <?php if (!$history): ?><p class="muted mb-0">Belum ada peserta yang check-in.</p><?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle"><thead><tr><th>Peserta</th><th>Tiket</th><th>Waktu</th><th>Petugas</th></tr></thead>
                    <tbody><?php foreach ($history as $row): ?>
                        <tr><td><?= esc($row['attendee_name']) ?></td><td><code><?= esc($row['code']) ?></code></td>
                        <td><?= esc(jadwal($row['checked_at'])) ?></td><td><?= esc($row['officer']) ?></td></tr>
                    <?php endforeach ?></tbody></table>
                </div>
                <?php endif ?>
            </div>
        </div>
    </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($events): ?>
<script src="<?= base_url('assets/html5-qrcode.min.js') ?>"></script>
<script>
    const scanner = new Html5Qrcode('qr-reader', {
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
        useBarCodeDetectorIfSupported: false
    });
    const camera = document.querySelector('#camera-toggle');
    const file = document.querySelector('#qr-file');
    const note = document.querySelector('#scan-note');
    const acceptToken = value => {
        if (!/^[0-9a-f]{64}$/i.test(value)) {
            note.textContent = 'Kode QR ini bukan token TicketIN.';
            return false;
        }
        document.querySelector('#token').value = value;
        note.textContent = 'Token terbaca. Tekan Validasi tiket untuk check-in.';
        return true;
    };
    const stop = async () => {
        await scanner.stop();
        scanner.clear();
        camera.textContent = 'Nyalakan kamera';
        file.disabled = false;
    };
    camera.addEventListener('click', async () => {
        camera.disabled = true;
        try {
            if (scanner.isScanning) {
                await stop();
            } else {
                file.disabled = true;
                let reading = false;
                await scanner.start({ facingMode: 'environment' }, { fps: 8 }, async value => {
                    if (!reading && acceptToken(value)) {
                        reading = true;
                        await stop().catch(() => { note.textContent = 'Token terbaca. Kamera akan ditutup saat halaman dimuat ulang.'; });
                    }
                });
                if (scanner.isScanning) camera.textContent = 'Matikan kamera';
            }
        } catch {
            note.textContent = 'Kamera tidak tersedia. Gunakan gambar QR atau isi token.';
            file.disabled = false;
        } finally {
            camera.disabled = false;
        }
    });
    file.addEventListener('change', async () => {
        if (!file.files.length) return;
        camera.disabled = true;
        file.disabled = true;
        try {
            acceptToken(await scanner.scanFile(file.files[0], false));
        } catch {
            note.textContent = 'Gambar tidak dapat dibaca. Pilih gambar QR yang jelas.';
        } finally {
            scanner.clear();
            file.value = '';
            camera.disabled = false;
            file.disabled = false;
        }
    });
</script>
<?php endif ?>
<?= $this->endSection() ?>
