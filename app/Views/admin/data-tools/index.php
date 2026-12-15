<?php
$section = $section ?? 'all';
$showBooks = in_array($section, ['all', 'books'], true);
$showMembers = in_array($section, ['all', 'members'], true);
$showReports = in_array($section, ['all', 'reports'], true);
$sectionIntro = match ($section) {
    'books' => 'Impor dan ekspor bibliografi serta data eksemplar buku.',
    'members' => 'Impor dan ekspor data keanggotaan perpustakaan.',
    'reports' => 'Unduh laporan transaksi perpustakaan dalam format CSV atau Excel.',
    default => 'Kelola impor koleksi dan anggota, serta unduh laporan yang tersedia.',
};
?>
<p class="data-tools-intro"><?= e($sectionIntro) ?></p>

<?php if ($showBooks || $showMembers): ?>
    <div class="data-tools-grid <?= $section !== 'all' ? 'data-tools-grid--single' : '' ?>">
        <?php if ($showBooks): ?>
            <section class="panel data-tools-panel" aria-labelledby="book-import-title">
                <div class="panel-head"><h2 id="book-import-title">Impor koleksi buku</h2></div>
                <p class="muted">Setiap baris mewakili satu judul bibliografi. Jumlah eksemplar akan dibuat terpisah memakai sinkronisasi koleksi yang sudah ada.</p>
                <div class="data-template-links">
                    <a href="<?= url('admin/data-tools.php?action=template&dataset=books&format=csv') ?>">Template CSV</a>
                    <a href="<?= url('admin/data-tools.php?action=template&dataset=books&format=xlsx') ?>">Template Excel</a>
                </div>
                <form method="post" action="<?= url('admin/data-tools.php?action=preview') ?>" class="form data-import-form" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="dataset" value="books">
                    <label class="field" for="book-data-file"><span>Berkas buku (.csv, .xls, atau .xlsx)</span>
                        <input id="book-data-file" name="data_file" type="file" accept=".csv,.xls,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                    </label>
                    <small class="muted">Maksimal 5 MB dan 2.000 baris. Lokasi rak mengikuti kategori; ISBN dan call number yang sudah terdaftar akan ditolak.</small>
                    <button class="button button-primary" type="submit">Pratinjau data buku</button>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($showMembers): ?>
            <section class="panel data-tools-panel" aria-labelledby="member-import-title">
                <div class="panel-head"><h2 id="member-import-title">Impor anggota</h2></div>
                <p class="muted">Impor membuat data keanggotaan perpustakaan saja, bukan akun login. Kode anggota wajib unik.</p>
                <div class="data-template-links">
                    <a href="<?= url('admin/data-tools.php?action=template&dataset=members&format=csv') ?>">Template CSV</a>
                    <a href="<?= url('admin/data-tools.php?action=template&dataset=members&format=xlsx') ?>">Template Excel</a>
                </div>
                <form method="post" action="<?= url('admin/data-tools.php?action=preview') ?>" class="form data-import-form" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="dataset" value="members">
                    <label class="field" for="member-data-file"><span>Berkas anggota (.csv, .xls, atau .xlsx)</span>
                        <input id="member-data-file" name="data_file" type="file" accept=".csv,.xls,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                    </label>
                    <small class="muted">Kolom tanggal bergabung menggunakan YYYY-MM-DD. Status kosong akan diisi “aktif”.</small>
                    <button class="button button-primary" type="submit">Pratinjau data anggota</button>
                </form>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($showBooks): ?>
    <section class="panel data-tools-panel data-export-panel" aria-labelledby="book-export-title">
        <div class="panel-head"><h2 id="book-export-title">Ekspor koleksi buku</h2></div>
        <p class="muted">Berkas Excel koleksi memisahkan lembar Bibliografi dan Eksemplar. Data barcode dan status eksemplar tetap terpisah dari data bibliografi.</p>
        <div class="data-export-list">
            <div>
                <strong>Seluruh koleksi</strong>
                <span>Excel dengan lembar Bibliografi dan Eksemplar</span>
                <a class="button button-primary" href="<?= url('admin/data-tools.php?action=export&dataset=collection&format=xlsx') ?>">Unduh koleksi Excel</a>
            </div>
            <div>
                <strong>Data bibliografi</strong>
                <span>CSV satu baris per judul buku</span>
                <a class="button button-ghost" href="<?= url('admin/data-tools.php?action=export&dataset=bibliography&format=csv') ?>">Unduh bibliografi CSV</a>
            </div>
            <div>
                <strong>Inventaris eksemplar</strong>
                <span>CSV satu baris per eksemplar</span>
                <a class="button button-ghost" href="<?= url('admin/data-tools.php?action=export&dataset=copies&format=csv') ?>">Unduh eksemplar CSV</a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($showMembers): ?>
    <section class="panel data-tools-panel data-export-panel" aria-labelledby="member-export-title">
        <div class="panel-head"><h2 id="member-export-title">Ekspor data anggota</h2></div>
        <p class="muted">Berkas memuat kode, nama, informasi kontak, status, dan tanggal bergabung. Simpan data pribadi ini dengan aman.</p>
        <div class="data-export-list data-export-list--compact">
            <div>
                <strong>Daftar anggota</strong>
                <span>Satu baris per anggota</span>
                <div class="data-export-actions">
                    <a class="button button-ghost" href="<?= url('admin/data-tools.php?action=export&dataset=members&format=csv') ?>">CSV</a>
                    <a class="button button-ghost" href="<?= url('admin/data-tools.php?action=export&dataset=members&format=xlsx') ?>">Excel</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($showReports): ?>
    <section class="panel data-tools-panel data-export-panel" aria-labelledby="report-export-title">
        <div class="panel-head"><h2 id="report-export-title">Ekspor laporan</h2></div>
        <div class="data-export-list data-export-list--compact">
            <div>
                <strong>Laporan peminjaman</strong>
                <span>Transaksi, status, anggota, eksemplar, dan tanggal jatuh tempo</span>
                <div class="data-export-actions">
                    <a class="button button-ghost" href="<?= url('admin/data-tools.php?action=export&dataset=loans&format=csv') ?>">Unduh CSV</a>
                    <a class="button button-primary" href="<?= url('admin/data-tools.php?action=export&dataset=loans&format=xlsx') ?>">Unduh Excel</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($result && ($section === 'all' || $section === ($result['dataset'] ?? ''))): ?>
    <?php $datasetLabel = ($result['dataset'] ?? '') === 'members' ? 'anggota' : 'buku'; ?>
    <section class="panel data-import-result" aria-labelledby="import-result-title">
        <div class="panel-head"><h2 id="import-result-title">Laporan impor <?= e($datasetLabel) ?></h2></div>
        <p role="status" aria-live="polite">
            <strong><?= (int) ($result['imported'] ?? 0) ?> berhasil</strong>,
            <strong><?= count($result['failed_rows'] ?? []) ?> gagal</strong>
            dari <?= (int) ($result['total'] ?? 0) ?> baris data.
        </p>
        <?php if (!empty($result['failed_rows'])): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Baris</th><th>Data</th><th>Alasan gagal</th></tr></thead>
                    <tbody>
                    <?php foreach ($result['failed_rows'] as $failure):
                        $values = is_array($failure['values'] ?? null) ? $failure['values'] : [];
                        $record = ($result['dataset'] ?? '') === 'members'
                            ? ($values['member_code'] ?? $values['name'] ?? 'Anggota')
                            : ($values['title'] ?? 'Buku'); ?>
                        <tr>
                            <td><?= (int) ($failure['line'] ?? 0) ?></td>
                            <td><?= e((string) $record) ?></td>
                            <td><?= e((string) ($failure['reason'] ?? 'Data tidak dapat disimpan.')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">Semua baris yang diproses berhasil disimpan.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($preview && ($section === 'all' || $section === ($preview['dataset'] ?? ''))): ?>
    <section class="panel data-import-preview" aria-labelledby="import-preview-title">
        <div class="panel-head">
            <h2 id="import-preview-title">Pratinjau impor <?= ($preview['dataset'] ?? '') === 'members' ? 'anggota' : 'buku' ?></h2>
            <span class="muted"><?= (int) ($preview['total'] ?? 0) ?> baris data</span>
        </div>
        <?php if (!empty($preview['file_error'])): ?>
            <p class="flash flash-error" role="alert"><?= e($preview['file_error']) ?></p>
            <form method="post" action="<?= url('admin/data-tools.php?action=discard') ?>">
                <?= csrf_field() ?>
                <button class="button button-ghost" type="submit">Tutup pratinjau</button>
            </form>
        <?php else: ?>
            <p class="muted">
                <?= count($preview['valid_rows'] ?? []) ?> baris siap diimpor ·
                <?= count($preview['failed_rows'] ?? []) ?> baris perlu diperbaiki.
                Baris gagal tidak akan disimpan.
            </p>
            <div class="table-wrap data-preview-table">
                <table class="table">
                    <thead>
                    <?php if (($preview['dataset'] ?? '') === 'members'): ?>
                        <tr><th>Baris</th><th>Kode anggota</th><th>Nama</th><th>Email</th><th>Status</th><th>Validasi</th></tr>
                    <?php else: ?>
                        <tr><th>Baris</th><th>Kategori</th><th>Judul</th><th>Penulis</th><th>ISBN</th><th>Call number</th><th>Cetakan ke-</th><th>Eksemplar</th><th>Validasi</th></tr>
                    <?php endif; ?>
                    </thead>
                    <tbody>
                    <?php foreach ($preview['preview_rows'] as $row): $values = $row['values']; ?>
                        <tr>
                            <td><?= (int) $row['line'] ?></td>
                            <?php if (($preview['dataset'] ?? '') === 'members'): ?>
                                <td><?= e($values['member_code'] ?? '') ?></td>
                                <td><?= e($values['name'] ?? '') ?></td>
                                <td><?= e($values['email'] ?? '') ?></td>
                                <td><?= e($values['status'] ?? '') ?></td>
                            <?php else: ?>
                                <td><?= e($values['category'] ?? '') ?></td>
                                <td><?= e($values['title'] ?? '') ?></td>
                                <td><?= e($values['author'] ?? '') ?></td>
                                <td><?= e($values['isbn'] ?? '') ?></td>
                                <td><?= e($values['call_number'] ?? '') ?></td>
                                <td><?= e($values['printing_number'] ?? '') ?></td>
                                <td><?= e($values['total_copies'] ?? '') ?></td>
                            <?php endif; ?>
                            <td class="<?= $row['errors'] ? 'text-warn' : 'muted' ?>">
                                <?= $row['errors'] ? e(implode(' ', $row['errors'])) : 'Siap diimpor' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$preview['preview_rows']): ?><tr><td colspan="9" class="muted">Berkas belum berisi baris data.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="form-actions">
                <?php if (!empty($preview['valid_rows'])): ?>
                    <form method="post" action="<?= url('admin/data-tools.php?action=import') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="submission_token" value="<?= e($preview['token']) ?>">
                        <button class="button button-primary" type="submit">Impor <?= count($preview['valid_rows']) ?> baris valid</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= url('admin/data-tools.php?action=discard') ?>">
                    <?= csrf_field() ?>
                    <button class="button button-ghost" type="submit">Batalkan pratinjau</button>
                </form>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
