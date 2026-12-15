<?php require __DIR__ . '/_navigation.php'; ?>
<section class="book-label-page" data-label-printing data-label-type="call-number">
    <div class="book-label-toolbar">
        <div>
            <p class="eyebrow"><span></span> Label punggung buku</p>
            <h2>Cetak Label Call Number</h2>
            <p class="muted">Nomor panggil dan nomor klasifikasi diambil langsung dari data katalog; pencetakan tidak mengubah data buku.</p>
        </div>
        <div class="book-label-actions">
            <button class="button button-primary" type="button" data-print-labels disabled>Cetak</button>
            <a class="button button-ghost" href="<?= url('admin/books.php') ?>">Kembali</a>
        </div>
    </div>

    <form method="get" action="<?= url('admin/call-number-labels.php') ?>" class="search-inline book-label-search" role="search">
        <label class="sr-only" for="call-label-search">Cari buku atau nomor panggil</label>
        <input id="call-label-search" type="search" name="q" value="<?= e($query) ?>" maxlength="120" placeholder="Judul, pengarang, ISBN, atau nomor panggil…">
        <button class="button button-ghost" type="submit">Cari</button>
    </form>
    <?php if ($searchError !== ''): ?><p class="flash flash-error" role="alert"><?= e($searchError) ?></p><?php endif; ?>
    <?php if ($query === ''): ?>
        <p class="panel muted">Masukkan kata pencarian untuk menampilkan buku.</p>
    <?php elseif (!$rows): ?>
        <p class="panel muted">Tidak ada buku yang cocok dengan pencarian.</p>
    <?php else: ?>
        <p class="muted"><?= count($rows) ?> buku ditemukan.</p>
        <div class="table-wrap">
            <table class="table book-label-table">
                <thead><tr><th>Pilih</th><th>Judul / pengarang</th><th>Call number</th><th>Nomor klasifikasi</th><th>ISBN</th></tr></thead>
                <tbody data-label-options>
                <?php foreach ($rows as $row): ?>
                    <tr data-label-row
                        data-title="<?= e($row['title']) ?>"
                        data-author="<?= e($row['author']) ?>"
                        data-call-number="<?= e($row['call_number'] ?? '') ?>"
                        data-classification="<?= e($row['classification_number'] ?? '') ?>"
                        data-shelf="<?= e($row['shelf_location'] ?? '') ?>"
                        data-year="<?= e((string) ($row['year'] ?? '')) ?>">
                        <td><input type="checkbox" data-label-choice aria-label="Pilih buku <?= e($row['title']) ?>" <?= trim((string) $row['call_number']) === '' ? 'disabled' : '' ?>></td>
                        <td><strong><?= e($row['title']) ?></strong><br><small><?= e($row['author']) ?></small></td>
                        <td><code><?= e($row['call_number'] ?: '—') ?></code></td>
                        <td><?= e($row['classification_number'] ?: '—') ?><?= trim((string) $row['call_number']) === '' ? '<br><small class="muted">Call number belum diisi</small>' : '' ?></td>
                        <td><?= e($row['isbn'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <section class="book-label-preview-section" aria-labelledby="call-label-preview-title">
        <div class="book-label-preview-heading">
            <div><h3 id="call-label-preview-title">Pratinjau label call number</h3><p class="muted" data-label-count aria-live="polite">Pilih buku untuk melihat pratinjau.</p></div>
            <div class="label-size-controls">
                <label>Lebar (mm) <input type="number" min="20" max="80" value="32" data-label-width></label>
                <label>Tinggi (mm) <input type="number" min="35" max="150" value="70" data-label-height></label>
            </div>
        </div>
        <div class="book-label-preview" data-label-preview style="--label-width:32mm;--label-height:70mm">
            <p class="label-preview-empty">Belum ada label dipilih.</p>
        </div>
    </section>
</section>
<script src="<?= asset('js/book-labels.js') ?>" defer></script>
