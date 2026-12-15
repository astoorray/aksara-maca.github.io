<?php require __DIR__ . '/_navigation.php'; ?>
<?php require __DIR__ . '/_rack-guide.php'; ?>
<div class="toolbar">
    <form method="get" class="search-inline">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, ISBN, call number…">
        <button class="button button-ghost" type="submit">Cari</button>
    </form>
    <a class="button button-primary" href="<?= url('admin/books.php?action=create') ?>">+ Tambah buku</a>
</div>
<div class="table-wrap">
<table class="table" data-filterable>
    <thead><tr><th>Buku</th><th>Call number</th><th>Kategori</th><th>Rak</th><th>Stok</th><th class="col-actions">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $b): $cover = cover_image_url($b['cover_file'] ?? null, $b['cover_url'] ?? null); ?>
        <tr>
            <td>
                <div class="admin-book-record">
                    <div class="book-card-cover admin-book-cover <?= $cover ? '' : cover_class($b['id']) ?>" aria-hidden="true">
                        <?php if ($cover): ?>
                            <img src="<?= e($cover) ?>" alt="" class="book-cover-img" loading="lazy" decoding="async">
                        <?php else: ?>
                            <span><?= e($b['title']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="admin-book-record__text">
                        <strong><?= e($b['title']) ?></strong><br>
                        <small class="muted"><?= e($b['author']) ?><?= $b['isbn'] ? ' · ' . e($b['isbn']) : '' ?></small>
                    </div>
                </div>
            </td>
            <td><code><?= e($b['call_number']) ?></code></td>
            <td><?= e($b['category_name']) ?></td>
            <td><?= e($b['shelf_location'] ?: '—') ?></td>
            <td><span class="badge <?= (int) $b['available_copies'] > 0 ? 'badge-ok' : 'badge-off' ?>"><?= (int) $b['available_copies'] ?>/<?= (int) $b['total_copies'] ?></span></td>
            <td class="col-actions">
                <a class="link-action" href="<?= url('admin/books.php?action=edit&id=' . (int) $b['id']) ?>">Ubah</a>
                <form method="post" action="<?= url('admin/books.php?action=destroy&id=' . (int) $b['id']) ?>" data-confirm="Hapus buku “<?= e($b['title']) ?>”?" class="inline-form">
                    <?= csrf_field() ?><button type="submit" class="link-action link-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">Tidak ada buku.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
