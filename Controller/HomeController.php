<?php

class HomeController
{
    public function show(): void
    {
        $dashboardByRole = [
            'pemilik' => 'pemilik/dashboard.php',
            'penyewa' => 'penyewa/dashboard.php',
        ];
        $role = (string) ($_SESSION['user']['role'] ?? '');
        $userName = (string) ($_SESSION['user']['nama'] ?? '');
        $dashboardUrl = $dashboardByRole[$role] ?? null;
        $unitOwnerName = 'Pak Rasum';
        $units = [
            [
                'nama_unit' => 'Kontrakan Pak Rasum B1',
                'blok' => 'Blok B',
                'foto' => 'assets/img/Unit%20Blok%20B.jpeg',
                'alamat' => 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang',
                'harga_sewa' => 850000,
                'deskrip' => 'Contoh kamar nyaman untuk satu atau dua orang dengan akses ke area bersama.',
                'fasilitas' => 'Listrik, air, lemari, dan kamar mandi bersama',
            ],
            [
                'nama_unit' => 'Kontrakan Pak Rasum A1',
                'blok' => 'Blok A',
                'foto' => 'assets/img/Unit%20Blok%20A.jpeg',
                'alamat' => 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang',
                'harga_sewa' => 1000000,
                'deskrip' => 'Contoh kamar dengan ruang lebih lega dan kamar mandi di dalam.',
                'fasilitas' => 'Kamar mandi dalam, listrik, air, dan lemari',
            ],
            [
                'nama_unit' => 'Kontrakan Pak Rasum C1',
                'blok' => 'Blok C',
                'foto' => 'assets/img/Unit%20Blok%20C.jpeg',
                'alamat' => 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang',
                'harga_sewa' => 1200000,
                'deskrip' => 'Contoh unit dengan area tidur yang lebih luas dan akses ke dapur bersama.',
                'fasilitas' => 'Listrik, air, lemari, dapur bersama, dan area parkir',
            ],
        ];
        $e = static function ($value): string {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
        };

        require __DIR__ . '/../views/home.php';
    }
}
