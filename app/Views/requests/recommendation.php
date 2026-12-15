<section class="section-wrap loan-requests-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Partisipasi pemustaka</p>
            <h1>Rekomendasi Buku</h1>
        </div>
        <p>Usulkan buku yang ingin Anda temukan di Aksara Maca. Usulan akan ditinjau admin dan tidak otomatis menjadi bagian katalog.</p>
    </div>

    <section class="loan-request-panel" aria-labelledby="recommendation-form-title">
        <h2 id="recommendation-form-title">Usulkan buku</h2>
        <p class="muted">Isi informasi yang Anda ketahui. Kontak dapat digunakan jika admin perlu mengonfirmasi detail rekomendasi.</p>
        <form method="post" action="<?= url('rekomendasi-buku.php') ?>" class="form form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">
            <div class="form-grid">
                <label class="field"><span>Judul buku *</span>
                    <input name="book_title" value="<?= old('book_title') ?>" maxlength="200" required><?= field_error($errors, 'book_title') ?></label>
                <label class="field"><span>Nama penulis *</span>
                    <input name="author" value="<?= old('author') ?>" maxlength="150" required><?= field_error($errors, 'author') ?></label>
                <label class="field"><span>Penerbit (opsional)</span>
                    <input name="publisher" value="<?= old('publisher') ?>" maxlength="150"><?= field_error($errors, 'publisher') ?></label>
                <label class="field"><span>Tahun terbit (opsional)</span>
                    <input name="publication_year" type="number" value="<?= old('publication_year') ?>" min="1000" max="<?= (int) date('Y') + 1 ?>"><?= field_error($errors, 'publication_year') ?></label>
                <label class="field"><span>Nama pengusul *</span>
                    <input name="requester_name" value="<?= old('requester_name', $suggestedName) ?>" maxlength="100" autocomplete="name" required><?= field_error($errors, 'requester_name') ?></label>
                <label class="field"><span>Email atau telepon (opsional)</span>
                    <input name="requester_contact" value="<?= old('requester_contact', $suggestedContact) ?>" maxlength="120" autocomplete="email"><?= field_error($errors, 'requester_contact') ?></label>
                <label class="field span-2"><span>Alasan atau deskripsi rekomendasi *</span>
                    <textarea name="reason" rows="5" maxlength="2000" required><?= old('reason') ?></textarea><?= field_error($errors, 'reason') ?></label>
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Kirim Rekomendasi</button>
                <a class="button button-ghost" href="<?= url('koleksi.php') ?>">Kembali ke koleksi</a>
            </div>
        </form>
    </section>
</section>
