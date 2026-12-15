<div class="stocktake-page">
    <p class="stocktake-intro">Catat hasil pemeriksaan fisik eksemplar dengan snapshot katalog. Hasil stock opname tidak mengubah status atau jumlah koleksi.</p>

    <section class="panel stocktake-create" aria-labelledby="stocktake-create-title">
        <div class="panel-head"><h2 id="stocktake-create-title">Buat sesi stock opname</h2></div>
        <form method="post" action="<?= url('admin/stock-opname.php?action=create') ?>" class="form stocktake-create-form">
            <?= csrf_field() ?>
            <label class="field" for="stocktake-name">
                <span>Nama sesi *</span>
                <input id="stocktake-name" name="name" value="<?= old('name') ?>" maxlength="120" required>
                <?= field_error($errors, 'name') ?>
            </label>
            <label class="field" for="stocktake-period-start">
                <span>Tanggal mulai periode *</span>
                <input id="stocktake-period-start" name="period_start" type="date" value="<?= old('period_start', date('Y-m-d')) ?>" required>
                <?= field_error($errors, 'period_start') ?>
            </label>
            <label class="field" for="stocktake-period-end">
                <span>Tanggal akhir periode *</span>
                <input id="stocktake-period-end" name="period_end" type="date" value="<?= old('period_end', date('Y-m-d')) ?>" required>
                <?= field_error($errors, 'period_end') ?>
            </label>
            <p class="muted stocktake-create-note">Sesi menyimpan snapshot eksemplar aktif saat dibuat. Eksemplar yang sedang dipinjam dicatat terpisah dan tidak otomatis dinyatakan hilang.</p>
            <button class="button button-primary" type="submit">Buat sesi</button>
        </form>
    </section>

    <section class="panel stocktake-sessions" aria-labelledby="stocktake-sessions-title">
        <div class="panel-head"><h2 id="stocktake-sessions-title">Riwayat sesi</h2></div>
        <?php if ($sessions): ?>
            <div class="table-wrap stocktake-table">
                <table class="table">
                    <thead>
                    <tr><th>Sesi</th><th>Periode</th><th>Status</th><th>Progres</th><th>Dibuat oleh</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sessions as $row):
                        $expected = (int) $row['expected_total'];
                        $notAssessed = (int) $row['not_assessed_total'];
                        $scope = max(0, $expected - $notAssessed);
                        $checked = (int) $row['found_total'] + (int) $row['mismatch_total'] + (int) $row['not_found_total'];
                        $percent = $scope > 0 ? min(100, (int) round($checked / $scope * 100)) : 100;
                    ?>
                        <tr>
                            <td><strong><?= e($row['name']) ?></strong><br><small class="muted"><?= $expected ?> eksemplar dalam snapshot</small></td>
                            <td><?= e(tanggal($row['period_start'])) ?> – <?= e(tanggal($row['period_end'])) ?></td>
                            <td><span class="badge <?= $row['status'] === 'open' ? 'badge-warn' : 'badge-ok' ?>"><?= $row['status'] === 'open' ? 'Berlangsung' : 'Selesai' ?></span></td>
                            <td>
                                <span><?= $percent ?>% · <?= $checked ?>/<?= $scope ?> diperiksa</span>
                                <?php if ((int) $row['out_of_scope_total'] > 0): ?><br><small class="muted"><?= (int) $row['out_of_scope_total'] ?> barcode di luar snapshot</small><?php endif; ?>
                            </td>
                            <td><?= e($row['creator_name'] ?? '—') ?></td>
                            <td><a class="link-action" href="<?= url('admin/stock-opname.php?action=show&id=' . (int) $row['id']) ?>">Detail dan laporan</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">Belum ada sesi stock opname. Buat sesi untuk memulai pemeriksaan eksemplar.</p>
        <?php endif; ?>
    </section>
</div>
