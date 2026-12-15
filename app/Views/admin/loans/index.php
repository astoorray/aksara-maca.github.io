<?php $tabs = ['' => 'Semua', 'terlambat' => 'Terlambat', 'dipinjam' => 'Sedang dipinjam', 'kembali' => 'Kembali']; ?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach ($tabs as $k => $label): ?>
            <a href="<?= url('admin/loans.php' . ($k !== '' ? '?status=' . $k : '')) ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <a class="button button-primary" href="<?= url('admin/loans.php?action=create') ?>">+ Peminjaman baru</a>
</div>
<form method="get" class="search-inline search-block">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, anggota, barcode, atau ID transaksi…">
    <button class="button button-ghost" type="submit">Cari</button>
</form>
<?php if ($returnRequests): ?>
<section class="panel return-request-queue" aria-labelledby="return-request-heading">
    <div class="panel-head"><h2 id="return-request-heading">Pengajuan Pengembalian Menunggu Konfirmasi</h2></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Pemustaka</th><th>Buku / eksemplar</th><th>Transaksi</th><th>Pengajuan</th><th>Aksi petugas</th></tr></thead>
        <tbody><?php foreach ($returnRequests as $request): ?>
            <tr>
                <td><strong><?= e($request['requester_name']) ?></strong><br><small><?= e($request['member_code']) ?> · <?= e($request['requester_contact']) ?></small></td>
                <td><?= e($request['book_title']) ?><br><small><?= e($request['copy_barcode'] ?: 'barcode tidak tersedia') ?></small><?php if ($request['request_reason']): ?><br><small>Catatan: <?= e($request['request_reason']) ?></small><?php endif; ?></td>
                <td>#<?= (int) $request['loan_id'] ?><br><small><?= tanggal($request['loan_date']) ?> · jatuh tempo <?= tanggal($request['due_date']) ?></small></td>
                <td><?= e(date('d M Y H:i', strtotime($request['created_at']))) ?></td>
                <td class="return-request-actions">
                    <form method="post" action="<?= url('admin/loans.php?action=return-request') ?>" data-confirm="Konfirmasi bahwa buku “<?= e($request['book_title']) ?>” telah diterima? Stok akan diperbarui.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                        <input type="hidden" name="decision" value="confirmed">
                        <button class="button button-primary" type="submit">Konfirmasi diterima</button>
                    </form>
                    <form method="post" action="<?= url('admin/loans.php?action=return-request') ?>" data-confirm="Tolak pengajuan pengembalian buku ini? Status pinjaman dan stok tidak akan berubah.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                        <input type="hidden" name="decision" value="rejected">
                        <label class="sr-only" for="return-note-<?= (int) $request['id'] ?>">Alasan penolakan</label>
                        <input id="return-note-<?= (int) $request['id'] ?>" name="staff_note" maxlength="500" placeholder="Catatan penolakan (opsional)">
                        <button class="button button-ghost" type="submit">Tolak</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
<?php endif; ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Transaksi</th><th>Buku / eksemplar</th><th>Anggota</th><th>Pinjam</th><th>Jatuh tempo</th><th>Status</th><th class="col-actions">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $late = (int) $r['is_overdue'] === 1;
        $lateDays = $late ? (int) floor((time() - strtotime($r['due_date'])) / 86400) : 0;
        $returnedLateDays = (int) ($r['returned_late_days'] ?? 0);
        $loanFinePerDay = (float) ($r['fine_per_day'] ?? $finePerDay); ?>
        <tr class="<?= $late ? 'row-late' : '' ?>">
            <td><?= $r['transaction_id'] !== null ? '#' . (int) $r['transaction_id'] : '#' . (int) $r['id'] ?><br><small class="muted">Item #<?= (int) $r['id'] ?></small></td>
            <td><strong><?= e($r['book_title']) ?></strong><br><small class="muted">Barcode: <?= e($r['copy_barcode'] ?: 'data lama') ?></small></td>
            <td><?= e($r['member_name']) ?><br><small class="muted"><?= e($r['member_code']) ?></small></td>
            <td><?= tanggal($r['loan_date']) ?></td>
            <td><?= tanggal($r['due_date']) ?><?php if ($r['status'] === 'kembali'): ?><br><small class="muted">kembali <?= tanggal($r['return_date']) ?></small><?php endif; ?></td>
            <td>
                <?php if ($r['status'] === 'kembali'): ?>
                    <?php if ($returnedLateDays > 0): ?>
                        <span class="badge badge-off">Kembali terlambat <?= $returnedLateDays ?> hari</span><br><small class="text-warn">Denda <?= rupiah($r['fine']) ?></small>
                    <?php else: ?>
                        <span class="badge badge-ok">Kembali</span>
                    <?php endif; ?>
                <?php elseif ($late): ?>
                    <span class="badge badge-off">Terlambat <?= $lateDays ?> hari</span><br><small class="text-warn">Denda ± <?= rupiah($lateDays * $loanFinePerDay) ?></small>
                <?php else: ?><span class="badge badge-warn">Sedang dipinjam</span><?php endif; ?>
            </td>
            <td class="col-actions">
                <?php if ($r['status'] === 'dipinjam'): ?>
                    <form method="post" action="<?= url('admin/loans.php?action=return&id=' . (int) $r['id']) ?>" data-confirm="Tandai “<?= e($r['book_title']) ?>” sudah dikembalikan?" class="inline-form">
                        <?= csrf_field() ?><button type="submit" class="link-action">Kembalikan</button>
                    </form>
                <?php else: ?><span class="muted">—</span><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Tidak ada data peminjaman.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
