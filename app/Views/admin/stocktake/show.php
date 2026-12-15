<?php
$resultLabels = [
    'pending' => 'Belum diperiksa',
    'found' => 'Ditemukan',
    'mismatch' => 'Ketidaksesuaian',
    'not_found' => 'Tidak ditemukan',
    'not_assessed' => 'Tidak diperiksa (dipinjam)',
];
$resultClasses = [
    'pending' => 'badge-warn',
    'found' => 'badge-ok',
    'mismatch' => 'badge-off',
    'not_found' => 'badge-off',
    'not_assessed' => '',
];
$statusLabels = [
    'tersedia' => 'Tersedia',
    'dipinjam' => 'Dipinjam',
    'baca_di_tempat' => 'Baca di tempat',
    'reserved' => 'Dipesan',
    'rusak' => 'Rusak',
    'hilang' => 'Hilang',
    'nonaktif' => 'Nonaktif',
];
$expected = (int) $summary['expected_total'];
$notAssessed = (int) $summary['not_assessed_total'];
$scope = max(0, $expected - $notAssessed);
$checked = (int) $summary['found_total'] + (int) $summary['mismatch_total'] + (int) $summary['not_found_total'];
$percent = $scope > 0 ? min(100, (int) round($checked / $scope * 100)) : 100;
?>
<div class="stocktake-page">
    <div class="stocktake-heading">
        <div>
            <a class="stocktake-back" href="<?= url('admin/stock-opname.php') ?>">← Kembali ke riwayat sesi</a>
            <h2><?= e($session['name']) ?></h2>
            <p class="muted">Periode <?= e(tanggal($session['period_start'])) ?> – <?= e(tanggal($session['period_end'])) ?> · Dibuat oleh <?= e($session['creator_name'] ?? '—') ?></p>
        </div>
        <div class="stocktake-report-links" aria-label="Unduh laporan">
            <a class="button button-ghost" href="<?= url('admin/stock-opname.php?action=export&id=' . (int) $session['id'] . '&format=csv') ?>">Unduh CSV</a>
            <a class="button button-primary" href="<?= url('admin/stock-opname.php?action=export&id=' . (int) $session['id'] . '&format=xlsx') ?>">Unduh Excel</a>
        </div>
    </div>

    <section class="stocktake-summary" aria-label="Ringkasan stock opname">
        <div class="stat"><span>Dalam snapshot</span><strong><?= $expected ?></strong><small>eksemplar</small></div>
        <div class="stat"><span>Ditemukan</span><strong><?= (int) $summary['found_total'] ?></strong><small>sesuai pemeriksaan</small></div>
        <div class="stat"><span><?= $session['status'] === 'open' ? 'Belum diperiksa' : 'Tidak ditemukan' ?></span><strong><?= $session['status'] === 'open' ? (int) $summary['pending_total'] : (int) $summary['not_found_total'] ?></strong><small><?= $session['status'] === 'open' ? 'eksemplar' : 'hanya pada laporan' ?></small></div>
        <div class="stat"><span>Ketidaksesuaian</span><strong><?= (int) $summary['mismatch_total'] + (int) $summary['out_of_scope_total'] ?></strong><small>termasuk <?= (int) $summary['out_of_scope_total'] ?> barcode di luar snapshot</small></div>
    </section>

    <section class="panel stocktake-progress-panel" aria-label="Progres sesi">
        <div class="stocktake-progress-heading">
            <strong>Progres pemeriksaan: <?= $percent ?>%</strong>
            <span><?= $checked ?> dari <?= $scope ?> eksemplar dalam cakupan</span>
        </div>
        <progress value="<?= $percent ?>" max="100" aria-label="Progres pemeriksaan <?= $percent ?> persen"><?= $percent ?>%</progress>
        <p class="muted">Eksemplar yang tidak dapat diperiksa karena sedang dipinjam (<?= $notAssessed ?>) tidak dihitung sebagai tertunda. Penutupan sesi hanya memberi hasil “Tidak ditemukan” pada laporan dan tidak mengubah status katalog.</p>
    </section>

    <?php if ($session['status'] === 'open'): ?>
        <section class="panel stocktake-scan-panel" aria-labelledby="stocktake-scan-title">
            <div class="panel-head"><h2 id="stocktake-scan-title">Periksa eksemplar</h2><span class="badge badge-warn">Sesi berlangsung</span></div>
            <form method="post" action="<?= url('admin/stock-opname.php?action=scan') ?>" class="form stocktake-scan-form">
                <?= csrf_field() ?>
                <input type="hidden" name="session_id" value="<?= (int) $session['id'] ?>">
                <label class="field" for="stocktake-barcode">
                    <span>Barcode eksemplar *</span>
                    <input id="stocktake-barcode" name="barcode" maxlength="40" required autocomplete="off" autocapitalize="characters" autofocus>
                </label>
                <label class="field" for="stocktake-result">
                    <span>Hasil pemeriksaan *</span>
                    <select id="stocktake-result" name="result" required>
                        <option value="found">Ditemukan dan sesuai</option>
                        <option value="mismatch">Ada ketidaksesuaian</option>
                    </select>
                </label>
                <label class="field stocktake-note-field" for="stocktake-notes">
                    <span>Catatan ketidaksesuaian</span>
                    <textarea id="stocktake-notes" name="notes" rows="2" maxlength="500" placeholder="Wajib diisi jika memilih ketidaksesuaian"></textarea>
                </label>
                <button class="button button-primary" type="submit">Simpan hasil pemeriksaan</button>
            </form>
        </section>
    <?php else: ?>
        <section class="panel stocktake-completed-notice" role="status">
            <strong>Sesi selesai</strong>
            <p>Ditutup pada <?= e($session['completed_at'] ? date('j M Y H:i', strtotime($session['completed_at'])) : '—') ?> oleh <?= e($session['completer_name'] ?? '—') ?>. Data katalog tidak diubah oleh penutupan ini.</p>
        </section>
    <?php endif; ?>

    <section class="panel stocktake-items-panel" aria-labelledby="stocktake-items-title">
        <div class="panel-head">
            <h2 id="stocktake-items-title">Daftar hasil pemeriksaan</h2>
            <span class="muted"><?= count($items) ?> baris · <?= (int) $summary['not_assessed_total'] ?> tidak diperiksa karena dipinjam</span>
        </div>
        <div class="table-wrap stocktake-table">
            <table class="table">
                <thead><tr><th>Barcode</th><th>Judul / eksemplar</th><th>Status awal</th><th>Hasil</th><th>Catatan</th><th>Diperiksa</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item):
                    $result = (string) $item['result'];
                    $title = $item['title_snapshot'] ?: 'Barcode di luar snapshot';
                    $copyNumber = $item['copy_number'] !== null ? ' · Eksemplar ' . (int) $item['copy_number'] : '';
                    $statusLabel = $item['expected_status'] === null
                        ? 'Di luar snapshot'
                        : ($statusLabels[$item['expected_status']] ?? ucfirst(str_replace('_', ' ', (string) $item['expected_status'])));
                ?>
                    <tr>
                        <td><code><?= e($item['barcode']) ?></code></td>
                        <td><strong><?= e($title) ?></strong><?= $copyNumber !== '' ? '<br><small class="muted">' . e($copyNumber) . '</small>' : '' ?></td>
                        <td><?= e($statusLabel) ?></td>
                        <td><span class="badge <?= e($resultClasses[$result] ?? '') ?>"><?= e($resultLabels[$result] ?? $result) ?></span></td>
                        <td><?= e($item['notes'] ?? '—') ?></td>
                        <td><?= e($item['scanner_name'] ?? '—') ?><?= $item['scanned_at'] ? '<br><small class="muted">' . e(date('j M Y H:i', strtotime($item['scanned_at']))) . '</small>' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$items): ?><tr><td colspan="6" class="muted">Tidak ada eksemplar yang masuk snapshot sesi ini.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($session['status'] === 'open'): ?>
        <form method="post" action="<?= url('admin/stock-opname.php?action=complete') ?>" class="stocktake-complete-form" data-confirm="Tutup sesi stock opname? Eksemplar snapshot yang belum dipindai akan diberi hasil “Tidak ditemukan” pada laporan ini saja. Status koleksi dan data katalog tidak akan berubah.">
            <?= csrf_field() ?>
            <input type="hidden" name="session_id" value="<?= (int) $session['id'] ?>">
            <button type="submit" class="button button-ghost">Tutup sesi dan hasilkan laporan</button>
        </form>
    <?php endif; ?>
</div>
