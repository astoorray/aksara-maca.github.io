<section class="section-wrap loan-requests-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Layanan pemustaka</p>
            <h1>Perpanjangan dan Pengembalian Buku</h1>
        </div>
        <p>Ajukan layanan menggunakan data transaksi dan anggota yang terdaftar. Petugas akan memeriksa setiap pengajuan.</p>
    </div>

    <nav class="loan-request-tabs" aria-label="Jenis pengajuan">
        <a href="#perpanjangan">Perpanjangan Buku</a>
        <a href="#pengembalian">Formulir Pengembalian</a>
    </nav>

    <section class="loan-request-panel" id="perpanjangan" aria-labelledby="extension-form-title">
        <h2 id="extension-form-title">Ajukan Perpanjangan</h2>
        <p class="muted">Pengajuan harus cocok dengan pinjaman aktif yang tercatat. Jatuh tempo hanya berubah setelah disetujui petugas.</p>
        <form method="post" action="<?= url('permohonan-layanan.php?form=extension') ?>" class="form form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="request_type" value="extension">
            <div class="form-grid">
                <label class="field"><span>Nama lengkap *</span><input name="extension_name" value="<?= old('extension_name') ?>" maxlength="100" required><?= field_error($errors, 'extension_name') ?></label>
                <label class="field"><span>Nomor anggota *</span><input name="extension_member_code" value="<?= old('extension_member_code') ?>" maxlength="20" required><?= field_error($errors, 'extension_member_code') ?></label>
                <label class="field"><span>Nomor telepon atau email *</span><input name="extension_contact" value="<?= old('extension_contact') ?>" maxlength="120" required><?= field_error($errors, 'extension_contact') ?></label>
                <label class="field"><span>Judul buku *</span><input name="extension_book_title" value="<?= old('extension_book_title') ?>" maxlength="200" required><?= field_error($errors, 'extension_book_title') ?></label>
                <label class="field"><span>Kode eksemplar (jika tersedia)</span><input name="extension_copy_barcode" value="<?= old('extension_copy_barcode') ?>" maxlength="40"><?= field_error($errors, 'extension_copy_barcode') ?></label>
                <label class="field"><span>Tanggal peminjaman *</span><input type="date" name="extension_loan_date" value="<?= old('extension_loan_date') ?>" required><?= field_error($errors, 'extension_loan_date') ?></label>
                <label class="field"><span>Jatuh tempo saat ini *</span><input type="date" name="extension_due_date" value="<?= old('extension_due_date') ?>" required><?= field_error($errors, 'extension_due_date') ?></label>
                <label class="field"><span>Jumlah hari perpanjangan *</span>
                    <select name="requested_days" required>
                        <?php for ($days = 1; $days <= $maxExtensionDays; $days++): ?>
                            <option value="<?= $days ?>" <?= old('requested_days', '7') === (string) $days ? 'selected' : '' ?>><?= $days ?> hari</option>
                        <?php endfor; ?>
                    </select><?= field_error($errors, 'requested_days') ?></label>
                <label class="field span-2"><span>Alasan perpanjangan (opsional)</span><textarea name="extension_reason" rows="3" maxlength="500"><?= old('extension_reason') ?></textarea><?= field_error($errors, 'extension_reason') ?></label>
            </div>
            <button class="button button-primary" type="submit">Kirim Pengajuan Perpanjangan</button>
        </form>
    </section>

    <section class="loan-request-panel" id="pengembalian" aria-labelledby="return-form-title">
        <h2 id="return-form-title">Formulir Pengembalian Buku</h2>
        <p class="muted">Formulir ini hanya memberi tahu petugas bahwa buku telah diserahkan. Status pinjaman dan ketersediaan eksemplar tidak berubah sebelum dikonfirmasi petugas.</p>
        <form method="post" action="<?= url('permohonan-layanan.php?form=return') ?>" class="form form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="request_type" value="return">
            <div class="form-grid">
                <label class="field"><span>Nama lengkap *</span><input name="return_name" value="<?= old('return_name') ?>" maxlength="100" required><?= field_error($errors, 'return_name') ?></label>
                <label class="field"><span>Nomor anggota *</span><input name="return_member_code" value="<?= old('return_member_code') ?>" maxlength="20" required><?= field_error($errors, 'return_member_code') ?></label>
                <label class="field"><span>Nomor telepon atau email *</span><input name="return_contact" value="<?= old('return_contact') ?>" maxlength="120" required><?= field_error($errors, 'return_contact') ?></label>
                <label class="field"><span>Judul buku *</span><input name="return_book_title" value="<?= old('return_book_title') ?>" maxlength="200" required><?= field_error($errors, 'return_book_title') ?></label>
                <label class="field"><span>Kode eksemplar (jika tersedia)</span><input name="return_copy_barcode" value="<?= old('return_copy_barcode') ?>" maxlength="40"><?= field_error($errors, 'return_copy_barcode') ?></label>
                <label class="field"><span>Tanggal peminjaman *</span><input type="date" name="return_loan_date" value="<?= old('return_loan_date') ?>" required><?= field_error($errors, 'return_loan_date') ?></label>
                <label class="field"><span>Jatuh tempo saat ini *</span><input type="date" name="return_due_date" value="<?= old('return_due_date') ?>" required><?= field_error($errors, 'return_due_date') ?></label>
                <label class="field span-2"><span>Catatan (opsional)</span><textarea name="return_reason" rows="3" maxlength="500"><?= old('return_reason') ?></textarea><?= field_error($errors, 'return_reason') ?></label>
            </div>
            <button class="button button-primary" type="submit">Kirim Pemberitahuan Pengembalian</button>
        </form>
    </section>
</section>
