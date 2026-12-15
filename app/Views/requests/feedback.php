<section class="section-wrap loan-requests-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Suara pemustaka</p>
            <h1>Kritik dan Saran</h1>
        </div>
        <p>Sampaikan pendapat tentang layanan, koleksi, atau website Aksara Maca. Nama dan kontak tidak wajib diisi.</p>
    </div>

    <section class="loan-request-panel" aria-labelledby="feedback-form-title">
        <h2 id="feedback-form-title">Kirim masukan</h2>
        <p class="muted">Pesan dan informasi pengirim hanya dapat dibaca admin yang berwenang.</p>
        <form method="post" action="<?= url('kritik-saran.php') ?>" class="form form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">
            <div class="form-grid">
                <label class="field"><span>Nama pengirim (opsional)</span>
                    <input name="sender_name" value="<?= old('sender_name', $suggestedName) ?>" maxlength="100" autocomplete="name"><?= field_error($errors, 'sender_name') ?></label>
                <label class="field"><span>Email atau telepon (opsional)</span>
                    <input name="sender_contact" value="<?= old('sender_contact', $suggestedContact) ?>" maxlength="120" autocomplete="email"><?= field_error($errors, 'sender_contact') ?></label>
                <label class="field span-2"><span>Kategori masukan *</span>
                    <select name="category" required>
                        <option value="">— pilih kategori —</option>
                        <option value="library_service" <?= old('category') === 'library_service' ? 'selected' : '' ?>>Layanan perpustakaan</option>
                        <option value="book_collection" <?= old('category') === 'book_collection' ? 'selected' : '' ?>>Koleksi buku</option>
                        <option value="website_design" <?= old('category') === 'website_design' ? 'selected' : '' ?>>Tampilan website</option>
                        <option value="website_feature" <?= old('category') === 'website_feature' ? 'selected' : '' ?>>Fitur website</option>
                        <option value="other" <?= old('category') === 'other' ? 'selected' : '' ?>>Lainnya</option>
                    </select><?= field_error($errors, 'category') ?></label>
                <label class="field span-2"><span>Isi kritik, saran, atau masukan *</span>
                    <textarea name="message" rows="6" maxlength="5000" required><?= old('message') ?></textarea><?= field_error($errors, 'message') ?></label>
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Kirim Masukan</button>
                <a class="button button-ghost" href="<?= url('index.php') ?>">Kembali ke beranda</a>
            </div>
        </form>
    </section>
</section>
