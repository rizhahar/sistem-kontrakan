-- Index pendukung fitur pencarian & pengurutan unit kontrakan.
-- Jalankan sekali di database yang dipakai aplikasi (MariaDB/MySQL).
-- Cek index yang sudah ada dulu: SHOW INDEX FROM kontrakan;

-- Pemilik hanya mencari unit miliknya, sering dikombinasikan dengan status.
CREATE INDEX idx_kontrakan_pemilik_status ON kontrakan (id_user_pemilik, status_unit);

-- Filter rentang harga dan ORDER BY harga_sewa.
CREATE INDEX idx_kontrakan_harga ON kontrakan (harga_sewa);

-- Urutan nama. Catatan: LIKE '%kata%' TIDAK memakai index ini.
-- Jika diubah menjadi LIKE 'kata%' (prefiks), index ini baru terpakai.
CREATE INDEX idx_kontrakan_nama ON kontrakan (nama_unit);
