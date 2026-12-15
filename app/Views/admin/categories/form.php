<?php $r = $record; $action = $r ? 'update&id=' . (int) $r['id'] : 'store'; ?>
<form method="post" action="<?= url('admin/categories.php?action=' . $action) ?>" class="form form-card">
    <?= csrf_field() ?>
    <div class="form-grid">
        <label class="field span-2"><span>Nama kategori *</span>
            <input name="name" value="<?= old('name', $r['name'] ?? '') ?>" maxlength="100" required><?= field_error($errors, 'name') ?></label>
        <label class="field"><span>Label (huruf besar) *</span>
            <input name="label" value="<?= old('label', $r['label'] ?? '') ?>" maxlength="30" placeholder="mis. FICTION" required><?= field_error($errors, 'label') ?></label>
        <label class="field"><span>Simbol *</span>
            <input name="symbol" value="<?= old('symbol', $r['symbol'] ?? '✳') ?>" maxlength="8" required><?= field_error($errors, 'symbol') ?></label>
        <label class="field span-2"><span>Deskripsi</span>
            <textarea name="description" rows="3" maxlength="255"><?= old('description', $r['description'] ?? '') ?></textarea><?= field_error($errors, 'description') ?></label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= $r ? 'Simpan perubahan' : 'Simpan kategori' ?></button>
        <a class="button button-ghost" href="<?= url('admin/categories.php') ?>">Batal</a>
    </div>
</form>
