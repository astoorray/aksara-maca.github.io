<div class="toolbar">
    <form method="get" class="search-inline">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, kode, email…">
        <button class="button button-ghost" type="submit">Cari</button>
    </form>
    <a class="button button-ghost" href="<?= url('admin/member-card.php') ?>">Cetak kartu anggota</a>
    <a class="button button-ghost" href="<?= url('admin/data-tools.php?section=members') ?>">Import / Export anggota</a>
    <a class="button button-primary" href="<?= url('admin/members.php?action=create') ?>">+ Tambah anggota</a>
</div>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Kode</th><th>Anggota</th><th>Kontak</th><th>Status</th><th class="col-actions">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $m): ?>
        <tr>
            <td><?= e($m['member_code']) ?></td>
            <td><strong><?= e($m['name']) ?></strong><br><small class="muted">Bergabung <?= tanggal($m['joined_at']) ?></small></td>
            <td><?= e($m['email'] ?: '—') ?><br><small class="muted"><?= e($m['phone'] ?: '') ?></small></td>
            <td><span class="badge <?= $m['status'] === 'aktif' ? 'badge-ok' : 'badge-off' ?>"><?= e(ucfirst($m['status'])) ?></span></td>
            <td class="col-actions">
                <a class="link-action" href="<?= url('admin/member-card.php?q=' . urlencode((string) $m['member_code'])) ?>">Cetak kartu</a>
                <a class="link-action" href="<?= url('admin/members.php?action=edit&id=' . (int) $m['id']) ?>">Ubah</a>
                <form method="post" action="<?= url('admin/members.php?action=destroy&id=' . (int) $m['id']) ?>" data-confirm="Hapus anggota “<?= e($m['name']) ?>”?" class="inline-form">
                    <?= csrf_field() ?><button type="submit" class="link-action link-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Tidak ada anggota.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
