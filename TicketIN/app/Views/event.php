<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <a href="<?= site_url('events') ?>" class="fw-bold">← Semua acara</a>
    <div class="row g-4 g-lg-5 mt-1">
        <div class="col-lg-7">
            <img class="event-image" src="<?= base_url($event['poster'] ?: 'assets/hero.jpg') ?>" alt="" width="800" height="500">
            <span class="category-tag mt-4"><?= esc($event['category']) ?></span>
            <h1 class="mt-2"><?= esc($event['name']) ?></h1>
            <dl class="vertical-rule mt-3 mb-4">
                <dt>Jadwal</dt><dd><?= esc(jadwal($event['starts_at'])) ?> – <?= esc(jadwal($event['ends_at'], 'H:i')) ?> WIB</dd>
                <dt>Lokasi</dt><dd><?= esc($event['venue']) ?> · <?= esc($event['address']) ?></dd>
                <dt>Penyelenggara</dt><dd><?= esc($event['organizer']) ?></dd>
            </dl>
            <h2 class="h4">Tentang acara</h2>
            <p><?= nl2br(esc($event['description'])) ?></p>
        </div>
        <div class="col-lg-5">
            <div class="surface p-4">
                <h2 class="h4">Pilih tiket</h2>
                <?php
                $now = date('Y-m-d H:i:s');
                $open = [];
                foreach ($tiers as $tier):
                    $available = (int)$tier['quota'] - (int)$tier['reserved_qty'] - (int)$tier['sold_qty'];
                    $selling = $now >= $tier['sale_start'] && $now < $tier['sale_end'] && $now < $event['starts_at'];
                    if ($selling && $available > 0) {
                        $open[] = $tier + ['limit' => min($available, (int)$tier['max_per_order'])];
                    }
                ?>
                    <div class="d-flex justify-content-between border-bottom py-3">
                        <div><strong><?= esc($tier['name']) ?></strong><br><small><?= $selling ? esc($available . ' tiket tersedia') : 'Di luar periode penjualan' ?></small></div>
                        <strong class="booking-price"><?= rp($tier['price']) ?></strong>
                    </div>
                <?php endforeach ?>
                <?php if (!$open): ?>
                    <p class="muted mt-3 mb-0">Belum ada tiket yang dapat dipesan.</p>
                <?php elseif (!session('user')): ?>
                    <a class="btn btn-primary w-100 mt-3" href="<?= site_url('login') ?>">Masuk untuk memesan</a>
                <?php elseif (session('user')['role'] === 'customer'): ?>
                    <form action="<?= site_url('customer/bookings') ?>" method="post" class="mt-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="event_id" value="<?= esc($event['id'],'attr') ?>">
                        <label for="category_id" class="form-label">Kategori</label>
                        <select class="form-select mb-3" id="category_id" name="category_id">
                            <?php foreach ($open as $tier): ?>
                                <option value="<?= esc($tier['id'],'attr') ?>" data-limit="<?= $tier['limit'] ?>" data-price="<?= esc($tier['price'],'attr') ?>"><?= esc($tier['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                        <label for="quantity" class="form-label">Jumlah tiket</label>
                        <select class="form-select mb-3" id="quantity" name="quantity"><option value="1">1</option></select>
                        <div id="attendees">
                            <label class="form-label" for="attendee-1">Nama peserta 1</label>
                            <input class="form-control mb-3" id="attendee-1" name="attendee[]" value="<?= esc(session('user')['name'],'attr') ?>" required maxlength="100">
                        </div>
                        <div class="d-flex justify-content-between mt-3"><span>Total dengan biaya admin</span><strong id="bookingTotal" aria-live="polite"><?= rp($open[0]['price'] + \App\Services\BookingService::FEE) ?></strong></div>
                        <button class="btn btn-primary w-100 mt-3" type="submit">Reservasi tiket</button>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
    const category = document.querySelector('#category_id');
    if (category) {
        const quantity = document.querySelector('#quantity');
        const attendees = document.querySelector('#attendees');
        const total = document.querySelector('#bookingTotal');
        const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
        const updateNames = () => {
            const count = Number(quantity.value);
            while (attendees.children.length > count * 2) {
                attendees.lastElementChild.remove();
                attendees.lastElementChild.remove();
            }
            for (let i = attendees.children.length / 2 + 1; i <= count; i++) {
                const label = document.createElement('label');
                label.className = 'form-label';
                label.htmlFor = 'attendee-' + i;
                label.textContent = 'Nama peserta ' + i;
                const input = document.createElement('input');
                input.className = 'form-control mb-3';
                input.name = 'attendee[]';
                input.id = label.htmlFor;
                input.required = true;
                input.maxLength = 100;
                attendees.append(label, input);
            }
            total.textContent = money.format(count * Number(category.selectedOptions[0].dataset.price) + <?= (int) \App\Services\BookingService::FEE ?>);
        };
        const updateLimit = () => {
            const limit = Number(category.selectedOptions[0].dataset.limit);
            const current = Math.min(Number(quantity.value), limit);
            quantity.replaceChildren(...Array.from({length: limit}, (_, index) => new Option(index + 1, index + 1)));
            quantity.value = current || 1;
            updateNames();
        };
        category.addEventListener('change', updateLimit);
        quantity.addEventListener('change', updateNames);
        updateLimit();
    }
</script>
<?= $this->endSection() ?>
