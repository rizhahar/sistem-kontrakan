<?php
// [PEMWEB] Template login menampilkan feedback, form kredensial, dan tautan akun.
/** @var string $csrfToken */
/** @var bool $isLocalDevelopment */
/** @var list<string> $errors */
/** @var string $pesan */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KontrakanKu</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/auth.js" defer></script>
</head>
<body>
    <main class="auth-card">
        <section class="brand-panel">
            <div class="brand-name">KONTRAKANKU</div>
            <div class="brand-copy">
                <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
                <h1>Masuk untuk melanjutkan.</h1>
                <p>Kelola aktivitas sewa kontrakanmu dengan lebih mudah.</p>
            </div>
            <p class="brand-foot">Hunian nyaman, proses lebih mudah.</p>
        </section>

        <section class="form-panel">
            <header class="form-heading">
                <h2>Login</h2>
                <p>Masukkan email dan password akunmu.</p>
            </header>

            <?php foreach ($errors as $error): ?>
                <p class="message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endforeach; ?>

            <?php if ($pesan !== ''): ?>
                <p class="message" role="status"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <!-- [PEMWEB] Form mengirim email, password, dan token CSRF untuk autentikasi. -->
            <form method="POST" action="index.php?page=login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="pw">Password</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="pw"
                            name="pw"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-password-target="pw"
                            aria-label="Tampilkan password"
                            title="Tampilkan password"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <button class="submit-button" type="submit">Masuk</button>
            </form>

            <?php if ($isLocalDevelopment): ?>
                <p class="form-footer">
                    <a href="reset-password.php">Lupa password? (testing lokal)</a>
                </p>
            <?php endif; ?>

            <p class="form-footer">
                Belum punya akun?
                <a href="index.php?page=registrasi">Daftar</a>
            </p>
        </section>
    </main>
</body>
</html>
