<?php
// [PEMWEB] Form reset password khusus localhost; tidak mengirim tautan email.
/** @var list<string> $errors Pesan validasi dari controller autentikasi. */
/** @var string $pesan Hasil reset yang ditampilkan setelah form dikirim. */
/** @var string $csrfToken Token perlindungan form dari request lintas situs. */
/** @var string $emailValue Email yang dipertahankan setelah validasi form gagal. */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - KontrakanKu</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/auth.js" defer></script>
</head>
<body>
    <main class="auth-card">
        <section class="brand-panel">
            <div class="brand-name">KONTRAKANKU</div>
            <div class="brand-copy">
                <p class="eyebrow">BANTUAN AKUN</p>
                <h1>Atur ulang password.</h1>
                <p>Gunakan halaman lokal ini untuk mengganti password akun saat pengembangan.</p>
            </div>
            <p class="brand-foot">Tempat nyaman, proses lebih mudah.</p>
        </section>

        <section class="form-panel" aria-labelledby="reset-heading">
            <header class="form-heading">
                <h2 id="reset-heading">Reset password</h2>
                <p>Masukkan email akun dan password baru.</p>
            </header>

            <p class="message" role="note">
                Halaman ini hanya untuk testing di localhost. Reset melalui email belum tersedia.
            </p>

            <?php foreach ($errors as $error): ?>
                <p class="message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endforeach; ?>

            <?php if ($pesan !== ''): ?>
                <p class="message" role="status"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <!-- [PEMWEB] Form POST membawa identitas akun, password baru, dan token CSRF ke route localhost. -->
            <form id="password-reset-form" method="POST" action="reset-password.php">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                <div class="form-group">
                    <label for="email">Email akun</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        placeholder="nama@email.com"
                        value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="pw">Password baru</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="pw"
                            name="new_pw"
                            minlength="8"
                            maxlength="255"
                            pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{8,}"
                            title="Minimal 8 karakter, huruf besar, huruf kecil, angka, simbol, dan tanpa spasi."
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-password-target="pw"
                            aria-label="Tampilkan password baru"
                            title="Tampilkan password baru"
                        ></button>
                    </div>
                    <small>Min. 8 karakter: huruf besar-kecil, angka, simbol. Tanpa spasi; gunakan _ bila perlu.</small>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_pw">Konfirmasi password baru</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="konfirmasi_pw"
                            name="confirm_pw"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-password-target="konfirmasi_pw"
                            aria-label="Tampilkan konfirmasi password"
                            title="Tampilkan konfirmasi password"
                        ></button>
                    </div>
                    <small id="password-feedback" class="password-feedback" aria-live="polite"></small>
                </div>

                <button class="submit-button" type="submit">Simpan password baru</button>
            </form>

            <p class="form-footer">
                <a href="index.php?page=login">Kembali ke login</a>
            </p>
        </section>
    </main>
</body>
</html>
