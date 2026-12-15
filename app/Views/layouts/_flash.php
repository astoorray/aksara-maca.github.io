<?php foreach (\App\Core\Session::pullFlash() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>" aria-live="<?= $f['type'] === 'error' ? 'assertive' : 'polite' ?>">
        <span class="flash-symbol" aria-hidden="true"><?= $f['type'] === 'success' ? '✓' : ($f['type'] === 'error' ? '!' : 'i') ?></span>
        <span class="flash-message"><?= e($f['message']) ?></span>
        <button type="button" class="flash-close" aria-label="Tutup notifikasi">×</button>
    </div>
<?php endforeach; ?>
