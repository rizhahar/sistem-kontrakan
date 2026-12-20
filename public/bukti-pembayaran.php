<?php

// [PEMWEB] Rute GET untuk melihat/mengunduh bukti pembayaran berdasarkan ID transaksi.
// [PEMWEB] Session diperlukan untuk memeriksa akun dan peran peminta.
session_start();

// Ambil pengguna dan ID dari session/query string; tanpa login langsung ditolak.
$user = $_SESSION['user'] ?? null;
$idTransaksi = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_array($user) || !$idTransaksi || !in_array($user['role'] ?? '', ['pemilik', 'penyewa'], true)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

// [PEMWEB][PBO] Ambil transaksi dengan prepared statement sebelum memeriksa kepemilikan berkas.
require_once __DIR__ . '/../Config/Koneksi.php';
$pdo = (new database())->connect();
$stmt = $pdo->prepare(
    'SELECT id_user_pemilik, id_user_penyewa, bukti_pembayaran
     FROM transaksi
     WHERE id_transaksi = :id
     LIMIT 1'
);
$stmt->execute(['id' => $idTransaksi]);
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

// [PEMWEB] Hanya pemilik transaksi atau penyewa pembayar yang boleh melihat berkas.
$userId = (int) ($user['id_user'] ?? 0);
$authorized = $transaction && (
    (($user['role'] ?? '') === 'pemilik' && (int) $transaction['id_user_pemilik'] === $userId)
    || (($user['role'] ?? '') === 'penyewa' && (int) $transaction['id_user_penyewa'] === $userId)
);
$storedPath = (string) ($transaction['bukti_pembayaran'] ?? '');
if (!$authorized || !preg_match('#^storage/payment-proofs/[a-f0-9]{32}\.(jpg|png|pdf)$#', $storedPath)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

// [PEMWEB] Batasi lokasi file ke folder bukti dan cegah path traversal.
$filePath = realpath(__DIR__ . '/../' . $storedPath);
$proofDirectory = realpath(__DIR__ . '/../storage/payment-proofs');
if (!$filePath || !$proofDirectory || !str_starts_with($filePath, $proofDirectory . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

// [PEMWEB] Periksa ulang tipe berkas sebelum dikirim ke browser.
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
if (!in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

// [PEMWEB] PDF diunduh sebagai attachment; gambar boleh dibuka langsung di tab baru.
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
$disposition = $mime === 'application/pdf' ? 'attachment' : 'inline';
header('Content-Disposition: ' . $disposition . '; filename="bukti-pembayaran.' . pathinfo($filePath, PATHINFO_EXTENSION) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($filePath);
