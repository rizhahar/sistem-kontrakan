<?php

/**
 * [DAA] IMPLEMENTASI UTAMA — INTROSORT
 * [PBO] Algoritma dikemas sebagai class utilitas dengan operasi sorting statis.
 *
 * Introsort = Quick Sort + Heapsort fallback + Insertion Sort untuk data kecil.
 *
 * Strategi:
 *  - [DAA-1] Quick sort: pivot median-of-three + 3-way partition.
 *  - [DAA-2] Heapsort: fallback saat kedalaman > 2*log2(n) agar worst-case O(n log n).
 *  - [DAA-3] Insertion sort: sub-array <= 16 elemen.
 *
 */
class AlgoritmaSort
{
    private const BATAS_INSERTION = 16;

    /**
     * [DAA] PINTU MASUK unit kontrakan — opsi urutan dipetakan ke kolom & arah.
     * [DAA] ANALISIS: O(n log n) rata-rata, O(n log n) worst-case, ruang O(log n).
     */
    public static function urut(array $baris, string $urutan): array
    {
        $kunci = match ($urutan) {
            'nama_asc'   => ['nama_unit', 'asc', 'id_kontrakan'],
            'nama_desc'  => ['nama_unit', 'desc', 'id_kontrakan'],
            'harga_asc'  => ['harga_sewa', 'asc', 'id_kontrakan'],
            'harga_desc' => ['harga_sewa', 'desc', 'id_kontrakan'],
            'terbaru'    => ['id_kontrakan', 'desc', 'id_kontrakan'],
            default      => null,
        };

        if ($kunci === null) {
            return $baris;
        }

        return self::urutField($baris, $kunci[0], $kunci[1], $kunci[2]);
    }

    /**
     * [DAA] PINTU MASUK generik untuk tabel lain (pengajuan, kontrak, tagihan, dst).
     * [DAA] Kolom & arah hanya dari whitelist server, bukan input bebas.
     * [DAA] Batas kedalaman = 2*floor(log2(n)) → jaminan worst-case O(n log n).
     */
    public static function urutField(
        array $baris,
        string $field,
        string $arah,
        string $idField
    ): array {
        if (count($baris) < 2) {
            return $baris;
        }

        $arah = $arah === 'desc' ? 'desc' : 'asc';
        $n = count($baris);
        $kedalaman = 2 * (int) floor(log($n, 2));

        self::introSort($baris, 0, $n - 1, $kedalaman, $field, $arah, $idField);

        return $baris;
    }

    // [DAA] INTI ALGORITMA: rekursi divide-and-conquer dengan tiga cabang keputusan.
    private static function introSort(
        array &$data,
        int $lo,
        int $hi,
        int $kedalaman,
        string $field,
        string $arah,
        string $idField
    ): void {
        $n = $hi - $lo + 1;
        if ($n < 2) {
            return;
        }

        // [DAA-3] Sisa data kecil (<=16) → insertion sort lebih murah daripada partisi.
        if ($n <= self::BATAS_INSERTION) {
            self::insertionSort($data, $lo, $hi, $field, $arah, $idField);
            return;
        }

        // [DAA-2] Kedalaman habis → heapsort, jamin worst-case O(n log n).
        if ($kedalaman === 0) {
            self::heapSort($data, $lo, $hi, $field, $arah, $idField);
            return;
        }

        self::pivotMedian($data, $lo, intdiv($lo + $hi, 2), $hi, $field, $arah, $idField);
        $pivot = $data[$lo];

        // [DAA-1b] Dutch national flag: [ < pivot | == pivot | > pivot ]
        // [DAA] Invariant: kiri < pivot, tengah == pivot, kanan > pivot.
        $lt = $lo;
        $i = $lo + 1;
        $gt = $hi;

        while ($i <= $gt) {
            $cmp = self::bandingkan($data[$i], $pivot, $field, $arah, $idField);
            if ($cmp < 0) {
                self::tukar($data, $lt, $i);
                $lt++;
                $i++;
            } elseif ($cmp > 0) {
                self::tukar($data, $i, $gt);
                $gt--;
            } else {
                $i++;
            }
        }

        self::introSort($data, $lo, $lt - 1, $kedalaman - 1, $field, $arah, $idField);
        self::introSort($data, $gt + 1, $hi, $kedalaman - 1, $field, $arah, $idField);
    }

