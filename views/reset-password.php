<?php
/** @var list<string> $errors */
/** @var string $pesan */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - KontrakanKu</title>
</head>
<body>
    <h1>Reset Password (Testing Lokal)</h1>
    <p>Halaman ini hanya untuk testing di komputer lokal, bukan reset password aman untuk pengguna.</p>

    <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>

    <?php if ($pesan !== ''): ?>
        <p><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

        <p>
            <label for="email">Email akun</label><br>
            <input type="email" id="email" name="email" required>
        </p>

        <p>
            <label for="new_pw">Password baru</label><br>
            <input
                type="password"
                id="new_pw"
                name="new_pw"
                minlength="8"
                maxlength="255"
                pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{8,}"
                title="Minimal 8 karakter, huruf besar, huruf kecil, angka, simbol, dan tanpa spasi."
                required
            >
            <br><small>Min. 8 karakter: huruf besar-kecil, angka, simbol. Tanpa spasi; gunakan _ bila perlu.</small>
        </p>

        <p>
            <label for="confirm_pw">Konfirmasi password baru</label><br>
            <input type="password" id="confirm_pw" name="confirm_pw" minlength="8" maxlength="255" required>
        </p>

        <button type="submit">Reset Password</button>
    </form>

    <p><a href="index.php?page=login">Kembali ke login</a></p>
</body>
</html>
