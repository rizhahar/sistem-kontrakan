<?php
// [PEMWEB] Halaman GET/POST untuk form tambah dan edit unit, khusus pemilik terautentikasi.
session_start();

if (empty($_SESSION['user'])) {
    header('Location: ../index.php?page=login');
    exit;
}
if (($_SESSION['user']['role'] ?? '') !== 'pemilik') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk pemilik.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [PEMWEB][PBO] 2. Siapkan controller dan tentukan mode tambah atau edit dari GET.
require_once __DIR__ . '/../../Config/Koneksi.php';
$pdo = (new database())->connect();
require_once __DIR__ . '/../../Controller/Kontrakancontroller.php';
$unitController = new Kontrakancontroller($pdo);
$mode = (string) ($_GET['mode'] ?? '');
if (!in_array($mode, ['add', 'edit'], true)) {
    http_response_code(404);
    exit('Halaman unit tidak ditemukan.');
}

// [PBO] 3. Saat edit, cari unit milik pemilik dan isi data awal form.
$unit = [
    'unit_id' => '',
    'nama_unit' => '',
    'alamat' => '',
    'harga_sewa' => '',
    'fasilitas' => '',
    'deskrip' => '',
];
$editId = 0;
if ($mode === 'edit') {
    $editId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $ownedUnits = $unitController->index();
    $selectedUnit = false;
    foreach ($ownedUnits as $ownedUnit) {
        if ($editId !== false && (int) $ownedUnit['id_kontrakan'] === $editId) {
            $selectedUnit = $ownedUnit;
            break;
        }
    }

    if (!$selectedUnit) {
        http_response_code(404);
        exit('Unit tidak ditemukan.');
    }

    $unit = [
        'unit_id' => (string) $selectedUnit['id_kontrakan'],
        'nama_unit' => (string) $selectedUnit['nama_unit'],
        'alamat' => (string) $selectedUnit['alamat'],
        'harga_sewa' => (string) $selectedUnit['harga_sewa'],
        'fasilitas' => (string) ($selectedUnit['fasilitas'] ?? ''),
        'deskrip' => (string) ($selectedUnit['deskrip'] ?? ''),
    ];
}

// [PEMWEB][PBO] 4. Pada POST, validasi CSRF lalu serahkan tambah/perubahan ke controller.
$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        http_response_code(403);
        $formError = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        foreach (array_keys($unit) as $field) {
            if ($field !== 'unit_id') {
                $unit[$field] = trim((string) ($_POST[$field] ?? ''));
            }
        }

        try {
            $saved = $mode === 'add'
                ? $unitController->create($_POST)
                : $unitController->update($editId, $_POST);
        } catch (Throwable $error) {
            error_log($error->getMessage());
            $saved = false;
        }

        // [PEMWEB] Setelah berhasil, simpan pesan flash dan redirect ke daftar unit.
        if ($saved) {
            $_SESSION['owner_unit_flash'] = $mode === 'add'
                ? 'Unit berhasil ditambahkan dan ditampilkan kepada penyewa.'
                : 'Informasi unit berhasil diperbarui.';
            $_SESSION['owner_unit_flash_type'] = 'success';
            header('Location: dashboard.php?tab=units');
            exit;
        }

        $formError = 'Unit belum berhasil disimpan. Periksa kembali data dan coba lagi.';
    }
}

// [PEMWEB] 5. Escape nilai form dan render view tambah/edit unit.
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = $e($_SESSION['csrf_token']);
require __DIR__ . '/../../views/forms/unit-form.php';
