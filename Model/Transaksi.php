
<?php

require_once __DIR__ . '/Base_model.php';
require_once __DIR__ . '/Notifikasi.php';

/** [PBO][PEMWEB] Model alur pembayaran, alokasi tagihan, dan verifikasi transaksi. */
class Transaksi extends Base_model
{
    protected string $table = 'transaksi';
    protected string $primary_key = 'id_transaksi';


    // Menambahkan transaksi
    public function createTransaksi(array $data): bool
    {
        return $this->insert($data);
    }


    // Mengambil transaksi berdasarkan penyewa
    public function getByPenyewa(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_penyewa = :id
                ORDER BY tanggal_bayar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil transaksi berdasarkan pemilik
    public function getByPemilik(int $id): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_user_pemilik = :id
                ORDER BY tanggal_bayar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil transaksi berdasarkan status
    public function getByStatus(string $status): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE status_transaksi = :status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil transaksi berdasarkan tanggal
    public function getByTanggal(string $tanggal): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE tanggal_bayar = :tanggal";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // ==========================================
    // UPDATE
    // ==========================================

    // Mengubah status transaksi
    public function updateStatus(
        int $id,
        string $status
    ): bool {

        $sql = "UPDATE {$this->table}
                SET status_transaksi = :status
                WHERE {$this->primary_key} = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }


    /**
     * Simpan pengajuan pembayaran dan alokasinya dalam satu transaksi database.
     * FOR UPDATE mengunci tagihan saat nominal sisa dan pengajuan pending diperiksa,
     * sehingga dua request bersamaan tidak membuat pembayaran ganda.
     * Mengembalikan ID transaksi, atau false jika tagihan tidak memenuhi syarat.
     */
    public function buatPembayaranPenyewa(array $data, int $idTagihan): int|false
    {
        // Model menolak metode selain QRIS meski fungsi dipanggil tanpa controller.
        if (($data['metode_pembayaran'] ?? '') !== 'qris') {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT t.total_tagihan, t.status_tagihan, s.id_user_penyewa,
                        k.id_user_pemilik, k.nama_unit
                FROM tagihan t
                JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
                JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                WHERE t.id_tagihan = :bill_id AND s.id_user_penyewa = :tenant_id
                FOR UPDATE'
            );
            $stmt->execute([
                'bill_id' => $idTagihan,
                'tenant_id' => (int) $data['id_user_penyewa'],
            ]);
            $bill = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$bill || !in_array($bill['status_tagihan'], ['belum_bayar', 'menunggak'], true)) {
                $this->db->rollBack();
                return false;
            }
            if ((int) $bill['id_user_pemilik'] !== (int) $data['id_user_pemilik']) {
                $this->db->rollBack();
                return false;
            }

            $paid = $this->getTotalTerverifikasi($idTagihan);
            $remaining = round((float) $bill['total_tagihan'] - $paid, 2);
            $nominal = filter_var($data['nominal'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($nominal === false) {
                $this->db->rollBack();
                return false;
            }
            $nominal = round((float) $nominal, 2);

            if ($remaining <= 0 || $nominal <= 0 || abs($nominal - $remaining) > 0.01
                || $this->hasPendingPayment($idTagihan)
            ) {
                $this->db->rollBack();
                return false;
            }
            $nominal = $remaining;

            // Simpan nominal yang diajukan; tagihan baru lunas setelah seluruh sisa terverifikasi.
            $stmt = $this->db->prepare(
                "INSERT INTO transaksi
                    (id_user_penyewa, id_user_pemilik, tanggal_bayar, nominal,
                    metode_pembayaran, bukti_pembayaran, status_transaksi)
                VALUES (:tenant_id, :owner_id, :paid_date, :amount, :method, :proof, 'menunggu_verifikasi')"
            );
            $stmt->execute([
                'tenant_id' => (int) $data['id_user_penyewa'],
                'owner_id' => (int) $data['id_user_pemilik'],
                'paid_date' => $data['tanggal_bayar'],
                'amount' => $nominal,
                'method' => $data['metode_pembayaran'],
                'proof' => $data['bukti_pembayaran'],
            ]);
            $idTransaksi = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare(
                'INSERT INTO alokasi_pembayaran (id_tagihan, id_transaksi, nominal_alokasi)
                VALUES (:bill_id, :transaction_id, :amount)'
            );
            $stmt->execute([
                'bill_id' => $idTagihan,
                'transaction_id' => $idTransaksi,
                'amount' => $nominal,
            ]);

            $notifikasi = new Notifikasi($this->db);
            if (!$notifikasi->buatUntukPengguna(
                (int) $bill['id_user_pemilik'],
                'pemilik',
                'Pembayaran menunggu verifikasi',
                'Penyewa mengirim bukti pembayaran untuk tagihan unit ' . $bill['nama_unit'] . '.',
                'transaksi_' . $idTransaksi . '_diajukan'
            )) {
                throw new RuntimeException('Notifikasi pembayaran gagal dibuat.');
            }

            $this->db->commit();
            return $idTransaksi;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Mencatat pembayaran tunai yang sudah diterima langsung oleh pemilik.
     * Karena uang diterima di luar sistem, transaksi langsung terverifikasi
     * dan tagihan dilunasi dalam transaksi database yang sama.
     */
    public function catatPembayaranTunaiPemilik(array $data, int $idTagihan): bool
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT t.total_tagihan, t.status_tagihan, s.id_user_penyewa,
                        k.id_user_pemilik, k.nama_unit
                 FROM tagihan t
                 JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
                 JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                 WHERE t.id_tagihan = :bill_id FOR UPDATE'
            );
            $stmt->execute(['bill_id' => $idTagihan]);
            $bill = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$bill || (int) $bill['id_user_penyewa'] !== (int) $data['id_user_penyewa']
                || (int) $bill['id_user_pemilik'] !== (int) $data['id_user_pemilik']
                || !in_array($bill['status_tagihan'], ['belum_bayar', 'menunggak'], true)
                || $this->hasPendingPayment($idTagihan)
            ) {
                $this->db->rollBack();
                return false;
            }

            $remaining = (float) $bill['total_tagihan'] - $this->getTotalTerverifikasi($idTagihan);
            if ($remaining <= 0 || abs((float) $data['nominal'] - $remaining) > 0.01) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "INSERT INTO transaksi
                    (id_user_penyewa, id_user_pemilik, tanggal_bayar, nominal,
                     metode_pembayaran, bukti_pembayaran, status_transaksi)
                 VALUES (:tenant_id, :owner_id, :paid_date, :amount, 'tunai', :proof, 'terverifikasi')"
            );
            $stmt->execute([
                'tenant_id' => (int) $data['id_user_penyewa'],
                'owner_id' => (int) $data['id_user_pemilik'],
                'paid_date' => $data['tanggal_bayar'],
                'amount' => $remaining,
                'proof' => $data['bukti_pembayaran'],
            ]);
            $idTransaksi = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare(
                'INSERT INTO alokasi_pembayaran (id_tagihan, id_transaksi, nominal_alokasi)
                 VALUES (:bill_id, :transaction_id, :amount)'
            );
            $stmt->execute([
                'bill_id' => $idTagihan,
                'transaction_id' => $idTransaksi,
                'amount' => $remaining,
            ]);
            $this->db->prepare("UPDATE tagihan SET status_tagihan = 'lunas' WHERE id_tagihan = :id")
                ->execute(['id' => $idTagihan]);

