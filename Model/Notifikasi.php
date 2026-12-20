<?php

require_once __DIR__ . '/Base_model.php';

/** [PBO][PEMWEB] Model notifikasi per penerima dengan status baca dan deduplikasi referensi. */
class Notifikasi extends Base_model
{
    protected string $table = 'notifikasi';
    protected string $primary_key = 'id_notifikasi';

    // Ambil notifikasi yang ditujukan ke user sesuai role-nya.
    public function getForUser(int $idUser, string $role): array
    {
        $kolomId = $this->kolomPenerima($role);
        if ($idUser < 1 || $kolomId === null) {
            return [];
        }

        $query = $this->db->prepare(
            "SELECT id_notifikasi, judul, pesan, keterangan, status_baca, tanggal_dibuat
             FROM {$this->table}
             WHERE {$kolomId} = :id_user
             ORDER BY id_notifikasi DESC"
        );
        $query->execute(['id_user' => $idUser]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Simpan satu salinan notifikasi untuk satu penerima agar status bacanya terpisah.
    public function buatUntukPengguna(
        int $idUser,
        string $role,
        string $judul,
        string $pesan,
        string $keterangan
    ): bool {
        $kolomId = $this->kolomPenerima($role);
        $judul = trim($judul);
        $pesan = trim($pesan);
        $keterangan = trim($keterangan);

        if ($idUser < 1 || $kolomId === null || $judul === '' || strlen($judul) > 100
            || $pesan === '' || $keterangan === '' || strlen($keterangan) > 100
        ) {
            return false;
        }

        $exists = $this->db->prepare(
            "SELECT 1 FROM {$this->table}
             WHERE {$kolomId} = :id_user AND keterangan = :reference
             LIMIT 1"
        );
        $exists->execute(['id_user' => $idUser, 'reference' => $keterangan]);
        if ($exists->fetchColumn() !== false) {
            return true;
        }

        $idPemilik = $role === 'pemilik' ? $idUser : null;
        $idPenyewa = $role === 'penyewa' ? $idUser : null;
        $insert = $this->db->prepare(
            "INSERT INTO {$this->table}
                (id_user_pemilik, id_user_penyewa, judul, pesan, keterangan, status_baca, tanggal_dibuat)
             VALUES (:owner_id, :tenant_id, :title, :message, :reference, 'belum_dibaca', :created_date)"
        );

        return $insert->execute([
            'owner_id' => $idPemilik,
            'tenant_id' => $idPenyewa,
            'title' => $judul,
            'message' => $pesan,
            'reference' => $keterangan,
            'created_date' => date('Y-m-d'),
        ]);
    }

    // Tandai milik user yang benar; notifikasi lama dengan dua penerima dipisah saat dibaca.
    // [PEMWEB] Kunci notifikasi; jika penerima bersama, pisahkan salinan agar status baca independen.
    public function tandaiDibaca(int $idNotifikasi, int $idUser, string $role): bool
    {
        $kolomId = $this->kolomPenerima($role);
        $kolomPenerimaLain = $role === 'pemilik' ? 'id_user_penyewa' : 'id_user_pemilik';
        $roleLain = $role === 'pemilik' ? 'penyewa' : 'pemilik';

        if ($idNotifikasi < 1 || $idUser < 1 || $kolomId === null) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare(
                "SELECT id_user_pemilik, id_user_penyewa, judul, pesan,
                        keterangan, status_baca, tanggal_dibuat
                 FROM {$this->table}
                 WHERE id_notifikasi = :notification_id AND {$kolomId} = :user_id
                 FOR UPDATE"
            );
            $query->execute(['notification_id' => $idNotifikasi, 'user_id' => $idUser]);
            $notification = $query->fetch(PDO::FETCH_ASSOC);

            if (!$notification) {
                $this->db->rollBack();
                return false;
            }
            if ($notification['status_baca'] === 'dibaca') {
                $this->db->commit();
                return true;
            }
            if ($notification['status_baca'] !== 'belum_dibaca') {
                $this->db->rollBack();
                return false;
            }

            $idPenerimaLain = (int) ($notification[$kolomPenerimaLain] ?? 0);
            if ($idPenerimaLain > 0) {
                $salinan = $this->db->prepare(
                    "INSERT INTO {$this->table}
                        (id_user_pemilik, id_user_penyewa, judul, pesan, keterangan, status_baca, tanggal_dibuat)
                     VALUES (:owner_id, :tenant_id, :title, :message, :reference, :read_status, :created_date)"
                );
                $salinan->execute([
                    'owner_id' => $roleLain === 'pemilik' ? $idPenerimaLain : null,
                    'tenant_id' => $roleLain === 'penyewa' ? $idPenerimaLain : null,
                    'title' => $notification['judul'],
                    'message' => $notification['pesan'],
                    'reference' => $notification['keterangan'],
                    'read_status' => $notification['status_baca'],
                    'created_date' => $notification['tanggal_dibuat'],
                ]);
            }

            $updateSql = $idPenerimaLain > 0
                ? "UPDATE {$this->table}
                   SET status_baca = 'dibaca', {$kolomPenerimaLain} = NULL
                   WHERE id_notifikasi = :notification_id AND {$kolomId} = :user_id"
                : "UPDATE {$this->table}
                   SET status_baca = 'dibaca'
                   WHERE id_notifikasi = :notification_id AND {$kolomId} = :user_id";
            $update = $this->db->prepare($updateSql);
            $update->execute(['notification_id' => $idNotifikasi, 'user_id' => $idUser]);

            $this->db->commit();
            return $update->rowCount() === 1;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($error->getMessage());
            return false;
        }
    }

    // [PEMWEB] Whitelist nama kolom sebelum role dipakai sebagai bagian identifier query SQL.
    private function kolomPenerima(string $role): ?string
    {
        return match ($role) {
            'pemilik' => 'id_user_pemilik',
            'penyewa' => 'id_user_penyewa',
            default => null,
        };
    }
}
