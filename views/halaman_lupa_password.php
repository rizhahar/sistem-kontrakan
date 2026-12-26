<?php
/**
 * Tampilan permintaan link reset password.
 * Memakai auth.css + theme.css yang sama dengan halaman login/registrasi.
 * @var string $csrfToken
 * @var array<string, mixed>|null $pesan
 */
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - KontrakanKu</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/auth.js" defer></script>
</head>

<body>
    <main class="auth-card">
        <section class="brand-panel">
            <div class="brand-name">KONTRAKANKU</div>
            <div class="brand-copy">
                <p class="eyebrow">PEMULIHAN AKUN</p>
                <h1>Lupa password? Kami bantu pulihkan.</h1>
                <p>Masukkan email akunmu, lalu ikuti link yang kami kirim.</p>
            </div>
            <p class="brand-foot">Hunian nyaman, proses lebih mudah.</p>
        </section>

        <section class="form-panel">
            <header class="form-heading">
                <h2>Lupa Password</h2>
                <p>Masukkan email akun Anda untuk menerima link reset password.</p>
            </header>

            <?php if ($pesan !== null): ?>
                <p class="message <?= !empty($pesan['status']) ? 'success' : 'error' ?>" role="alert">
                    <?= $e($pesan['pesan']) ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="form-group">
                    <label for="email">Email Terdaftar</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        value="<?= $e($_POST['email'] ?? '') ?>"
                        autocomplete="email"
                        required
                    >
                </div>
                <button class="submit-button" type="submit">Kirim Link Reset</button>
            </form>

            <p class="form-footer"><a href="index.php?page=login">Kembali ke Login</a></p>
        </section>
    </main>
</body>

</html>
