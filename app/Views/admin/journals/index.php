<div class="toolbar">
    <form method="get" class="search-inline">
        <label class="sr-only" for="admin-journal-search">Cari artikel jurnal</label>
        <input id="admin-journal-search" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, jurnal, tahun…">
        <button class="button button-ghost" type="submit">Cari</button>
    </form>
    <a class="button button-primary" href="<?= url('admin/journals.php?action=create') ?>">+ Tambah artikel jurnal</a>
</div>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Artikel</th><th>Terbitan</th><th>Tahun</th><th>Status</th><th class="col-actions">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $article): ?>
        <tr>
            <td><strong><?= e($article['title']) ?></strong><br><small class="muted"><?= e($article['author']) ?></small></td>
            <td><?= e($article['journal_name']) ?><?= $article['volume'] ? ' · Vol. ' . e($article['volume']) : '' ?><?= $article['issue'] ? ' · No. ' . e($article['issue']) : '' ?></td>
            <td><?= (int) $article['publication_year'] ?></td>
            <td><span class="badge <?= $article['status'] === 'published' ? 'badge-ok' : 'badge-warn' ?>"><?= $article['status'] === 'published' ? 'Terbit' : 'Draf' ?></span></td>
            <td class="col-actions">
                <?php if ($article['status'] === 'published'): ?><a class="link-action" href="<?= url('ejurnal.php?id=' . (int) $article['id']) ?>" target="_blank" rel="noopener noreferrer">Lihat</a><?php endif; ?>
                <a class="link-action" href="<?= url('admin/journals.php?action=edit&id=' . (int) $article['id']) ?>">Ubah</a>
                <form method="post" action="<?= url('admin/journals.php?action=destroy&id=' . (int) $article['id']) ?>" data-confirm="Hapus artikel “<?= e($article['title']) ?>”?" class="inline-form">
                    <?= csrf_field() ?><button type="submit" class="link-action link-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Tidak ada artikel jurnal<?= $q !== '' ? ' yang cocok dengan pencarian' : '' ?>.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
