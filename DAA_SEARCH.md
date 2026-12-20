# Design & Analisis Algoritma — Cari & Urut Data (Introsort)

Proyek utama: `laragon/www/sistem-kontrakan`. Dokumen ini menjelaskan implementasi DAA pada fitur pencarian dan pengurutan.

## Cakupan fitur

| Role | Tab yang punya pencarian |
|---|---|
| Penyewa | **Unit kontrakan** saja |
| Pemilik | Kontrakan saya, Pengajuan sewa, Data penyewa, Kontrak sewa, Tagihan & pembayaran (3 tabel) |

Tidak ada form pencarian di Ringkasan, Notifikasi, dan Profil (pemilik), maupun di tab penyewa selain unit.

## Peta label `[DAA]` di source code

Buka editor, cari teks **`[DAA]`** — semua bagian algoritma sudah diberi label:

| Label | File | Artinya |
|---|---|---|
| `[DAA] IMPLEMENTASI UTAMA` | `Model/AlgoritmaSort.php` | Introsort secara keseluruhan |
| `[DAA-1a]`, `[DAA-1b]` | `Model/AlgoritmaSort.php` | Quick sort: median-of-three + 3-way partition |
| `[DAA-2]` | `Model/AlgoritmaSort.php` | Heapsort sebagai fallback (worst-case) |
| `[DAA-3]` | `Model/AlgoritmaSort.php` | Insertion sort untuk data kecil |
| `[DAA] ANALISIS` | `Model/AlgoritmaSort.php`, `AlgoritmaFilter.php`, `Kontrakan.php` | Kompleksitas waktu & ruang |
| `[DAA] TAHAP 1` | `Model/Kontrakan.php` | Filter di database (query `WHERE`) |
| `[DAA] TAHAP 2` | `Model/Kontrakan.php` | Lempar data ke Introsort di PHP |
| `[DAA] Jalur unit / Jalur tabel lain` | `public/{pemilik,penyewa}/dashboard.php` | Tempat dua jalur algoritma dipanggil |
| `[DAA] Analisis 1/2/3` | `tools/benchmark_search.php` | Bukti empirical lewat benchmark |

## Alur data

```
views/partials-*/units.php   form GET: keyword, status, harga_min, harga_max, urutan
        ↓
public/{pemilik,penyewa}/dashboard.php → normalizeFilter($_GET)
        ↓
Controller/Kontrakancontroller.php::cari() → pembatasan role
        ↓
Model/Kontrakan.php::cari() → WHERE di database, ambil baris
        ↓
Model/AlgoritmaSort.php::urut() → INTROSORT di PHP
        ↓
kartu unit tampil
```

## Implementasi Introsort

File: `Model/AlgoritmaSort.php`. Introsort = hybrid sorting yang mempertahankan kecepatan quick sort tapi menjamin worst-case:

1. **Quick sort** — pivot median-of-three + 3-way partition (Dutch national flag).
2. **Pembatas kedalaman** — batas `2 * floor(log2(n))`. Kalau kedalaman habis, sub-array dialihkan ke **heapsort**.
3. **Insertion sort** — sub-array ≤ 16 elemen diurutkan dengan insertion sort (lebih murah daripada partisi).

Tiga teknik ini membuat algoritma tetap `O(n log n)` pada input terurut, terbalik, maupun banyak duplikat.

Modul ini dipakai dua jalur:
- `AlgoritmaSort::urut()` — khusus unit kontrakan (opsi lama).
- `AlgoritmaSort::urutField()` — urutan generik untuk tabel lain; kolom & arah berasal dari whitelist `$tabelFilter` di dashboard pemilik.

## Filter tabel generik

File: `Model/AlgoritmaFilter.php`. Dipakai oleh tab pemilik selain unit.

1. `normalisasi($_GET, $konfigurasi, $prefiks)` — membatasi keyword 100 karakter, memvalidasi status & urutan terhadap whitelist.
2. `terapkan(...)` — menyaring baris dengan `stripos` linear **O(n)**, lalu mengurutkan dengan Introsort **O(n log n)**.
3. Setiap tabel memakai prefiks parameter sendiri (mis. `applications_keyword`, `bills_status`), sehingga filter di satu panel tidak saling menimpa.

Form reusable ada di `views/partials-pemilik/filter-form.php`; dipanggil dari 4 partial (applications, tenants, contracts, finance—3 panel).

## Analisis kompleksitas

| Kasus | Waktu | Ruang |
|---|---|---|
| Terbaik | **O(n log n)** (atau O(n) jika semua kunci sama) | O(log n) |
| Rata-rata | **O(n log n)** | O(log n) |
| Terburuk | **O(n log n) terjamin** berkat fallback heapsort | O(log n) |

Tahap lain: filter di database **O(n)** (~O(log n) dengan index), render **O(k)** untuk k baris hasil.

Perbandingan dengan quick sort murni: quick sort rata-rata `O(n log n)` tapi worst-case `O(n²)`; introsort menutup celah itu dengan heapsort.

## Bukti kebenaran (ringkas)

1. **Invariant partisi quick sort:** setelah satu pass, `data[lo..lt-1] < pivot`, `data[lt..i-1] == pivot`, `data[gt+1..hi] > pivot`; rekursi pada dua sisi yang belum terurut.
2. **Heapsort benar:** setelah build max-heap, akar adalah elemen terbesar sesuai comparator; setiap ekstraksi menaruhnya di ujung rentang, sehingga urutan akhir terkumpul.
3. **Insertion sort benar:** elemen disisipkan ke posisi yang sudah terurut pada `[lo..i-1]`.
4. **Terminasi:** kedalaman berkurang tiap rekursi; ketika mencapai nol, heapsort menyelesaikan tanpa rekursi lanjutan.
5. **Urutan deterministik:** comparator membalik tanda untuk `desc`, tie-break `id_kontrakan DESC` → total order, tidak bergantung stabilitas.
6. **Keamanan input:** `urutan` divalidasi controller dan `kunci()` mengembalikan `null` di luar whitelist; semua nilai filter di-bind PDO; `%`, `_`, `\` di-escape.

## Trade-off vs `ORDER BY` database

`ORDER BY` + index biasanya paling cepat untuk data besar karena optimizer DB tidak perlu mengirim semua baris ke PHP. Sorting sengaja dipindahkan ke PHP supaya algoritma terlihat dan bisa dianalisis di source code — sesuai kebutuhan tugas DAA. Fitur ini tidak membutuhkan SQL index tambahan; jika volume data bertambah, index untuk kolom filter dapat ditambahkan terpisah sesuai skema database.

## Pengujian & benchmark

- Uji kebenaran: 25 kasus (data acak 1000 baris, semua duplikat, sudah terurut, satu baris, kosong, 5 opsi urutan, input invalid) dibandingkan terhadap `usort` → **semua lolos**.
- Benchmark:
  ```
  C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe tools\benchmark_search.php
  ```
  Membandingkan linear vs binary search, Introsort vs `usort`, serta kasus data sudah terurut (skenario worst-case quick sort).
- Introsort buatan PHP tetap lebih lambat dari `usort` (C), namun worst-case terjamin.
