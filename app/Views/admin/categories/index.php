<div class="toolbar"><span></span><a class="button button-primary" href="<?= url('admin/categories.php?action=create') ?>">+ Tambah kategori</a></div>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Simbol</th><th>Nama</th><th>Label</th><th>Buku</th><th class="col-actions">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c): ?>
        <tr>
            <td class="sym"><?= e($c['symbol']) ?></td>
            <td><strong><?= e($c['name']) ?></strong><br><small class="muted"><?= e($c['description']) ?></small></td>
            <td><?= e($c['label']) ?></td>
            <td><?= (int) $c['book_count'] ?></td>
            <td class="col-actions">
                <a class="link-action" href="<?= url('admin/categories.php?action=edit&id=' . (int) $c['id']) ?>">Ubah</a>
                <form method="post" action="<?= url('admin/categories.php?action=destroy&id=' . (int) $c['id']) ?>" data-confirm="Hapus kategori “<?= e($c['name']) ?>”?" class="inline-form">
                    <?= csrf_field() ?><button type="submit" class="link-action link-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
