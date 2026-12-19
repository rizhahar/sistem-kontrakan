<?php
// [DAA] Skrip CLI untuk mengukur pencarian dan pengurutan pada ukuran data berbeda.
// Jalankan dari terminal: php tools/benchmark_search.php
// [PBO][DAA] Muat class model yang menjalankan algoritma Introsort pada pengujian.
require_once __DIR__ . '/../Model/AlgoritmaSort.php';

// [DAA] Cari target dengan memeriksa elemen berurutan; kompleksitas waktunya O(n).
function linearSearch(array $data, string $target): int
{
    foreach ($data as $index => $value) {
        if ($value === $target) {
            return $index;
        }
    }
    return -1;
}

// [DAA] Cari pada data terurut dengan membagi rentang tiap langkah; kompleksitas O(log n).
function binarySearch(array $data, string $target): int
{
    $kiri = 0;
    $kanan = count($data) - 1;
    while ($kiri <= $kanan) {
        $tengah = intdiv($kiri + $kanan, 2);
        if ($data[$tengah] === $target) {
            return $tengah;
        }
        if ($data[$tengah] < $target) {
            $kiri = $tengah + 1;
        } else {
            $kanan = $tengah - 1;
        }
    }
    return -1;
}

// [DAA] Analisis 1: perbandingan pencarian linear O(n) vs biner O(log n).
echo "PENCARIAN: linear O(n) vs binary O(log n)\n";
echo "n        linear O(n)    sort O(n log n)   binary O(log n)\n";
echo "---------------------------------------------------------\n";

// [DAA] Buat dataset sintetis lalu ukur linear search, biaya sort, dan binary search.
foreach ([100, 1_000, 10_000, 100_000] as $n) {
    $data = [];
    for ($i = 0; $i < $n; $i++) {
        $data[] = 'Unit ' . str_pad((string) $i, 6, '0', STR_PAD_LEFT);
    }
    $target = 'Unit ' . str_pad((string) ($n - 1), 6, '0', STR_PAD_LEFT);

    $t0 = microtime(true);
    linearSearch($data, $target);
    $linear = microtime(true) - $t0;

    $t0 = microtime(true);
    sort($data, SORT_STRING);
    $sort = microtime(true) - $t0;

    $t0 = microtime(true);
    binarySearch($data, $target);
    $binary = microtime(true) - $t0;

    printf("%-8d %-13.6f %-16.6f %.6f detik\n", $n, $linear, $sort, $binary);
}

// [DAA] Analisis 2: Introsort buatan sendiri vs sort bawaan PHP.
echo "\nPENGURUTAN: Introsort (sendiri) vs usort (PHP)\n";
echo "n        introsort       usort           sama?\n";
echo "-----------------------------------------------\n";

// [DAA] Bandingkan waktu Introsort dengan usort serta verifikasi urutan hasilnya.
foreach ([100, 1_000, 10_000, 50_000] as $n) {
    $baris = [];
    for ($i = 0; $i < $n; $i++) {
        $baris[] = [
            'id_kontrakan' => $i + 1,
            'nama_unit' => 'Unit ' . str_pad((string) mt_rand(1, 500), 3, '0', STR_PAD_LEFT),
            'harga_sewa' => mt_rand(1, 200) * 10000,
        ];
    }

    $a = $baris;
    $t0 = microtime(true);
    $a = AlgoritmaSort::urut($a, 'harga_asc');
    $intro = microtime(true) - $t0;

    $b = $baris;
    $t0 = microtime(true);
    usort($b, static function ($x, $y) {
        $cmp = ((float) $x['harga_sewa']) <=> ((float) $y['harga_sewa']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return ((int) $y['id_kontrakan']) <=> ((int) $x['id_kontrakan']);
    });
    $builtin = microtime(true) - $t0;

    $sama = array_column($a, 'id_kontrakan') === array_column($b, 'id_kontrakan') ? 'ya' : 'TIDAK';
    printf("%-8d %-13.6f %-13.6f %s\n", $n, $intro, $builtin, $sama);
}

// [DAA] Analisis 3: bukti Introsort tidak degenerasi pada data terurut.
echo "\nKASUS TERBURUK QUICK SORT: data sudah terurut menurut kunci\n";
echo "n        introsort       usort           sama?\n";
echo "-----------------------------------------------\n";

// [DAA] Uji data yang sudah terurut untuk mengamati ketahanan kasus buruk quicksort.
foreach ([1_000, 10_000, 50_000] as $n) {
    $baris = [];
    for ($i = 0; $i < $n; $i++) {
        $baris[] = [
            'id_kontrakan' => $i + 1,
            'nama_unit' => 'Unit ' . str_pad((string) $i, 6, '0', STR_PAD_LEFT),
            'harga_sewa' => $i * 1000,
        ];
    }

    $a = $baris;
    $t0 = microtime(true);
    $a = AlgoritmaSort::urut($a, 'harga_asc');
    $intro = microtime(true) - $t0;

    $b = $baris;
    $t0 = microtime(true);
    usort($b, static fn($x, $y) => ((float) $x['harga_sewa']) <=> ((float) $y['harga_sewa'])
        ?: ((int) $y['id_kontrakan']) <=> ((int) $x['id_kontrakan']));
    $builtin = microtime(true) - $t0;

    $sama = array_column($a, 'id_kontrakan') === array_column($b, 'id_kontrakan') ? 'ya' : 'TIDAK';
    printf("%-8d %-13.6f %-13.6f %s\n", $n, $intro, $builtin, $sama);
}
