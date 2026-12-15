<section class="section-wrap borrower-loans">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Akun pemustaka</p>
            <h1>Peminjaman Saya</h1>
        </div>
        <p>Lihat status pinjaman dan ajukan perpanjangan sebelum tanggal jatuh tempo.</p>
    </div>

    <section class="borrower-report" aria-labelledby="borrower-report-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><span></span> Aktivitas akun</p>
                <h2 id="borrower-report-title">Laporan Peminjaman Saya</h2>
            </div>
            <p>Ringkasan transaksi dan status seluruh buku yang tercatat pada akun Anda.</p>
        </div>
        <dl class="borrower-report__grid">
            <div><dt>Total transaksi</dt><dd><?= (int) $report['total_transactions'] ?></dd></div>
            <div><dt>Total buku dipinjam</dt><dd><?= (int) $report['total_books'] ?></dd></div>
            <div><dt>Sedang dipinjam</dt><dd><?= (int) $report['active_books'] ?></dd></div>
            <div><dt>Sudah dikembalikan</dt><dd><?= (int) $report['returned_books'] ?></dd></div>
            <div><dt>Terlambat</dt><dd><?= (int) $report['overdue_books'] ?></dd></div>
            <div><dt>Total denda tercatat</dt><dd>Rp <?= e(number_format((float) $report['recorded_fines'], 0, ',', '.')) ?></dd></div>
            <div><dt>Estimasi denda berjalan</dt><dd>Rp <?= e(number_format((float) $report['estimated_fines'], 0, ',', '.')) ?></dd></div>
        </dl>
    </section>

    <?php if ($loans): ?>
        <div class="borrower-loan-list">
            <?php foreach ($loans as $loan): ?>
                <?php
                $loanMaxExtensions = (int) $loan['max_extensions'];
                $loanMaxExtensionDays = (int) $loan['max_extension_days'];
                $loanExtensionOptions = array_values(array_filter([3, 7, 14], static fn(int $days): bool => $days <= $loanMaxExtensionDays));
                if ($loanMaxExtensionDays > 0 && !in_array($loanMaxExtensionDays, $loanExtensionOptions, true)) {
                    $loanExtensionOptions[] = $loanMaxExtensionDays;
                    sort($loanExtensionOptions);
                }
                $loanFirstExtensionDays = $loanExtensionOptions[0] ?? $loanMaxExtensionDays;
                $late = $loan['loan_status'] === 'dipinjam' && (int) $loan['is_overdue'] === 1;
                $returnedLateDays = (int) ($loan['returned_late_days'] ?? 0);
                $canRequest = $loan['loan_status'] === 'dipinjam' && !$late && !(int) $loan['has_pending_request'] && (int) $loan['approved_count'] < $loanMaxExtensions; ?>
                <article class="borrower-loan">
                    <div class="borrower-loan__top">
                        <div>
                            <p class="book-card-cat">Transaksi <?= $loan['transaction_id'] !== null ? '#' . (int) $loan['transaction_id'] : 'item #' . (int) $loan['id'] ?> · <?= e($loan['member_code']) ?></p>
                            <h2><?= e($loan['book_title']) ?></h2>
                            <?php if (!empty($loan['copy_barcode'])): ?><p class="muted">Kode eksemplar <?= e($loan['copy_barcode']) ?></p><?php endif; ?>
                        </div>
                        <span class="badge <?= $loan['loan_status'] === 'kembali' ? ($returnedLateDays > 0 ? 'badge-off' : 'badge-ok') : ($late ? 'badge-off' : 'badge-warn') ?>"><?= $loan['loan_status'] === 'kembali' ? ($returnedLateDays > 0 ? 'Kembali terlambat ' . $returnedLateDays . ' hari' : 'Kembali') : ($late ? 'Terlambat' : 'Sedang dipinjam') ?></span>
                    </div>
                    <dl class="loan-dates">
                        <div><dt>Tanggal pinjam</dt><dd><?= e(date('d M Y', strtotime($loan['loan_date']))) ?></dd></div>
                        <div><dt>Jatuh tempo</dt><dd><?= e(date('d M Y', strtotime($loan['due_date']))) ?></dd></div>
                        <div><dt>Tanggal kembali</dt><dd><?= $loan['return_date'] ? e(date('d M Y', strtotime($loan['return_date']))) : 'Belum dikembalikan' ?></dd></div>
                        <div><dt>Denda tercatat</dt><dd>Rp <?= e(number_format((float) $loan['fine'], 0, ',', '.')) ?></dd></div>
                    </dl>

                    <?php if ($late): ?>
                        <p class="renewal-notice renewal-notice--late" role="status">
                            Terlambat <?= (int) $loan['overdue_days'] ?> hari.
                            <?php if ((int) $loan['fine_enabled'] === 1): ?>
                                Estimasi denda saat ini Rp <?= e(number_format((float) $loan['estimated_fine'], 0, ',', '.')) ?>
                                (Rp <?= e(number_format((float) $loan['fine_per_day'], 0, ',', '.')) ?> per hari).
                                Denda bertambah setiap hari sampai buku dikembalikan.
                            <?php else: ?>
                                Denda tidak dikenakan sesuai kebijakan pinjaman saat ini.
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($loan['loan_status'] === 'dipinjam' && (int) $loan['has_pending_request']): ?>
                        <p class="renewal-notice" role="status">Pengajuan perpanjangan untuk transaksi ini sedang menunggu persetujuan.</p>
                    <?php elseif ($canRequest): ?>
                        <form class="renewal-request-form" method="post" action="<?= url('peminjaman-saya.php') ?>" data-extension-form data-due-date="<?= e($loan['due_date']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                            <label class="field"><span>Jumlah hari perpanjangan</span>
                                <select name="requested_days" data-extension-days required>
                                    <?php foreach ($loanExtensionOptions as $days): ?>
                                        <option value="<?= $days ?>"><?= $days ?> hari</option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <p class="renewal-estimate">Estimasi jatuh tempo baru: <strong data-estimated-due><?= e(date('d M Y', strtotime($loan['due_date'] . ' +' . $loanFirstExtensionDays . ' days'))) ?></strong></p>
                            <button class="button button-primary" type="submit">Ajukan Perpanjangan</button>
                        </form>
                    <?php elseif ($loan['loan_status'] === 'dipinjam' && (int) $loan['approved_count'] >= $loanMaxExtensions): ?>
                        <p class="renewal-notice">Batas perpanjangan untuk pinjaman ini sudah tercapai.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span aria-hidden="true">▤</span><p>Belum ada transaksi peminjaman yang terhubung dengan akun Anda.</p><a class="button button-primary" href="<?= url('koleksi.php') ?>">Jelajahi koleksi</a></div>
    <?php endif; ?>

    <section class="popular-books borrower-popular" aria-labelledby="borrower-popular-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><span></span> Inspirasi bacaan</p>
                <h2 id="borrower-popular-title">Buku Terpopuler</h2>
            </div>
            <a class="text-link" href="<?= url('koleksi.php') ?>">Lihat katalog <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($popularBooks): ?>
            <div class="book-grid">
                <?php foreach ($popularBooks as $book): ?>
                    <?php \App\Core\View::partial('catalog/_card', ['book' => $book]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" role="status"><span>▤</span><p>Belum ada data peminjaman untuk menentukan buku terpopuler.</p></div>
        <?php endif; ?>
    </section>

    <section class="extension-history" aria-labelledby="extension-history-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><span></span> Status pengajuan</p>
                <h2 id="extension-history-title">Riwayat Perpanjangan</h2>
            </div>
        </div>
        <?php if ($requests): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Buku</th><th>Jatuh tempo</th><th>Diminta</th><th>Disetujui</th><th>Status</th><th>Keputusan</th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $request): ?>
                        <?php $statusLabels = ['pending' => 'Menunggu Persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']; ?>
                        <tr>
                            <td><?= e($request['book_title']) ?></td>
                            <td><?= e(date('d M Y', strtotime($request['due_date']))) ?></td>
                            <td><?= (int) $request['requested_days'] ?> hari</td>
                            <td><?= $request['approved_days'] ? (int) $request['approved_days'] . ' hari' : '—' ?></td>
                            <td><span class="badge <?= $request['status'] === 'approved' ? 'badge-ok' : ($request['status'] === 'rejected' ? 'badge-off' : 'badge-warn') ?>"><?= e($statusLabels[$request['status']] ?? $request['status']) ?></span></td>
                            <td>
                                <?php if ($request['status'] !== 'pending'): ?>
                                    <span><?= e($request['processor_name'] ?: 'Petugas') ?> · <?= e(date('d M Y H:i', strtotime($request['decided_at']))) ?></span>
                                    <?php if ($request['status'] === 'rejected' && $request['rejection_reason']): ?><br><small><?= e($request['rejection_reason']) ?></small><?php endif; ?>
                                <?php else: ?>
                                    <?= e(date('d M Y H:i', strtotime($request['created_at']))) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php foreach ($requests as $request): if ($request['status'] !== 'pending'): ?>
                <p class="renewal-notice renewal-notice--<?= e($request['status']) ?>" role="status">
                    <?= $request['status'] === 'approved' ? 'Perpanjangan ' . (int) $request['approved_days'] . ' hari untuk “' . e($request['book_title']) . '” disetujui.' : 'Pengajuan untuk “' . e($request['book_title']) . '” ditolak.' ?>
                    <?php if ($request['status'] === 'rejected' && $request['rejection_reason']): ?> <?= e($request['rejection_reason']) ?><?php endif; ?>
                </p>
            <?php endif; endforeach; ?>
        <?php else: ?>
            <p class="muted">Belum ada pengajuan perpanjangan.</p>
        <?php endif; ?>
    </section>
</section>
