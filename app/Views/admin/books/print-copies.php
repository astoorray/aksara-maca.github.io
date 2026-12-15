<?php require __DIR__ . '/_navigation.php'; ?>
<section class="book-label-page" data-label-printing data-label-type="copy">
    <div class="book-label-toolbar">
        <div>
            <p class="eyebrow"><span></span> Label inventaris</p>
            <h2>Cetak Eksemplar</h2>
            <p class="muted">Cari judul, pengarang, ISBN, call number, atau barcode. Pilih eksemplar dan jumlah label yang diperlukan.</p>
        </div>
        <div class="book-label-actions">
            <button class="button button-primary" type="button" data-print-labels disabled>Cetak</button>
            <a class="button button-ghost" href="<?= url('admin/books.php') ?>">Kembali</a>
        </div>
    </div>

    <form method="get" action="<?= url('admin/book-copies-print.php') ?>" class="search-inline book-label-search" role="search">
        <label class="sr-only" for="copy-label-search">Cari buku, ISBN, atau barcode</label>
        <input id="copy-label-search" type="search" name="q" value="<?= e($query) ?>" maxlength="120" placeholder="Judul, ISBN, barcode, atau nomor panggil…">
        <button class="button button-ghost" type="submit">Cari</button>
    </form>
    <?php if ($searchError !== ''): ?><p class="flash flash-error" role="alert"><?= e($searchError) ?></p><?php endif; ?>
    <?php if ($query === ''): ?>
        <p class="panel muted">Masukkan kata pencarian untuk menampilkan eksemplar.</p>
    <?php elseif (!$rows): ?>
        <p class="panel muted">Tidak ada eksemplar yang cocok dengan pencarian.</p>
    <?php else: ?>
        <p class="muted"><?= count($rows) ?> eksemplar ditemukan.</p>
        <div class="table-wrap">
            <table class="table book-label-table">
                <thead><tr><th>Pilih</th><th>Judul / pengarang</th><th>Kode eksemplar</th><th>Call number</th><th>Lokasi rak</th><th>Status</th><th>Jumlah label</th></tr></thead>
                <tbody data-label-options>
                <?php foreach ($rows as $row): ?>
                    <tr data-label-row
                        data-title="<?= e($row['title']) ?>"
                        data-author="<?= e($row['author']) ?>"
                        data-barcode="<?= e($row['barcode']) ?>"
                        data-call-number="<?= e($row['call_number'] ?? '') ?>"
                        data-shelf="<?= e($row['copy_shelf_location'] ?? '') ?>"
                        data-isbn="<?= e($row['isbn'] ?? '') ?>">
                        <td><input type="checkbox" data-label-choice aria-label="Pilih eksemplar <?= e($row['barcode']) ?>"></td>
                        <td><strong><?= e($row['title']) ?></strong><br><small><?= e($row['author']) ?></small></td>
                        <td><code><?= e($row['barcode']) ?></code><span hidden data-barcode-svg><?= code39_svg((string) $row['barcode'], 'Barcode eksemplar ' . (string) $row['barcode'], 30) ?? '' ?></span></td>
                        <td><?= e($row['call_number'] ?: '—') ?></td>
                        <td><?= e($row['copy_shelf_location'] ?: '—') ?></td>
                        <td><?= e(ucfirst(str_replace('_', ' ', (string) $row['status']))) ?></td>
                        <td><input class="label-quantity" type="number" min="1" max="50" value="1" data-label-quantity disabled aria-label="Jumlah label untuk <?= e($row['barcode']) ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <section class="book-label-preview-section" aria-labelledby="copy-label-preview-title">
        <div class="book-label-preview-heading">
            <div><h3 id="copy-label-preview-title">Pratinjau label eksemplar</h3><p class="muted" data-label-count aria-live="polite">Pilih eksemplar untuk melihat pratinjau.</p></div>
            <div class="label-size-controls">
                <label>Lebar (mm) <input type="number" min="25" max="150" value="65" data-label-width></label>
                <label>Tinggi (mm) <input type="number" min="20" max="100" value="35" data-label-height></label>
            </div>
        </div>
        <div class="book-label-preview" data-label-preview style="--label-width:65mm;--label-height:35mm">
            <p class="label-preview-empty">Belum ada label dipilih.</p>
        </div>
    </section>
</section>
<script src="<?= asset('js/book-labels.js') ?>" defer></script>