    /** [DAA-3] Insertion sort untuk sub-array kecil; bukti: sisip ke posisi yang sudah terurut. */
    private static function insertionSort(
        array &$data,
        int $lo,
        int $hi,
        string $field,
        string $arah,
        string $idField
    ): void {
        for ($i = $lo + 1; $i <= $hi; $i++) {
            $nilai = $data[$i];
            $j = $i - 1;
            while ($j >= $lo && self::bandingkan($data[$j], $nilai, $field, $arah, $idField) > 0) {
                $data[$j + 1] = $data[$j];
                $j--;
            }
            $data[$j + 1] = $nilai;
        }
    }

    /** [DAA-2] Heapsort pada rentang [lo..hi] — jaminan worst-case O(n log n). */
    private static function heapSort(
        array &$data,
        int $lo,
        int $hi,
        string $field,
        string $arah,
        string $idField
    ): void {
        $n = $hi - $lo + 1;

        for ($i = intdiv($n, 2) - 1; $i >= 0; $i--) {
            self::siftDown($data, $lo, $i, $n, $field, $arah, $idField);
        }

        for ($end = $n - 1; $end > 0; $end--) {
            self::tukar($data, $lo, $lo + $end);
            self::siftDown($data, $lo, 0, $end, $field, $arah, $idField);
        }
    }

    /** [DAA-2] Pertahankan sifat max-heap; akar = elemen terbesar sesuai comparator. */
    private static function siftDown(
        array &$data,
        int $lo,
        int $akar,
        int $ukuran,
        string $field,
        string $arah,
        string $idField
    ): void {
        while (true) {
            $kiri = 2 * $akar + 1;
            $kanan = $kiri + 1;
            $terbesar = $akar;

            if ($kiri < $ukuran
                && self::bandingkan($data[$lo + $kiri], $data[$lo + $terbesar], $field, $arah, $idField) > 0) {
                $terbesar = $kiri;
            }
            if ($kanan < $ukuran
                && self::bandingkan($data[$lo + $kanan], $data[$lo + $terbesar], $field, $arah, $idField) > 0) {
                $terbesar = $kanan;
            }
            if ($terbesar === $akar) {
                return;
            }

            self::tukar($data, $lo + $akar, $lo + $terbesar);
            $akar = $terbesar;
        }
    }

    /** [DAA-1a] Median-of-three: pivot = median elemen pertama, tengah, terakhir. */
    private static function pivotMedian(
        array &$data,
        int $lo,
        int $mid,
        int $hi,
        string $field,
        string $arah,
        string $idField
    ): void {
        $indeks = [$lo, $mid, $hi];

        for ($i = 1; $i < 3; $i++) {
            for ($j = $i; $j > 0
                && self::bandingkan($data[$indeks[$j]], $data[$indeks[$j - 1]], $field, $arah, $idField) < 0;
                $j--) {
                [$indeks[$j], $indeks[$j - 1]] = [$indeks[$j - 1], $indeks[$j]];
            }
        }

        if ($indeks[1] !== $lo) {
            self::tukar($data, $lo, $indeks[1]);
        }
    }

    /** [DAA] Comparator + tie-break id → total order, hasil deterministik (tidak perlu stabil). */
    private static function bandingkan(
        array $x,
        array $y,
        string $field,
        string $arah,
        string $idField
    ): int {
        $nilaiX = $x[$field] ?? '';
        $nilaiY = $y[$field] ?? '';

        if (is_numeric($nilaiX) && is_numeric($nilaiY)) {
            $utama = ((float) $nilaiX) <=> ((float) $nilaiY);
        } else {
            $utama = strcasecmp((string) $nilaiX, (string) $nilaiY);
        }

        if ($utama !== 0) {
            return $arah === 'desc' ? -$utama : $utama;
        }

        // Tie-break id terbesar lebih dulu agar hasil deterministik.
        return ((int) ($y[$idField] ?? 0)) <=> ((int) ($x[$idField] ?? 0));
    }

    private static function tukar(array &$data, int $a, int $b): void
    {
        if ($a !== $b) {
            [$data[$a], $data[$b]] = [$data[$b], $data[$a]];
        }
    }
}