            $notifikasi = new Notifikasi($this->db);
            if (!$notifikasi->buatUntukPengguna(
                (int) $bill['id_user_penyewa'],
                'penyewa',
                'Pembayaran tunai dicatat',
                'Pemilik telah mencatat pembayaran tunai untuk tagihan unit ' . $bill['nama_unit'] . '.',
                'transaksi_' . $idTransaksi . '_tunai'
            )) {
                throw new RuntimeException('Notifikasi pembayaran tunai gagal dibuat.');
            }

            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Terima atau tolak pengajuan dengan memeriksa kepemilikan transaksi.
     * Status tagihan diperbarui menjadi lunas hanya setelah jumlah pembayaran
     * terverifikasi mencapai total tagihan.
     */
    public function verifikasiTransaksi(int $idTransaksi, string $keputusan, int $idPemilik): bool
    {
        if (!in_array($keputusan, ['terima', 'tolak'], true)) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT tr.status_transaksi, a.id_tagihan, a.nominal_alokasi,
                        t.total_tagihan, s.id_user_penyewa, k.nama_unit
                 FROM transaksi tr
                 JOIN alokasi_pembayaran a ON a.id_transaksi = tr.id_transaksi
                 JOIN tagihan t ON t.id_tagihan = a.id_tagihan
                 JOIN sewa s ON s.id_kontrak_sewa = t.id_kontrak_sewa
                 JOIN kontrakan k ON k.id_kontrakan = s.id_kontrakan
                 WHERE tr.id_transaksi = :transaction_id AND k.id_user_pemilik = :owner_id
                 FOR UPDATE'
            );
            $stmt->execute(['transaction_id' => $idTransaksi, 'owner_id' => $idPemilik]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment || $payment['status_transaksi'] !== 'menunggu_verifikasi') {
                $this->db->rollBack();
                return false;
            }

