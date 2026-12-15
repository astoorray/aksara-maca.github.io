<?php
$labels = [
    'unread' => 'Belum Dibaca',
    'reviewing' => 'Sedang Ditinjau',
    'completed' => 'Selesai',
];
$categoryLabels = [
    'library_service' => 'Layanan perpustakaan',
    'book_collection' => 'Koleksi buku',
    'website_design' => 'Tampilan website',
    'website_feature' => 'Fitur website',
    'other' => 'Lainnya',
];
$tabs = ['' => 'Semua'] + array_intersect_key($labels, array_flip($statuses));
?>
<div class="toolbar">
    <div class="tabs" aria-label="Filter status masukan">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= url('admin/kritik-saran.php' . ($key !== '' ? '?status=' . urlencode($key) : '')) ?>" class="<?= $status === $key ? 'active' : '' ?>" <?= $status === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<p class="muted">Informasi pengirim dan isi pesan pada halaman ini hanya dapat diakses admin.</p>
<div class="table-wrap">
    <table class="table feedback-table">
        <thead><tr><th>Pengirim</th><th>Kategori dan pesan</th><th>Status dan tanggapan admin</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <?php $responseKey = 'admin_response_' . (int) $row['id']; ?>
            <tr>
                <td>
                    <strong><?= e($row['sender_name'] ?: 'Tanpa nama') ?></strong><br>
                    <small><?= e($row['sender_contact'] ?: 'Kontak tidak diberikan') ?></small>
                    <?php if ($row['user_id'] !== null): ?><br><small>Akun: <?= e($row['linked_user_name'] ?: 'anggota') ?></small><?php endif; ?>
                    <br><small>Dikirim <?= e(date('d M Y H:i', strtotime($row['created_at']))) ?></small>
                </td>
                <td>
                    <span class="badge badge-warn"><?= e($categoryLabels[$row['category']] ?? $row['category']) ?></span>
                    <p class="feedback-message"><?= nl2br(e($row['message'])) ?></p>
                </td>
                <td class="feedback-management">
                    <span class="badge <?= $row['status'] === 'completed' ? 'badge-ok' : ($row['status'] === 'reviewing' ? 'badge-warn' : 'badge-off') ?>"><?= e($labels[$row['status']] ?? $row['status']) ?></span>
                    <form method="post" action="<?= url('admin/kritik-saran.php?action=update') ?>" class="form feedback-management-form">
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
                        <label class="field"><span>Catatan internal admin (opsional; tidak dikirim otomatis)</span>
                            <textarea name="<?= e($responseKey) ?>" rows="3" maxlength="2000"><?= old($responseKey, $row['admin_response'] ?? '') ?></textarea>
                            <?= field_error($errors, $responseKey) ?>
                        </label>
                        <?php if (!empty($row['processor_name']) && !empty($row['reviewed_at'])): ?><small class="muted">Diperbarui oleh <?= e($row['processor_name']) ?> · <?= e(date('d M Y H:i', strtotime($row['reviewed_at']))) ?></small><?php endif; ?>
                        <button class="button button-primary" type="submit">Simpan Status</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="3" class="muted">Belum ada kritik dan saran<?= $status !== '' ? ' dengan status ini' : '' ?>.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
