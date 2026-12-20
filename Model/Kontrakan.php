<?php

require_once __DIR__ . '/Base_model.php';
require_once __DIR__ . '/AlgoritmaSort.php';

/** [PBO][PEMWEB] Model mewarisi CRUD dasar dan membatasi query unit melalui PDO. */
class Kontrakan extends Base_model
{
    protected string $table = 'kontrakan';
    protected string $primary_key = 'id_kontrakan';

    // Insert unit baru; Base_model membangun INSERT dari field yang diberikan.
    public function createKontrakan(array $data): bool
    {
        return $this->insert($data);
    }

    // Ubah field yang diizinkan, dengan syarat unit milik pemilik aktif.
    public function updateKontrakan(int $id, int $idPemilik, array $data): bool
    {
        $allowed = ['nama_unit', 'alamat', 'deskrip', 'harga_sewa', 'fasilitas'];
        $data = array_intersect_key($data, array_flip($allowed));
        if ($data === []) {
            return false;
        }

        $assignments = [];
        foreach (array_keys($data) as $column) {
            $assignments[] = "{$column} = :{$column}";
        }

        $query = $this->db->prepare(
            'UPDATE kontrakan SET ' . implode(', ', $assignments) .
            ' WHERE id_kontrakan = :unit_id AND id_user_pemilik = :owner_id'
        );
        $data['unit_id'] = $id;
        $data['owner_id'] = $idPemilik;

        $query->execute($data);
        return $query->rowCount() === 1;
    }

    // Data ini dipakai untuk daftar unit di dashboard pemilik.
    public function getByPemilik(int $idPemilik): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE id_user_pemilik = :owner_id ORDER BY id_kontrakan DESC'
        );
        $query->execute(['owner_id' => $idPemilik]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByStatus(string $status): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE status_unit = :status ORDER BY nama_unit'
        );
        $query->execute(['status' => $status]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }


    public function searchByName(string $name): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE nama_unit LIKE :name ORDER BY nama_unit'
        );
        $query->execute(['name' => '%' . $name . '%']);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByHarga(float $min, float $max): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM kontrakan WHERE harga_sewa BETWEEN :min AND :max ORDER BY harga_sewa'
        );
        $query->execute(['min' => $min, 'max' => $max]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // [DAA] TAHAP 1 — Filter di database (query WHERE dinamis), data diambil mentah.
    // [DAA] ANALISIS: O(n) filter + O(n log n) worst-case; ruang O(log n).
    // [PEMWEB] Query memakai PDO binding; pemilik_id dari controller membatasi data pemilik.
    public function cari(array $filter): array
    {
        $where = [];
        $params = [];

        $keyword = trim((string) ($filter['keyword'] ?? ''));
        if ($keyword !== '') {
            // Escape %, _, dan \ agar input pengguna tidak berubah menjadi pola LIKE bebas.
            $pola = '%' . addcslashes($keyword, '%_\\') . '%';
            // Native prepare tidak boleh memakai satu named parameter berkali-kali.
            $where[] = '(nama_unit LIKE :keyword_nama OR alamat LIKE :keyword_alamat'
                . ' OR deskrip LIKE :keyword_deskrip OR fasilitas LIKE :keyword_fasilitas)';
            $params['keyword_nama'] = $pola;
            $params['keyword_alamat'] = $pola;
            $params['keyword_deskrip'] = $pola;
            $params['keyword_fasilitas'] = $pola;
        }

        $status = (string) ($filter['status'] ?? '');
        if (in_array($status, ['tersedia', 'disewa', 'perbaikan'], true)) {
            $where[] = 'status_unit = :status';
            $params['status'] = $status;
        }

        $min = $filter['harga_min'] ?? null;
        $max = $filter['harga_max'] ?? null;
        if (is_numeric($min) && (float) $min >= 0) {
            $where[] = 'harga_sewa >= :harga_min';
            $params['harga_min'] = (float) $min;
        }
        if (is_numeric($max) && (float) $max >= 0) {
            $where[] = 'harga_sewa <= :harga_max';
            $params['harga_max'] = (float) $max;
        }

        $pemilikId = (int) ($filter['pemilik_id'] ?? 0);
        if ($pemilikId > 0) {
            $where[] = 'id_user_pemilik = :owner_id';
            $params['owner_id'] = $pemilikId;
        }

        $sql = 'SELECT id_kontrakan, id_user_pemilik, nama_unit, alamat, deskrip,
                       harga_sewa, fasilitas, status_unit
                FROM kontrakan';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $baris = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // [DAA] TAHAP 2 — Nyambung ke AlgoritmaSort::urut() (Introsort) di PHP.
        return \AlgoritmaSort::urut($baris, (string) ($filter['urutan'] ?? 'terbaru'));
    }

    // Cegah status unit yang sudah disewa diubah manual dari dashboard.
    public function updateStatus(int $id, int $idPemilik, string $status): bool
    {
        $query = $this->db->prepare(
            "UPDATE kontrakan SET status_unit = :status
             WHERE id_kontrakan = :unit_id
               AND id_user_pemilik = :owner_id
               AND status_unit <> 'disewa'"
        );

        $query->execute([
            'status' => $status,
            'unit_id' => $id,
            'owner_id' => $idPemilik,
        ]);
        return $query->rowCount() === 1;
    }

    // Cek kontrak aktif yang memakai unit tertentu.
    public function isDitempatiPenyewa(int $idKontrakan, int $idPenyewa): bool
    {
        $query = $this->db->prepare(
            "SELECT 1 FROM sewa
             WHERE id_kontrakan = :unit_id
               AND id_user_penyewa = :tenant_id
               AND status_kontrak = 'aktif'
             LIMIT 1"
        );
        $query->execute(['unit_id' => $idKontrakan, 'tenant_id' => $idPenyewa]);

        return $query->fetchColumn() !== false;
    }

    // Hapus hanya unit kosong yang benar-benar dimiliki pemilik yang login.
    // Riwayat kontrak dan pengajuan dipertahankan dengan menolak penghapusan unit berelasi.
    // [PEMWEB] Kunci unit, cek relasi, lalu hapus dalam satu transaksi agar data kontrak/ajuan tidak terputus.
    public function deleteKontrakan(int $id, int $idPemilik): bool
    {
        if ($id < 1 || $idPemilik < 1) {
            return false;
        }

        try {
            $this->db->beginTransaction();
            $unitQuery = $this->db->prepare(
                'SELECT status_unit
                 FROM kontrakan
                 WHERE id_kontrakan = :unit_id
                   AND id_user_pemilik = :owner_id
                 FOR UPDATE'
            );
            $unitQuery->execute(['unit_id' => $id, 'owner_id' => $idPemilik]);
            $unit = $unitQuery->fetch(PDO::FETCH_ASSOC);
            if (!$unit || $unit['status_unit'] === 'disewa') {
                $this->db->rollBack();
                return false;
            }

            foreach (['sewa', 'pengajuan_sewa'] as $table) {
                $relationQuery = $this->db->prepare(
                    "SELECT EXISTS (SELECT 1 FROM {$table} WHERE id_kontrakan = :unit_id)"
                );
                $relationQuery->execute(['unit_id' => $id]);
                if ((bool) $relationQuery->fetchColumn()) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $delete = $this->db->prepare(
                'DELETE FROM kontrakan
                 WHERE id_kontrakan = :unit_id AND id_user_pemilik = :owner_id'
            );
            $delete->execute(['unit_id' => $id, 'owner_id' => $idPemilik]);
            if ($delete->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($error->getMessage());
            return false;
        }
    }
}