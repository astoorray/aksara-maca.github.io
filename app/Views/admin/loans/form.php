<form method="post" action="<?= url('admin/loans.php?action=store') ?>" class="form form-card circulation-form" data-loan-form data-member-lookup="<?= e(url('admin/loans.php?action=lookup-member')) ?>" data-copy-lookup="<?= e(url('admin/loans.php?action=lookup-copy')) ?>" data-loading-text="Memeriksa dan menyimpan transaksi peminjaman…" novalidate>
    <?= csrf_field() ?>
    <div class="circulation-section">
        <h2>1. Identifikasi anggota</h2>
        <div class="search-inline circulation-lookup">
            <label class="sr-only" for="member-identity">Nomor, ID, atau nama anggota</label>
            <input id="member-identity" name="member_identity" value="<?= old('member_identity', $memberIdentity ?? '') ?>" maxlength="100" autocomplete="off" placeholder="Pindai nomor atau ketik ID / nama anggota…" required>
            <button class="button button-ghost" type="button" data-find-member>Cari anggota</button>
        </div>
        <p class="muted">Cari menggunakan ID, nomor anggota, atau nama lengkap. Jika nama cocok lebih dari satu, pilih nomor anggota yang benar.</p>
        <div class="circulation-result" data-member-result role="status" aria-live="polite">Masukkan ID atau nomor anggota untuk memeriksa status dan kelayakan peminjaman.</div>
        <div class="member-candidates" data-member-candidates></div>
    </div>
    <div class="circulation-section">
        <h2>2. Tambahkan eksemplar</h2>
        <div class="search-inline circulation-lookup">
            <label class="sr-only" for="copy-barcode">Barcode atau kode eksemplar</label>
            <input id="copy-barcode" autocomplete="off" placeholder="Pindai atau ketik barcode eksemplar…">
            <button class="button button-ghost" type="button" data-add-copy>Periksa &amp; tambahkan</button>
        </div>
        <p class="muted">Setiap eksemplar mempunyai barcode sendiri. ISBN dan nomor bibliografi tidak berlaku sebagai kode eksemplar.</p>
        <ul class="circulation-copy-list" data-copy-list aria-label="Daftar eksemplar dalam transaksi"></ul>
        <label class="field"><span>Daftar kode eksemplar * (satu kode per baris)</span>
            <textarea name="copy_barcodes" data-copy-barcodes rows="4" required placeholder="Tambahkan kode dengan kolom pemindai di atas atau masukkan satu kode per baris."><?= old('copy_barcodes', $copyBarcode ?? '') ?></textarea></label>
        <div class="circulation-summary" data-loan-summary aria-live="polite">Pilih anggota dan eksemplar untuk melihat ringkasan transaksi.</div>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit">Selesaikan dan simpan transaksi</button>
        <a class="button button-ghost" href="<?= url('admin/loans.php') ?>">Batal</a>
    </div>
</form>
