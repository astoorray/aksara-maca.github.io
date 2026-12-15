<?php $tabs = ['' => 'Semua', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']; $statusLabels = ['pending' => 'Menunggu Persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']; ?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= url('admin/extensions.php' . ($key !== '' ? '?status=' . $key : '')) ?>" class="<?= $status === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<div class="table-wrap">
<table class="table extension-table">
    <thead><tr><th>Peminjam</th><th>Buku</th><th>Jatuh tempo saat ini</th><th>Diminta</th><th>Tanggal pengajuan</th><th>Status</th><th>Keputusan</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $request): ?>
        <tr>
            <td><?= e($request['member_name']) ?><br><small class="muted"><?= e($request['member_code']) ?></small><?php if (!empty($request['requester_contact'])): ?><br><small>Kontak pengaju: <?= e($request['requester_contact']) ?></small><?php endif; ?></td>
            <td><?= e($request['book_title']) ?><?php if (!empty($request['request_reason'])): ?><br><small class="muted">Alasan: <?= e($request['request_reason']) ?></small><?php endif; ?></td>
            <td><?= e(date('d M Y', strtotime($request['due_date']))) ?></td>
            <td><?= (int) $request['requested_days'] ?> hari</td>
            <td><?= e(date('d M Y H:i', strtotime($request['created_at']))) ?></td>
            <td><span class="badge <?= $request['status'] === 'approved' ? 'badge-ok' : ($request['status'] === 'rejected' ? 'badge-off' : 'badge-warn') ?>"><?= e($statusLabels[$request['status']] ?? $request['status']) ?></span></td>
            <td class="extension-actions">
                <?php if ($request['status'] === 'pending' && $canProcess): ?>
                    <form method="post" action="<?= url('admin/extensions.php') ?>" data-confirm="Setujui perpanjangan untuk buku ini? Jatuh tempo akan diperbarui satu kali.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                        <input type="hidden" name="decision" value="approved">
                        <label class="extension-approval-days"><span class="sr-only">Hari yang disetujui</span>
                            <select name="approved_days" aria-label="Jumlah hari yang disetujui">
                                <?php for ($days = 1; $days <= min((int) $request['requested_days'], (int) $request['max_extension_days'], $maxApprovalDays); $days++): ?>
                                    <option value="<?= $days ?>" <?= $days === (int) $request['requested_days'] ? 'selected' : '' ?>><?= $days ?> hari</option>
                                <?php endfor; ?>
                            </select>
                        </label>
                        <button class="button button-primary" type="submit">Setujui</button>
                    </form>
                    <form method="post" action="<?= url('admin/extensions.php') ?>" data-confirm="Tolak permohonan perpanjangan ini?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                        <input type="hidden" name="decision" value="rejected">
                        <label class="sr-only" for="reason-<?= (int) $request['id'] ?>">Alasan penolakan</label>
                        <input id="reason-<?= (int) $request['id'] ?>" type="text" name="rejection_reason" maxlength="500" placeholder="Alasan penolakan (opsional)">
                        <button class="button button-ghost" type="submit">Tolak</button>
                    </form>
                <?php elseif ($request['status'] !== 'pending'): ?>
                    <span><?= e($request['processor_name'] ?: '—') ?></span>
                    <?php if ($request['approved_days']): ?><small>Disetujui <?= (int) $request['approved_days'] ?> hari</small><?php endif; ?>
                    <?php if ($request['rejection_reason']): ?><small><?= e($request['rejection_reason']) ?></small><?php endif; ?>
                <?php elseif (!$canProcess): ?>
                    <span class="muted">Hanya dapat diproses petugas</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Belum ada permohonan perpanjangan.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
