<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php if ($home): ?>
<section class="hero">
    <div class="container hero-inner">
        <h1>Temukan acara <span>berikutnya.</span></h1>
        <p class="mt-3 mb-4">Jelajahi konser, workshop, dan festival. Pesan tiket dan simpan e-tiketmu dalam satu akun.</p>
        <form class="search-form" role="search" method="get" action="<?= site_url('events') ?>">
            <label for="q" class="visually-hidden">Nama acara atau lokasi</label>
            <input id="q" name="q" class="form-control" type="search" maxlength="100" placeholder="Cari nama acara atau lokasi">
            <button class="btn btn-primary px-4" type="submit">Cari acara</button>
        </form>
    </div>
</section>
<?php endif ?>
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <?php if ($home): ?><h2 class="mb-0">Acara mendatang</h2><?php else: ?><h1 class="mb-0">Jelajahi acara</h1><?php endif ?>
        </div>
        <?php if ($home): ?>
            <a href="<?= site_url('events') ?>" class="fw-bold">Lihat semua acara →</a>
        <?php else: ?>
            <form class="search-form" role="search" method="get" action="<?= site_url('events') ?>">
                <label for="q" class="visually-hidden">Nama acara atau lokasi</label>
                <input id="q" name="q" class="form-control" type="search" maxlength="100" value="<?= esc($q,'attr') ?>" placeholder="Cari acara atau lokasi">
                <?php if ($category): ?><input type="hidden" name="category" value="<?= $category ?>"><?php endif ?>
                <button class="btn btn-primary" type="submit">Cari</button>
            </form>
        <?php endif ?>
    </div>
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Kategori acara">
        <a class="category-link <?= !$category && !$home ? 'active' : '' ?>" href="<?= site_url('events' . ($q !== '' ? '?' . http_build_query(['q'=>$q]) : '')) ?>">Semua</a>
        <?php foreach ($categories as $item): ?>
            <a class="category-link <?= (int)$item['id'] === $category ? 'active' : '' ?>" href="<?= site_url('events?' . http_build_query(['category'=>$item['id'],'q'=>$q])) ?>"><?= esc($item['name']) ?></a>
        <?php endforeach ?>
    </nav>
    <div class="row g-3 g-lg-4">
        <?php foreach ($events as $event): ?>
            <div class="col-sm-6 col-lg-3">
                <a class="event-card" href="<?= site_url('events/' . $event['slug']) ?>">
                    <img src="<?= base_url($event['poster'] ?: 'assets/hero.jpg') ?>" alt="" width="320" height="200">
                    <div class="body">
                        <span class="category-tag"><?= esc($event['category']) ?></span>
                        <h3><?= esc($event['name']) ?></h3>
                        <p class="small muted mb-3"><?= esc(jadwal($event['starts_at'],'d M Y')) ?> · <?= esc($event['venue']) ?></p>
                        <span class="price"><?= $event['price'] !== null ? 'Mulai ' . rp($event['price']) : 'Tiket belum tersedia' ?></span>
                    </div>
                </a>
            </div>
        <?php endforeach ?>
        <?php if (!$events): ?><p class="mb-0 py-4">Tidak ada acara yang cocok dengan pencarian.</p><?php endif ?>
    </div>
    <?php if ($pager): ?><div class="mt-4"><?= $pager ?></div><?php endif ?>
</section>
<?= $this->endSection() ?>
