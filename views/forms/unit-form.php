<?php
// [PEMWEB] Form bersama untuk menambah atau mengubah unit; mode menentukan nilai dan label.
// View form unit disimpan di forms/ agar tidak tercampur dengan komponen navigasi.
/** @var callable $e */
/** @var string $csrfToken */
/** @var string $mode */
/** @var array<string, string> $unit */
/** @var string $formError */

$isEdit = $mode === 'edit';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Ubah unit' : 'Tambah unit' ?> - KontrakanKu</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
    <!-- Link kembali menjaga alur navigasi tetap jelas dari daftar unit. -->
    <header class="unit-form-topbar">
        <a class="text-link" href="dashboard.php?tab=units">← Kembali ke daftar unit</a>
        <a class="brand" href="../index.php" aria-label="KontrakanKu, beranda"><span class="brand-mark">K</span><span>Kontrakan<span class="brand-accent">Ku</span></span></a>
    </header>

    <main class="unit-form-page">
        <div class="unit-form-heading">
            <span class="eyebrow">PENGELOLAAN KONTRAKAN</span>
            <h1><?= $isEdit ? 'Ubah informasi unit' : 'Tambahkan unit kontrakan' ?></h1>
            <p>Lengkapi detail unit agar penyewa dapat melihat dan mengajukannya.</p>
        </div>

        <!-- Tampilkan feedback validasi atau kegagalan penyimpanan. -->
        <?php if ($formError !== ''): ?>
            <div class="alert alert-error" role="alert"><?= $e($formError) ?></div>
        <?php endif; ?>

        <!-- Form mengirim data ke route unit-form, bukan langsung ke model. -->
        <section class="panel unit-form-panel">
            <form method="post" action="unit-form.php?mode=<?= $e($mode) ?><?= $isEdit ? '&id=' . (int) $unit['unit_id'] : '' ?>">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="unit_id" value="<?= $e($unit['unit_id']) ?>">

                <div class="unit-form-fields">
                    <div class="form-field">
                        <label for="nama_unit">Nama unit</label>
                        <input id="nama_unit" name="nama_unit" type="text" maxlength="100" required value="<?= $e($unit['nama_unit']) ?>" placeholder="Contoh: Kontrakan Melati A1">
                    </div>
                    <div class="form-field">
                        <label for="alamat">Alamat</label>
                        <input id="alamat" name="alamat" type="text" maxlength="255" required value="<?= $e($unit['alamat']) ?>" placeholder="Alamat lengkap unit">
                    </div>
                    <div class="form-field">
                        <label for="harga_sewa">Harga sewa per bulan (Rp)</label>
                        <input id="harga_sewa" name="harga_sewa" type="number" min="1" step="1" required value="<?= $e($unit['harga_sewa']) ?>" placeholder="1500000">
                    </div>
                    <div class="form-field">
                        <label for="fasilitas">Fasilitas</label>
                        <textarea id="fasilitas" name="fasilitas" rows="3" maxlength="1000" placeholder="Kamar tidur, dapur, parkir motor"><?= $e($unit['fasilitas']) ?></textarea>
                    </div>
                    <div class="form-field form-field-wide">
                        <label for="deskrip">Deskripsi unit</label>
                        <textarea id="deskrip" name="deskrip" rows="4" maxlength="2000" required placeholder="Jelaskan kondisi dan keunggulan unit"><?= $e($unit['deskrip']) ?></textarea>
                    </div>
                </div>

                <?php if (!$isEdit): ?>
                    <p class="form-help">Unit baru akan dibuat dengan status tersedia dan dapat langsung diajukan penyewa.</p>
                <?php endif; ?>

                <div class="modal-actions">
                    <a class="button button-outline" href="dashboard.php?tab=units">Batal</a>
                    <button class="button button-primary" type="submit"><?= $isEdit ? 'Simpan perubahan' : 'Simpan unit' ?></button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
