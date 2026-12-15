<?php
$r = $record;
$action = $r ? 'update&id=' . (int) $r['id'] : 'store';
$sel = (int) old('category_id', (string) ($r['category_id'] ?? 0));
$selectedRack = $rackByCategory[$sel] ?? '';
$shelfValue = $selectedRack !== '' ? $selectedRack : old('shelf_location', $r['shelf_location'] ?? '');
?>
<?php require __DIR__ . '/_navigation.php'; ?>
<form method="post" action="<?= url('admin/books.php?action=' . $action) ?>" class="form form-card" enctype="multipart/form-data" data-loading-text="Menyimpan data buku dan eksemplar…">
    <?= csrf_field() ?>
    <div class="form-grid">
        <label class="field span-2"><span>Judul *</span>
            <input name="title" value="<?= old('title', $r['title'] ?? '') ?>" maxlength="200" required><?= field_error($errors, 'title') ?></label>
        <label class="field"><span>Penulis *</span>
            <input name="author" value="<?= old('author', $r['author'] ?? '') ?>" maxlength="150" required><?= field_error($errors, 'author') ?></label>
        <label class="field"><span>Kategori *</span>
            <select name="category_id" required>
                <option value="">— pilih —</option>
                <?php foreach ($categories as $c): $rackLocation = $rackByCategory[(int) $c['id']] ?? ''; ?>
                    <option value="<?= (int) $c['id'] ?>" data-rack="<?= e($rackLocation) ?>" <?= $sel === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?><?= $rackLocation !== '' ? ' · ' . e($c['label']) . ' · ' . e($rackLocation) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select><?= field_error($errors, 'category_id') ?></label>
        <label class="field"><span>Call number *</span>
            <input name="call_number" id="callNumber" value="<?= old('call_number', $r['call_number'] ?? '') ?>" maxlength="50" placeholder="mis. 899.2213 PRA b" required><?= field_error($errors, 'call_number') ?></label>
        <label class="field"><span>Nomor klasifikasi</span>
            <input name="classification_number" id="classNumber" value="<?= old('classification_number', $r['classification_number'] ?? '') ?>" maxlength="50" placeholder="otomatis sama dengan call number"><?= field_error($errors, 'classification_number') ?>
            <small class="muted">Otomatis mengikuti call number, tetapi boleh diubah sendiri.</small></label>
        <label class="field"><span>ISBN</span>
            <input name="isbn" value="<?= old('isbn', $r['isbn'] ?? '') ?>" maxlength="20"><?= field_error($errors, 'isbn') ?></label>
        <label class="field"><span>Penerbit</span>
            <input name="publisher" value="<?= old('publisher', $r['publisher'] ?? '') ?>" maxlength="150"><?= field_error($errors, 'publisher') ?></label>
        <label class="field"><span>Kota terbit</span>
            <input name="publication_city" value="<?= old('publication_city', $r['publication_city'] ?? '') ?>" maxlength="100"><?= field_error($errors, 'publication_city') ?></label>
        <label class="field"><span>Sampul buku (file)</span>
            <input type="file" name="cover_file" accept="image/*"><?= field_error($errors, 'cover_file') ?>
            <?php if (!empty($r['cover_file'] ?? '')): ?><small class="muted">Sampul aktif: <?= e(basename((string) $r['cover_file'])) ?></small><?php endif; ?></label>
        <label class="field"><span>Link sampul</span>
            <input type="url" name="cover_url" value="<?= old('cover_url', $r['cover_url'] ?? '') ?>" placeholder="https://..."><?= field_error($errors, 'cover_url') ?></label>
        <label class="field"><span>Tahun terbit</span>
            <input name="year" type="number" value="<?= old('year', (string) ($r['year'] ?? '')) ?>" min="1000" max="<?= (int) date('Y') + 1 ?>"><?= field_error($errors, 'year') ?></label>
        <label class="field"><span>Cetakan ke- (opsional)</span>
            <input name="printing_number" type="number" value="<?= old('printing_number', (string) ($r['printing_number'] ?? '')) ?>" min="1" max="65535" step="1" placeholder="Boleh dikosongkan"><?= field_error($errors, 'printing_number') ?>
            <small class="muted">Isi jika nomor cetakan tercantum pada buku; jika tidak, biarkan kosong.</small></label>
        <div class="field">
            <label for="total-copies">Jumlah eksemplar *</label>
            <div class="copy-count-control">
                <input id="total-copies" name="total_copies" type="number" min="1" max="9999" value="<?= old('total_copies', (string) ($r['total_copies'] ?? 1)) ?>" required>
                <button class="button button-ghost" type="button" data-add-book-copy>Tambah Eksemplar</button>
            </div>
            <?= field_error($errors, 'total_copies') ?>
            <small class="muted">Jumlah fisik disinkronkan saat buku disimpan.</small>
        </div>
        <label class="field"><span>Lokasi rak</span>
            <input name="shelf_location" data-book-shelf-location value="<?= e($shelfValue) ?>" maxlength="30" placeholder="mis. Rak 01" <?= $selectedRack !== '' ? 'readonly' : '' ?>><?= field_error($errors, 'shelf_location') ?>
            <small class="muted" data-book-shelf-help><?= $selectedRack !== '' ? 'Otomatis mengikuti kategori; seluruh eksemplar memakai lokasi yang sama.' : 'Kategori tanpa rak tetap dapat menggunakan lokasi manual.' ?></small></label>
        <label class="field span-2"><span>Sinopsis</span>
            <textarea name="synopsis" rows="5"><?= old('synopsis', $r['synopsis'] ?? '') ?></textarea></label>
    </div>
    <?php if ($r): ?>
        <section class="book-copy-inventory" aria-labelledby="book-copy-inventory-title">
            <h2 id="book-copy-inventory-title">Daftar eksemplar buku</h2>
            <?php if ($copies): ?>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>No.</th><th>Kode eksemplar</th><th>Status</th><th>Lokasi rak</th></tr></thead>
                    <tbody><?php foreach ($copies as $copy): ?>
                        <tr>
                            <td><?= (int) $copy['copy_number'] ?></td>
                            <td><?= e($copy['barcode']) ?></td>
                            <td><?= e(ucfirst(str_replace('_', ' ', $copy['status']))) ?></td>
                            <td><?= e($copy['shelf_location'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php else: ?>
                <p class="muted">Daftar eksemplar akan dibuat saat buku disimpan.</p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <p class="muted">Kode eksemplar unik akan dibuat otomatis setelah buku baru disimpan.</p>
    <?php endif; ?>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= $r ? 'Simpan perubahan' : 'Simpan buku' ?></button>
        <a class="button button-ghost" href="<?= url('admin/books.php') ?>">Batal</a>
    </div>
</form>
