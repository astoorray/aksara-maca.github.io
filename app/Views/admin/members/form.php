<?php $r = $record; $action = $r ? 'update&id=' . (int) $r['id'] : 'store'; ?>
<form method="post" action="<?= url('admin/members.php?action=' . $action) ?>" class="form form-card">
    <?= csrf_field() ?>
    <div class="form-grid">
        <label class="field"><span>Kode anggota *</span>
            <input name="member_code" value="<?= old('member_code', $r['member_code'] ?? $nextCode) ?>" maxlength="20" required><?= field_error($errors, 'member_code') ?></label>
        <label class="field"><span>Nama lengkap *</span>
            <input name="name" value="<?= old('name', $r['name'] ?? '') ?>" maxlength="100" required><?= field_error($errors, 'name') ?></label>
        <label class="field"><span>Email</span>
            <input name="email" type="email" value="<?= old('email', $r['email'] ?? '') ?>" maxlength="120"><?= field_error($errors, 'email') ?></label>
        <label class="field"><span>Telepon</span>
            <input name="phone" value="<?= old('phone', $r['phone'] ?? '') ?>" maxlength="25"><?= field_error($errors, 'phone') ?></label>
        <label class="field"><span>Tanggal bergabung *</span>
            <input name="joined_at" type="date" value="<?= old('joined_at', $r['joined_at'] ?? date('Y-m-d')) ?>" required><?= field_error($errors, 'joined_at') ?></label>
        <label class="field"><span>Status *</span>
            <?php $st = old('status', $r['status'] ?? 'aktif'); ?>
            <select name="status" required>
                <option value="aktif" <?= $st === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $st === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select><?= field_error($errors, 'status') ?></label>
        <label class="field span-2"><span>Alamat</span>
            <input name="address" value="<?= old('address', $r['address'] ?? '') ?>" maxlength="255"><?= field_error($errors, 'address') ?></label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= $r ? 'Simpan perubahan' : 'Simpan anggota' ?></button>
        <a class="button button-ghost" href="<?= url('admin/members.php') ?>">Batal</a>
    </div>
</form>
