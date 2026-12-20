<?php
// [PEMWEB] Profil penyewa memuat formulir perubahan data akun dan penghapusan akun terkonfirmasi.
/** @var string $initial Inisial nama untuk avatar profil. */
/** @var string $userName Nama akun yang sedang masuk. */
/** @var string $profileMessage Pesan hasil pembaruan profil. */
/** @var string $profileMessageType Jenis tampilan pesan profil. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var array<string, mixed> $profileData Data profil dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
?>

<section class="profile-layout">
    <article class="panel profile-card">
        <div class="profile-avatar"><?= $e($initial) ?></div>
        <h2><?= $e($userName) ?></h2>
        <span class="role-pill">Penyewa</span>
        <p>Akun penyewa yang terdaftar di sistem pengelolaan kontrakan.</p>
    </article>

    <article class="panel">
        <div class="panel-heading">
            <div>
                <h2>Informasi akun</h2>
                <p>Perbarui data akun yang digunakan saat masuk.</p>
            </div>
        </div>

        <?php if ($profileMessage !== ''): ?>
            <div class="alert alert-<?= $e($profileMessageType) ?>" role="status">
                <?= $e($profileMessage) ?>
            </div>
        <?php endif; ?>

        <!-- Form ini mengirim perubahan profil ke Usercontroller setelah token CSRF dicek. -->
        <form class="application-form" method="post" action="profil-action.php">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="action" value="update_profile">

            <div class="application-fields">
                <div class="form-field form-field-wide">
                    <label for="profile-name">Nama lengkap</label>
                    <input
                        id="profile-name"
                        name="nama"
                        type="text"
                        maxlength="100"
                        required
                        value="<?= $e($profileData['nama'] ?? '') ?>"
                    >
                </div>
                <div class="form-field">
                    <label for="profile-email">Email</label>
                    <input
                        id="profile-email"
                        name="email"
                        type="email"
                        maxlength="100"
                        required
                        value="<?= $e($profileData['email'] ?? '') ?>"
                    >
                </div>
                <div class="form-field">
                    <label for="profile-phone">Nomor telepon</label>
                    <input
                        id="profile-phone"
                        name="no_hp"
                        type="tel"
                        maxlength="15"
                        value="<?= $e($profileData['no_hp'] ?? '') ?>"
                    >
                </div>
            </div>

            <button class="button button-primary" type="submit">Simpan perubahan</button>
        </form>

        <section class="account-danger-zone" aria-labelledby="delete-account-title">
            <h3 id="delete-account-title">Hapus akun</h3>
            <p>Penghapusan akun tidak dapat dibatalkan. Akun tidak bisa dihapus jika masih memiliki kontrak aktif atau tagihan yang belum dibayar.</p>
            <form class="application-form" method="post" action="profil-action.php" onsubmit="return confirm('Yakin ingin menghapus akun secara permanen?')">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="delete_account">
                <div class="form-field">
                    <label for="delete-account-password">Konfirmasi password</label>
                    <input
                        id="delete-account-password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </div>
                <button class="button button-danger" type="submit">Hapus akun permanen</button>
            </form>
        </section>
    </article>
</section>
