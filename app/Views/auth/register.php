<main class="auth-card" id="main-content">
    <a class="brand" href="<?= url('index.php') ?>">
        <img class="brand-logo" src="<?= asset('images/logo-aksara-maca.png') ?>" alt="Aksara Maca — Maca, Mangerteni, Ian Ngrembaka">
    </a>
    <h1>Buat akun pemustaka.</h1>
    <p class="auth-sub">Akun pendaftaran mandiri hanya mendapat akses pengguna. Akun petugas dibuat oleh admin.</p>

    <?php require APP_PATH . '/Views/layouts/_flash.php'; ?>

    <form method="post" action="<?= url('daftar.php') ?>" class="form" autocomplete="on" novalidate>
        <?= csrf_field() ?>
        <label class="field">
            <span>Nama lengkap</span>
            <input type="text" name="name" value="<?= old('name') ?>" maxlength="100" required autocomplete="name">
            <?= field_error($errors, 'name') ?>
        </label>
        <label class="field">
            <span>Email</span>
            <input type="email" name="email" value="<?= old('email') ?>" maxlength="120" required autocomplete="email">
            <?= field_error($errors, 'email') ?>
        </label>
        <label class="field">
            <span>Kata sandi</span>
            <input type="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="password-help">
            <small class="auth-help" id="password-help">Minimal 8 karakter, dengan huruf besar, huruf kecil, dan angka.</small>
            <?= field_error($errors, 'password') ?>
        </label>
        <label class="field">
            <span>Konfirmasi kata sandi</span>
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            <?= field_error($errors, 'password_confirmation') ?>
        </label>
        <button class="button button-primary button-block" type="submit">Buat akun</button>
    </form>
    <p class="auth-sub">Sudah memiliki akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
    <a class="text-link auth-back" href="<?= url('index.php') ?>">← Kembali ke beranda</a>
</main>
