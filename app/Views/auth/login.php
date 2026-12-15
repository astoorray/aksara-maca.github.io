<main class="auth-card" id="main-content">
    <a class="brand" href="<?= url('index.php') ?>">
        <img class="brand-logo" src="<?= asset('images/logo-aksara-maca.png') ?>" alt="Aksara Maca — Maca, Mangerteni, Ian Ngrembaka">
    </a>
    <h1 lang="jv">Sugeng Rawuh</h1>
    <p class="auth-sub">Silakan masuk menggunakan email atau nama pengguna. Ruang baca dan cerita baru menanti di Aksara Maca.</p>

    <?php require APP_PATH . '/Views/layouts/_flash.php'; ?>

    <form method="post" action="<?= url('login.php') ?>" class="form" autocomplete="on">
        <?= csrf_field() ?>
        <label class="field">
            <span>Email atau nama pengguna</span>
            <input type="text" name="identifier" value="<?= old('identifier') ?>" required autofocus autocomplete="username">
        </label>
        <label class="field">
            <span>Kata sandi</span>
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button class="button button-primary button-block" type="submit">Masuk <span aria-hidden="true">↗</span></button>
    </form>
    <p class="auth-sub">Belum memiliki akun pemustaka? <a href="<?= url('daftar.php') ?>">Daftar</a></p>
    <a class="text-link auth-back" href="<?= url('index.php') ?>">← Kembali ke beranda</a>
</main>
