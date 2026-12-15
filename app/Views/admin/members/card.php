<form method="get" action="<?= url('admin/member-card.php') ?>" class="search-inline member-card-search" role="search">
    <label class="sr-only" for="member-card-identity">Nomor anggota atau ID anggota</label>
    <input id="member-card-identity" type="search" name="q" value="<?= e($query) ?>" maxlength="50" placeholder="Masukkan nomor atau ID anggota…" autofocus>
    <button class="button button-primary" type="submit">Cari anggota</button>
</form>

<?php if ($query !== '' && $member === null): ?>
    <p class="flash flash-error" role="alert">Anggota dengan nomor atau ID tersebut tidak ditemukan.</p>
<?php endif; ?>

<?php if ($member !== null): ?>
    <section class="member-card-preview" aria-labelledby="member-card-heading">
        <div class="member-card-toolbar">
            <div><p class="eyebrow"><span></span> Pratinjau</p><h2 id="member-card-heading">Kartu Anggota</h2></div>
            <button class="button button-primary" type="button" data-print-member-card>Cetak Kartu Anggota</button>
        </div>
        <article class="member-card-print">
            <header class="member-card-heading">
                <img class="member-card-logo" src="<?= asset('images/logo-aksara-maca.png') ?>" alt="">
                <div><strong>Perpustakaan Aksara Maca</strong><small>KARTU ANGGOTA</small></div>
            </header>
            <div class="member-card-identity">
                <?php if (!empty($member['photo_file']) && preg_match('~^members/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$~i', (string) $member['photo_file'])): ?>
                    <img class="member-card-photo" src="<?= e(url('uploads/' . ltrim((string) $member['photo_file'], '/'))) ?>" alt="Foto <?= e($member['name']) ?>">
                <?php else: ?>
                    <div class="member-card-photo member-card-photo--empty" aria-hidden="true"><?= e(strtoupper(substr($member['name'], 0, 1))) ?></div>
                <?php endif; ?>
                <div class="member-card-details">
                    <small>Nama anggota</small><strong><?= e($member['name']) ?></strong>
                    <small>Nomor anggota</small><strong class="member-card-code"><?= e($member['member_code']) ?></strong>
                    <small>Status</small><strong><?= e(ucfirst($member['status'])) ?><?= !empty($member['expires_at']) ? ' · Berlaku s.d. ' . tanggal($member['expires_at']) : '' ?></strong>
                </div>
            </div>
            <footer class="member-card-barcode">
                <?= code39_svg((string) $member['member_code'], 'Barcode Code 39 untuk anggota ' . (string) $member['member_code'], 28) ?? '' ?>
                <span><?= e($member['member_code']) ?></span>
            </footer>
        </article>
    </section>
<?php endif; ?>
