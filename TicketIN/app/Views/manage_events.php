<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <h1 class="mb-0">Kelola acara</h1><a class="btn btn-primary" href="<?= site_url('admin/events/new') ?>">Tambah acara</a>
    </div>
    <div class="table-responsive surface">
        <table class="table align-middle">
            <thead><tr><th>Acara</th><th>Jadwal</th><th>Organizer</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($events as $event): ?><tr>
                <td><strong><?= esc($event['name']) ?></strong><br><small><?= esc($event['category']) ?> · <?= esc($event['venue']) ?></small></td>
                <td><?= esc(jadwal($event['starts_at'])) ?></td><td><?= esc($event['organizer']) ?></td>
                <td><span class="status-tag status-<?= esc($event['status'],'attr') ?>"><?= esc(status_tiket($event['status'])) ?></span></td>
                <td><div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/events/' . $event['id'] . '/edit') ?>">Edit</a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/events/' . $event['id'] . '/tickets') ?>">Tiket</a>
                    <?php if ($event['status'] !== 'archived'): ?>
                        <form method="post" action="<?= site_url('admin/events/' . $event['id']) ?>" onsubmit="return confirm('Arsipkan acara ini?')">
                            <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Arsipkan</button>
                        </form>
                    <?php endif ?>
                </div></td>
            </tr><?php endforeach ?>
            <?php if (!$events): ?><tr><td colspan="5">Belum ada acara.</td></tr><?php endif ?></tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
