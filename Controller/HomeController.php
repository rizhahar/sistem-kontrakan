<?php

/** [PEMWEB] Menyiapkan data beranda publik dan identitas session untuk diteruskan ke view. */
class HomeController
{
    // [PEMWEB] Muat unit tersedia dari model; kegagalan database tidak menggagalkan render beranda.
    public function show(): void
    {
        $dashboardByRole = [
            'pemilik' => 'pemilik/dashboard.php',
            'penyewa' => 'penyewa/dashboard.php',
        ];
        $role = (string) ($_SESSION['user']['role'] ?? '');
        $dashboardUrl = $dashboardByRole[$role] ?? null;
        $userName = (string) ($_SESSION['user']['nama'] ?? '');
        $userRole = $role;
        $units = [];
        $unitLoadError = false;
        $blockPhotos = [
            'A' => 'assets/img/Unit%20Blok%20A.jpeg',
            'B' => 'assets/img/Unit%20Blok%20B.jpeg',
            'C' => 'assets/img/Unit%20Blok%20C.jpeg',
        ];

        // Beranda hanya memuat unit tersedia agar daftar berisi pilihan yang bisa diajukan.
        try {
            require_once __DIR__ . '/../Model/Kontrakan.php';
            $units = (new Kontrakan())->getByStatus('tersedia');

            foreach ($units as &$unit) {
                // Kode blok di nama unit dipakai untuk memilih foto lokal yang sesuai.
                $hasBlockCode = preg_match(
                    '/([A-C])\s*\d+\s*$/i',
                    (string) ($unit['nama_unit'] ?? ''),
                    $matches
                ) === 1;
                $blockCode = $hasBlockCode ? strtoupper($matches[1]) : 'A';
                $unit['blok'] = $hasBlockCode ? 'Blok ' . $blockCode : 'Area kontrakan';
                $unit['foto'] = $blockPhotos[$blockCode];
            }
            unset($unit);
        } catch (Throwable $error) {
            // Halaman depan tetap dirender meski daftar unit gagal dimuat.
            error_log($error->getMessage());
            $units = [];
            $unitLoadError = true;
        }
        $e = static function ($value): string {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
        };

        require __DIR__ . '/../views/home.php';
    }
}
