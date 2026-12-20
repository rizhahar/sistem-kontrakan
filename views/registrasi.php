<?php
// [PEMWEB] Template pendaftaran penyewa memuat validasi, feedback, dan kontrol password.
/** @var string $csrfToken */
/** @var list<string> $errors */
/** @var string $pesan */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - KontrakanKu</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/auth.js" defer></script>
</head>
<body>
    <main class="auth-card">
        <section class="brand-panel">
            <div class="brand-name">KONTRAKAN</div>
            <div class="brand-copy">
                <p class="eyebrow">MULAI DARI SINI</p>
                <h1>Temukan tempat nyaman untuk pulang.</h1>
                <p>Buat akun untuk melihat dan mengajukan sewa kontrakan.</p>
            </div>
            <p class="brand-foot">Tempat nyaman, proses lebih gampang.</p>
        </section>

        <section class="form-panel">
            <header class="form-heading">
                <h2>Buat akun penyewa</h2>
                <p>Isi data berikut untuk memulai.</p>
            </header>

            <?php foreach ($errors as $error): ?>
                <p class="message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endforeach; ?>

            <?php if ($pesan !== ''): ?>
                <p class="message" role="status"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <!-- [PEMWEB] Data akun dikirim bersama token CSRF; auth.js memberi bantuan kecocokan password. -->
            <form id="registration-form" method="POST" action="index.php?page=registrasi">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="nama">Nama lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        maxlength="100"
                        placeholder="Contoh: Budi Santoso"
                        value="<?= htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        placeholder="nama@email.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP</label>
                    <input
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        maxlength="15"
                        placeholder="08xxxxxxxxxx"
                        value="<?= htmlspecialchars($_POST['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="tel"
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
                            minlength="8"
                            maxlength="255"
                            pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{8,}"
                            title="Minimal 8 karakter, huruf besar, huruf kecil, angka, simbol, dan tanpa spasi."
                            placeholder="Buat password yang kuat"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-password-target="pw"
                            aria-label="Tampilkan password"
                            title="Tampilkan password"
                        ></button>
                    </div>
                    <small>Min. 8 karakter: huruf besar-kecil, angka, simbol. Tanpa spasi; gunakan _ bila perlu.</small>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_pw">Konfirmasi password</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="konfirmasi_pw"
                            name="konfirmasi_pw"
                            placeholder="Ulangi password"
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

                <button class="submit-button" type="submit">Buat akun</button>
            </form>

            <p class="form-footer">
                Sudah punya akun?
                <a href="index.php?page=login">Login</a>
            </p>
        </section>
    </main>
</body>
</html>