            if ($keputusan === 'terima'
                && $this->getTotalTerverifikasi((int) $payment['id_tagihan']) + (float) $payment['nominal_alokasi']
                    > (float) $payment['total_tagihan'] + 0.01
            ) {
                $this->db->rollBack();
                return false;
            }

            $status = $keputusan === 'terima' ? 'terverifikasi' : 'ditolak';
            $stmt = $this->db->prepare(
                'UPDATE transaksi SET status_transaksi = :status
                 WHERE id_transaksi = :id AND status_transaksi = \'menunggu_verifikasi\''
            );
            $stmt->execute(['status' => $status, 'id' => $idTransaksi]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            if ($keputusan === 'terima'
                && $this->getTotalTerverifikasi((int) $payment['id_tagihan']) >= (float) $payment['total_tagihan']
            ) {
                $this->db->prepare("UPDATE tagihan SET status_tagihan = 'lunas' WHERE id_tagihan = :id")
                    ->execute(['id' => (int) $payment['id_tagihan']]);
            }

            $notifikasi = new Notifikasi($this->db);
            $judul = $keputusan === 'terima'
                ? 'Pembayaran berhasil diverifikasi'
                : 'Pembayaran ditolak';
            $pesan = $keputusan === 'terima'
                ? 'Pembayaran untuk tagihan unit ' . $payment['nama_unit'] . ' telah diverifikasi.'
                : 'Pembayaran untuk tagihan unit ' . $payment['nama_unit'] . ' ditolak. Silakan periksa kembali bukti pembayaran.';
            $statusNotifikasi = $keputusan === 'terima' ? 'diterima' : 'ditolak';
            if (!$notifikasi->buatUntukPengguna(
                (int) $payment['id_user_penyewa'],
                'penyewa',
                $judul,
                $pesan,
                'transaksi_' . $idTransaksi . '_' . $statusNotifikasi
            )) {
                throw new RuntimeException('Notifikasi hasil pembayaran gagal dibuat.');
            }

            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    // Menjumlahkan alokasi yang sudah disetujui; pengajuan pending/ditolak tidak dihitung.
    private function getTotalTerverifikasi(int $idTagihan): float
    {
        $stmt = $this->db->prepare(
            "SELECT IFNULL(SUM(a.nominal_alokasi), 0)
             FROM alokasi_pembayaran a
             JOIN transaksi t ON t.id_transaksi = a.id_transaksi
             WHERE a.id_tagihan = :id AND t.status_transaksi = 'terverifikasi'"
        );
        $stmt->execute(['id' => $idTagihan]);

        return (float) $stmt->fetchColumn();
    }

    // Mencegah pengajuan baru saat pemilik masih meninjau bukti pembayaran.
    private function hasPendingPayment(int $idTagihan): bool
    {
        $stmt = $this->db->prepare(
            "SELECT EXISTS (
                SELECT 1 FROM alokasi_pembayaran a
                JOIN transaksi t ON t.id_transaksi = a.id_transaksi
                WHERE a.id_tagihan = :id AND t.status_transaksi = 'menunggu_verifikasi'
             )"
        );
        $stmt->execute(['id' => $idTagihan]);

        return (bool) $stmt->fetchColumn();
    }

    // Menghapus transaksi
    public function deleteTransaksi(int $id): bool
    {
        return $this->delete($id);
    }
}
