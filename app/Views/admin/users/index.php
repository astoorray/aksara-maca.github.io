<?php $staffCount = (int) ($stats['staff'] ?? 0); $userCount = (int) ($stats['total'] ?? 0); ?>
<div class="user-summary" aria-label="Ringkasan pengguna">
    <p><strong><?= $userCount ?></strong> akun terdaftar</p>
    <p><strong><?= $staffCount ?></strong> petugas aktif</p>
</div>

<section class="panel user-create-panel" aria-labelledby="user-create-heading">
    <div class="panel-head">
        <h2 id="user-create-heading">Tambah akun</h2>
        <span class="muted">Akun petugas hanya dibuat oleh admin.</span>
    </div>
    <form method="post" action="<?= url('admin/users.php?action=store') ?>" class="form">
        <?= csrf_field() ?>
        <div class="form-grid user-create-grid">
            <label class="field"><span>Nama lengkap *</span>
                <input name="name" value="<?= old('name') ?>" maxlength="100" required><?= field_error($errors, 'name') ?></label>
            <label class="field"><span>Email *</span>
                <input name="email" type="email" value="<?= old('email') ?>" maxlength="120" required><?= field_error($errors, 'email') ?></label>
            <label class="field"><span>Role *</span>
                <?php $newRole = old('role', 'petugas'); ?>
                <select name="role" required>
                    <option value="petugas" <?= $newRole === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                    <option value="user" <?= $newRole === 'user' ? 'selected' : '' ?>>Pengguna</option>
                </select><?= field_error($errors, 'role') ?></label>
            <label class="field"><span>Kata sandi awal *</span>
                <input name="password" type="password" minlength="8" required autocomplete="new-password">
                <small class="muted">Minimal 8 karakter, huruf besar, huruf kecil, dan angka.</small>
                <?= field_error($errors, 'password') ?></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Tambah akun</button></div>
    </form>
</section>

<div class="toolbar user-toolbar">
    <form method="get" action="<?= url('admin/users.php') ?>" class="search-inline">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email..." aria-label="Cari pengguna berdasarkan nama atau email">
        <button class="button button-ghost" type="submit">Cari</button>
    </form>
</div>

<div class="table-wrap">
<table class="table user-table">
    <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status akun</th><th>Tanggal daftar</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $account): ?>
        <?php $isAdminAccount = $account['role'] === 'admin'; $isCurrentAccount = (int) $account['id'] === (int) $currentUserId; ?>
        <tr>
            <td><strong><?= e($account['name']) ?></strong></td>
            <td><?= e($account['email'] ?: '—') ?></td>
            <td>
                <?php if ($isAdminAccount): ?>
                    <span class="badge badge-ok">Admin</span>
                <?php else: ?>
                    <form method="post" action="<?= url('admin/users.php?action=update') ?>" class="user-role-form" data-confirm="Simpan perubahan role/status akun ini?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                        <input type="hidden" name="status" value="<?= e($account['status']) ?>">
                        <label class="sr-only" for="role-<?= (int) $account['id'] ?>">Role <?= e($account['name']) ?></label>
                        <select id="role-<?= (int) $account['id'] ?>" name="role">
                            <option value="user" <?= $account['role'] === 'user' ? 'selected' : '' ?>>Pengguna</option>
                            <option value="petugas" <?= $account['role'] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                        </select>
                        <button class="button button-ghost" type="submit">Simpan</button>
                    </form>
                <?php endif; ?>
            </td>
            <td><span class="badge <?= $account['status'] === 'aktif' ? 'badge-ok' : 'badge-off' ?>"><?= $account['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><?= !empty($account['created_at']) ? e(date('d M Y', strtotime($account['created_at']))) : '—' ?></td>
            <td class="user-status-cell">
                <?php if ($isAdminAccount || $isCurrentAccount): ?>
                    <span class="muted">Dilindungi</span>
                <?php else: ?>
                    <form method="post" action="<?= url('admin/users.php?action=update') ?>" data-confirm="<?= $account['status'] === 'aktif' ? 'Nonaktifkan akun ini? Pengguna tidak dapat login sampai akun diaktifkan kembali.' : 'Aktifkan kembali akun ini?' ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                        <input type="hidden" name="role" value="<?= e($account['role']) ?>">
                        <input type="hidden" name="status" value="<?= $account['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                        <button class="button <?= $account['status'] === 'aktif' ? 'button-ghost' : 'button-primary' ?>" type="submit"><?= $account['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">Tidak ada akun yang cocok.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
