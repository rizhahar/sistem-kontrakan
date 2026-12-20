<?php

require_once __DIR__ . '/AlgoritmaSort.php';

/**
 * [DAA] TAHAP 1 & 2 — Filter tabel generik untuk dashboard pemilik.
 * [DAA] Alur: normalisasi GET → penyaringan linear O(n) → Introsort O(n log n).
 * [PBO] Class utilitas memisahkan operasi filter yang dapat dipakai ulang.
 */
class AlgoritmaFilter
{
    /** [PEMWEB][DAA] Validasi nilai GET dengan whitelist; keyword dibatasi 100 karakter. */
    public static function normalisasi(array $query, array $konfigurasi, string $prefiks): array
    {
        $keyword = trim((string) ($query[$prefiks . '_keyword'] ?? ''));
        if (strlen($keyword) > 100) {
            $keyword = substr($keyword, 0, 100);
        }

        $status = (string) ($query[$prefiks . '_status'] ?? '');
        if (!in_array($status, $konfigurasi['status_opsi'] ?? [], true)) {
            $status = '';
        }

        $urutan = (string) ($query[$prefiks . '_urutan'] ?? 'terbaru');
        if (!isset($konfigurasi['urutan'][$urutan])) {
            $urutan = 'terbaru';
        }

        return ['keyword' => $keyword, 'status' => $status, 'urutan' => $urutan];
    }

    /** [DAA] ANALISIS: saring O(n) + urut O(n log n); ruang O(n) untuk hasil saringan. */
    // [DAA] Saring status dan kecocokan keyword secara linear, lalu urutkan hasil sesuai whitelist.
    public static function terapkan(array $baris, array $konfigurasi, array $filter): array
    {
        $hasil = [];

        foreach ($baris as $item) {
            if ($filter['status'] !== ''
                && (string) ($item[$konfigurasi['status_kolom']] ?? '') !== $filter['status']) {
                continue;
            }

            if ($filter['keyword'] !== '') {
                $cocok = false;
                foreach ($konfigurasi['kolom_cari'] as $kolom) {
                    if (stripos((string) ($item[$kolom] ?? ''), $filter['keyword']) !== false) {
                        $cocok = true;
                        break;
                    }
                }
                if (!$cocok) {
                    continue;
                }
            }

            $hasil[] = $item;
        }

        $opsi = $konfigurasi['urutan'][$filter['urutan']];

        // [DAA] Nyambung ke Introsort di AlgoritmaSort.php.
        return AlgoritmaSort::urutField(
            $hasil,
            $opsi['field'],
            $opsi['arah'],
            $konfigurasi['id']
        );
    }
}
