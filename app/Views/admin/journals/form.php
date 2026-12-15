<?php $r = $record; $action = $r ? 'update&id=' . (int) $r['id'] : 'store'; ?>
<form method="post" action="<?= url('admin/journals.php?action=' . $action) ?>" class="form form-card" enctype="multipart/form-data" data-loading-text="Menyimpan artikel dan berkas…">
    <?= csrf_field() ?>
    <div class="form-grid">
        <label class="field span-2"><span>Judul artikel *</span>
            <input name="title" value="<?= old('title', $r['title'] ?? '') ?>" maxlength="255" required><?= field_error($errors, 'title') ?></label>
        <label class="field"><span>Nama penulis *</span>
            <input name="author" value="<?= old('author', $r['author'] ?? '') ?>" maxlength="255" required><?= field_error($errors, 'author') ?><small class="muted">Pisahkan beberapa nama penulis dengan koma.</small></label>
        <label class="field"><span>Nama jurnal atau terbitan *</span>
            <input name="journal_name" value="<?= old('journal_name', $r['journal_name'] ?? '') ?>" maxlength="200" required><?= field_error($errors, 'journal_name') ?></label>
        <label class="field"><span>Volume</span>
            <input name="volume" value="<?= old('volume', $r['volume'] ?? '') ?>" maxlength="30"><?= field_error($errors, 'volume') ?></label>
        <label class="field"><span>Nomor atau edisi</span>
            <input name="issue" value="<?= old('issue', $r['issue'] ?? '') ?>" maxlength="30"><?= field_error($errors, 'issue') ?></label>
        <label class="field"><span>Tahun terbit *</span>
            <input name="publication_year" type="number" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= old('publication_year', (string) ($r['publication_year'] ?? date('Y'))) ?>" required><?= field_error($errors, 'publication_year') ?></label>
        <label class="field"><span>ISSN atau e-ISSN</span>
            <input name="issn" value="<?= old('issn', $r['issn'] ?? '') ?>" maxlength="20" placeholder="mis. 1234-5678"><?= field_error($errors, 'issn') ?></label>
        <label class="field"><span>Halaman artikel</span>
            <input name="pages" value="<?= old('pages', $r['pages'] ?? '') ?>" maxlength="40" placeholder="mis. 20–34"><?= field_error($errors, 'pages') ?></label>
        <label class="field"><span>DOI</span>
            <input name="doi" value="<?= old('doi', $r['doi'] ?? '') ?>" maxlength="255" placeholder="10.xxxx/..."><?= field_error($errors, 'doi') ?></label>
        <label class="field"><span>Bahasa</span>
            <input name="language" value="<?= old('language', $r['language'] ?? '') ?>" maxlength="60"><?= field_error($errors, 'language') ?></label>
        <label class="field"><span>Penerbit</span>
            <input name="publisher" value="<?= old('publisher', $r['publisher'] ?? '') ?>" maxlength="200"><?= field_error($errors, 'publisher') ?></label>
        <label class="field span-2"><span>URL artikel</span>
            <input name="article_url" type="url" value="<?= old('article_url', $r['article_url'] ?? '') ?>" maxlength="2048" placeholder="https://…"><?= field_error($errors, 'article_url') ?></label>
        <label class="field span-2"><span>Abstrak</span>
            <textarea name="abstract" rows="6" maxlength="20000"><?= old('abstract', $r['abstract'] ?? '') ?></textarea><?= field_error($errors, 'abstract') ?></label>
        <label class="field"><span>Kata kunci</span>
            <input name="keywords" value="<?= old('keywords', $r['keywords'] ?? '') ?>" maxlength="500" placeholder="Pisahkan dengan koma"><?= field_error($errors, 'keywords') ?></label>
        <label class="field"><span>Status publikasi *</span>
            <?php $status = old('status', $r['status'] ?? 'draft'); ?>
            <select name="status" required>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draf — hanya petugas</option>
                <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Terbit — tampil di E-Jurnal</option>
            </select><?= field_error($errors, 'status') ?></label>
        <label class="field span-2"><span>Berkas PDF (opsional, maksimal 10 MB)</span>
            <input name="pdf_file" type="file" accept="application/pdf,.pdf"><?= field_error($errors, 'pdf_file') ?>
            <?php if (!empty($r['pdf_file'] ?? '')): ?>
                <small class="muted">PDF tersimpan: <?= e(basename((string) $r['pdf_file'])) ?></small>
                <label class="check"><input type="checkbox" name="remove_pdf" value="1"> Hapus PDF saat menyimpan</label>
            <?php endif; ?>
        </label>
    </div>
    <p class="muted">DOI, ISSN, dan PDF bersifat opsional. Artikel berstatus draf tidak ditampilkan kepada pemustaka.</p>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= $r ? 'Simpan perubahan' : 'Simpan artikel' ?></button>
        <a class="button button-ghost" href="<?= url('admin/journals.php') ?>">Batal</a>
    </div>
</form>
