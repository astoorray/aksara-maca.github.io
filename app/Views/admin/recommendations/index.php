<?php
$labels = [
    'pending' => 'Menunggu',
    'considering' => 'Dipertimbangkan',
    'accepted' => 'Diterima',
    'rejected' => 'Ditolak',
];
$tabs = ['' => 'Semua'] + array_intersect_key($labels, array_flip($statuses));
?>
<div class="toolbar">
    <div class="tabs" aria-label="Filter status rekomendasi">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= url('admin/rekomendasi-buku.php' . ($key !== '' ? '?status=' . urlencode($key) : '')) ?>" class="<?= $status === $key ? 'active' : '' ?>" <?= $status === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<p class="muted">Rekomendasi yang diterima tetap bukan koleksi katalog. Admin perlu menambahkannya melalui pengelolaan buku.</p>
<div class="table-wrap">
    <table class="table feedback-table">
        <thead><tr><th>Buku yang diusulkan</th><th>Pengusul</th><th>Alasan / deskripsi</th><th>Status dan catatan admin</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <?php $noteKey = 'admin_note_' . (int) $row['id']; ?>
            <tr>
                <td>
                    <strong><?= e($row['book_title']) ?></strong><br>
                    <small>Penulis: <?= e($row['author']) ?></small><br>
                    <small>Penerbit: <?= e($row['publisher'] ?: '—') ?> · Tahun: <?= $row['publication_year'] ? (int) $row['publication_year'] : '—' ?></small><br>
                    <small>Dikirim <?= e(date('d M Y H:i', strtotime($row['created_at']))) ?></small>
                </td>
                <td>
                    <?= e($row['requester_name']) ?><br>
                    <small><?= e($row['requester_contact'] ?: 'Kontak tidak diberikan') ?></small>
                    <?php if ($row['user_id'] !== null): ?><br><small>Akun: <?= e($row['linked_user_name'] ?: 'anggota') ?></small><?php endif; ?>
                </td>
                <td class="feedback-message"><?= nl2br(e($row['reason'])) ?></td>
                <td class="feedback-management">
                    <span class="badge <?= $row['status'] === 'accepted' ? 'badge-ok' : ($row['status'] === 'rejected' ? 'badge-off' : 'badge-warn') ?>"><?= e($labels[$row['status']] ?? $row['status']) ?></span>
                    <form method="post" action="<?= url('admin/rekomendasi-buku.php?action=update') ?>" class="form feedback-management-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="filter_status" value="<?= e($status) ?>">
                        <label class="field"><span>Ubah status</span>
                            <select name="status" required>
                                <?php foreach ($labels as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $row['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field"><span>Catatan internal admin (opsional)</span>
                            <textarea name="<?= e($noteKey) ?>" rows="3" maxlength="2000"><?= old($noteKey, $row['admin_note'] ?? '') ?></textarea>
                            <?= field_error($errors, $noteKey) ?>
                        </label>
                        <?php if (!empty($row['processor_name']) && !empty($row['reviewed_at'])): ?><small class="muted">Diperbarui oleh <?= e($row['processor_name']) ?> · <?= e(date('d M Y H:i', strtotime($row['reviewed_at']))) ?></small><?php endif; ?>
                        <button class="button button-primary" type="submit">Simpan Status</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada rekomendasi buku<?= $status !== '' ? ' dengan status ini' : '' ?>.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
