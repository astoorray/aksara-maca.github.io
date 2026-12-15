<section class="panel loan-settings-panel" aria-labelledby="loan-settings-title">
    <div class="panel-head">
        <h2 id="loan-settings-title">Durasi peminjaman default</h2>
    </div>
    <p class="muted">Durasi ini digunakan saat petugas mencatat transaksi peminjaman baru. Perubahan tidak mengubah jatuh tempo transaksi yang sudah ada.</p>
    <form method="post" action="<?= url('admin/loan-settings.php') ?>" class="form loan-settings-form">
        <?= csrf_field() ?>
        <label class="field" for="loan-days"><span>Durasi peminjaman default (hari)</span>
            <input id="loan-days" name="days" type="number" min="1" max="365" value="<?= e(old('days', (string) $days)) ?>" required>
            <?= field_error($errors, 'days') ?>
        </label>
        <label class="field" for="max-extension-days"><span>Maksimal hari perpanjangan</span>
            <input id="max-extension-days" name="max_extension_days" type="number" min="1" max="30" value="<?= e(old('max_extension_days', (string) $maxExtensionDays)) ?>" required>
            <?= field_error($errors, 'max_extension_days') ?>
        </label>
        <label class="field" for="max-extension-count"><span>Maksimal perpanjangan per pinjaman</span>
            <input id="max-extension-count" name="max_extensions_per_loan" type="number" min="1" max="5" value="<?= e(old('max_extensions_per_loan', (string) $maxExtensionsPerLoan)) ?>" required>
            <?= field_error($errors, 'max_extensions_per_loan') ?>
        </label>
        <button class="button button-primary" type="submit">Simpan</button>
    </form>
    <p class="loan-settings-current">Durasi aktif: <strong><?= (int) $days ?> hari</strong>. Maksimal perpanjangan <strong><?= (int) $maxExtensionDays ?> hari</strong>, <?= (int) $maxExtensionsPerLoan ?> kali per transaksi.</p>
</section>
