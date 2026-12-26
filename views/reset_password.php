<?php
/**
 * Tampilan pembuatan password baru lewat token reset.
 * Memakai auth.css + theme.css yang sama dengan halaman login/registrasi.
 * @var string $csrfToken
 * @var string $token
 * @var bool $valid
 * @var array<string, mixed>|null $pesan
 */
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru - KontrakanKu</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/auth.js" defer></script>
</head>

<body>
    <main class="auth-card">
        <section class="brand-panel">
            <div class="brand-name">KONTRAKANKU</div>
            <div class="brand-copy">
                <p class="eyebrow">PASSWORDBARU</p>
                <h1>Buat password baru yang lebih aman.</h1>
                <p>Gunakan kombinasi huruf, angka, dan simbol agar akunmu tetap terjaga.</p>
            </div>
            <p class="brand-foot">Hunian nyaman, proses lebih mudah.</p>
        </section>

        <section class="form-panel">
            <header class="form-heading">
                <h2>Buat Password Baru</h2>
                <p>Masukkan password baru untuk akun Anda.</p>
            </header>

            <?php if ($pesan !== null): ?>
                <p class="message <?= !empty($pesan['status']) ? 'success' : 'error' ?>" role="alert">
                    <?= $e($pesan['pesan']) ?>
                </p>
            <?php endif; ?>

            <?php if (!$valid): ?>
                <?php if ($pesan === null): ?>
                    <p class="message error" role="alert">Link reset tidak valid atau sudah kedaluwarsa.</p>
                <?php endif; ?>
                <p class="form-footer"><a href="index.php?page=login">Kembali ke Login</a></p>
            <?php else: ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="token" value="<?= $e($token) ?>">

                    <div class="form-group">
                        <label for="password_baru">Password Baru</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="password_baru"
                                name="password_baru"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                data-password-target="password_baru"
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

                    <div class="form-group">
                        <label for="konfirmasi">Konfirmasi Password</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="konfirmasi"
                                name="konfirmasi"
                                placeholder="Ulangi password baru"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                data-password-target="konfirmasi"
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

                    <button class="submit-button" type="submit">Simpan Password Baru</button>
                </form>

                <p class="form-footer"><a href="index.php?page=login">Kembali ke Login</a></p>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>
