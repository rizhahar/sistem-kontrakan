<?php

require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Kontrakancontroller
{
    use AuthTrait;

    private Kontrakan $kontrakan;

    public function __construct()
    {
        $this->startSession();
        $this->kontrakan = new Kontrakan;
    }

    //melihat semua kontrakan
    public function index(): array
    {
        //tolak jika belum login dan role bukan pemilik
        if(!$this->isLogin() || !$this->hasRole('pemilik')){
            return[];
        }

        $idPemilik = (int) $_SESSION['id_user'];

        return $this->kontrakan->getByPemilik($idPemilik);
    }

    //menampilkan detail kontrakan berdasarkan role
    public function detail(int $id): array|false
    {
        if(!$this->isLogin()){
            return false;
        }

        $idUser = (int) $_SESSION['id_user'];
        $kontrakan = $this->kontrakan->getById($id);

        if(!$kontrakan){
            return false;
        }

        //jika pemilik bisa lihat detail semua kontrakan
        if($this->hasRole('pemilik')){
            if((int) $kontrakan['id_user'] !== $idUser){
                return false;
            }
        }

        //jika penyewa maka hanya bisa lihat detail kontrakan yang ditempati
        if($this->hasRole('penyewa')){
            if($this->kontrakan->isDitempatiPenyewa($id, $idUser)){
                return false;
            }
            return $kontrakan;
        }
        return false;
    }

    //menambahkan kontrakan
    public function tKontrakan(array $data): bool
    {
        if(!$this->isLogin() || !$this->hasRole('pemilik')){
            return false;
        }

        $namaUnit = trim($data['nama_unit'] ?? '');
        $harga = (int) ($data['harga_sewa'] ?? 0);

        if ($namaUnit === '' || $harga <= 0){
            return false;
        }

        $dataAman = [
            'id_user_pemilik' => (int) $_SESSION['id_user'],
            'nama_unit' => $namaUnit,
            'alamat' => trim($data['alamat'] ?? ''),
            'deskripsi' => trim($data['deskripsi'] ?? ''),
            'harga_sewa' => $harga,
            'fasilitas' => trim($data['fasilitas'] ?? ''),
            'status_unit' => '',
        ];

        return $this->kontrakan->createKontrakan($dataAman);
    }

    //update data kontrakan
    public function uKontrakan(int $id, array $data): bool
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')){
            return false;
        }

        //memastikan data kontrakan ada dan role nya pemilik
        $kontrakan = $this->kontrakan->getById($id);

        if (!$kontrakan || (int) $kontrakan['id_user_pemilik'] !== (int) $_SESSION['id_user']) {
            return false;
        }

        //validasi input wajib
        $namaUnit = trim($data['nama_unit'] ?? '');
        $harga = (int) ($data['harga_sewa'] ?? 0);

        if ($namaUnit === '' || $harga <= 0){
            return false;
        }

        //data kolom yang dapat diubah oleh pemilik
        $dataAman = [
            'nama_unit' => $namaUnit,
            'alamat' => trim($data['alamat'] ?? ''),
            'deskripsi' => trim($data['deskripsi'] ?? ''),
            'harga_sewa' => $harga,
            'fasilitas' => trim($data['fasilitas'] ?? ''),
        ];

        if (isset($data['status_unit']) && $kontrakan ['status_unit'] !== 'terisi') {
            $status = trim($data['status_unit']);
            $statusValid = [];

            if ($status !== '' && (empty($statusValid) || in_array($status, $statusValid, true))){
                $dataAman['status_unit'] = $status;
            }
        }
        return $this->kontrakan->updateKontrakan($id, $dataAman);
    }

        //mengubah status kontrakan
        public function uStatus(int $id, string $status, ?array $statusValid = null): bool
        {
            if (!$this->isLogin() || !$this->hasRole('pemilik')){
                return false;
            }

            $status = trim($status);
            if ($status === '') {
                return false;
            }

            if ($statusValid !== null && !in_array($status, $statusValid, true)){
                return false;
            }

            $kontrakan = $this->kontrakan->getById($id);

            if (!$kontrakan || (int) $kontrakan['id_user_pemilik'] !== (int) $_SESSION['id_user']){
                return false;
            }

            if ($kontrakan['status_unit'] === 'terisi') {
                return false;
            }

            return $this->kontrakan->updateStatus($id, $status);
        }

        //menghapus unit kontrakan (pemilik)
        public function dKontrakan(int $id): array
        {
            if (!$this->isLogin() || !$this->hasRole('pemilik')){
                return ['status' => false, 'pesan' => 'Akses ditolak'];
            }

            $kontrakan = $this->kontrakan->getById($id);

            //memastikan unit ada dan pemilik sudah logi
            if (!$kontrakan || (int) $kontrakan['id_user_pemilik'] !== (int) $_SESSION['id_user']){
                return ['status' => false, 'pesan' => 'Data kontrakan tidak ditemukan'];
            }

            //tolak jika unit sedang terisi
            if ($kontrakan['status_unit'] === 'terisi'){
                return [
                    'status' => false,
                    'pesan' => 'Kontrakan tidak dapat dihapus karena sedang ditempati'
                ];
            }

            return [
                'status' => false,
                'pesan' => 'Kontrakan tidak dapat dihapus karena masih memiliki riwayat transaksi'
            ];
        }
}