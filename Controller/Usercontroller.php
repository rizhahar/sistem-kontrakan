<?php

require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Usercontroller
{
    use AuthTrait;

    private User $user;

    public function __construct()
    {
        $this->startSession();
        $this->user = new User;
    }

    //menampil semua user di role pemilik
    public function index(): array
    {
        if (!$this->isLogin()){
            return [];
        }

        $idUser = (int) $_SESSION['id_user'];
        $role = $_SESSION['role'];

        if($role === 'pemilik'){
            //langsung memanggil semua user penyewa yang sudah ada
            $daftarPenyewa = $this->ambilByRole('penyewa');

            foreach($daftarPenyewa as &$penyewa){
                unset($penyewa['pw']);
            }
            return $daftarPenyewa;
        }

        //jika yang login penyewa ambil datanya sendiri
        $profil = $this->user->getById($idUser);
        if($profil){
            unset($profil['pw']);
            return $profil;
        }

        return[];
    }

    //menampilkan detail user sendiri
    public function detail(): array|false
    {
        if(!$this->isLogin()){
            return false;
        }

        $idUser = (int) $_SESSION['id_user'];
        $user = $this->user->getById($idUser);

        if($user) {
            unset($user['pw']);
        }

        return $user;
    }

    //mencari user berdasarkan role
    public function getByRole(string $role): array
    {
        //hanya user yang sudah login dan ber-role pemilik yang dapat akses
        if(!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        //ambil data dari model user
        $users = $this->ambilByRole($role);

        //hapus pw hash sebelum dikirim ke view
        foreach($users as &$user) {
            unset($user['pw']);
        }
        return $users;
    }

    public function updateProfile(int $id, array $data): bool
    {
        if(!$this->isLogin() || (int) $_SESSION['id_user'] !== $id){
            return false;
        }

        $dataAman = [
            'nama' => $data['nama'] ?? '',
            'email' => $data['email'] ?? '',
            'no_hp' => $data['no_hp'] ?? '',
        ];

        return $this->user->updateProfile($id, $dataAman);
    }

    //mengubah pw sendiri
    public function updatePassword(int $id, string $passwordlama, string $passwordbaru): bool
    {
        if(!$this->isLogin() || (int) $_SESSION['id_user'] !== $id) {
            return false;
        }

        $dataUser = $this->user->getById($id);

        if(!$dataUser || !password_verify($passwordlama, $dataUser['pw'])){
            return false;
        }

        return $this->user->updatePassword($id, $passwordbaru);
    }

    //menghapus user khusus pemilik
    public function delete(int $id): array
    {
        //wajib login, wajib pemilik
        if (!$this->isLogin() || !$this->hasRole('pemilik') || (int) $_SESSION['id_user'] === $id){
            return ['status' => false, 'pesan' => 'akses ditolak'];
        }

        //target yang dihapus role nya memang penyewa
        $targetUser = $this->user->getById($id);
        if (!$targetUser || $targetUser['role'] !== 'penyewa'){
            return['status' => false, 'pesan' => 'akun penyewa tidak ditemukan'];
        }

        //cek apakah penyewa tersebut punya tunggakan atau kontrak aktif
        if ($this->user->masihPunyaTunggakanAtauKontrak($id)){
            return [
                'status' => false,
                'pesan' => 'penyewa tidak dapat dihapus karena masih ada tunggakan atau kontrak sewa aktif'
            ];
        }

        //hapus akun penyewa
        if ($this->user->deleteUser($id)){
            return ['status' => true, 'pesan' => 'akun penyewa berhasil dihapus'];
        }
        return ['status' => false, 'pesan' => 'gagal menghapus akun penyewa'];
    }

    //menghapus akun sendiri
    public function deleteAccount(string $password): bool
    {
        if(!$this->isLogin()){
            return false;
        }

        $idUser = (int) $_SESSION['id_user'];
        $dataUser = $this->user->getById($idUser);
        $role = $_SESSION['role'];

        //memastikan user dan password cocok
        if(!$dataUser || !password_verify($password, $dataUser['pw'])){
            return false;
        }

        if ($this->user->masihPunyaTunggakanAtauKontrak($idUser)) {
            return false; 
        }
        
        //eksekusi hapus akun
        $berhasil = $this->user->deleteUser($idUser);

        if($berhasil){
            $_SESSION = [];
            session_destroy();
        }
        return $berhasil;
    }

    //helper: ambil semua user berdasarkan role
    private function ambilByrole(string $role): array
    {
        $semua = $this->user->getAll();
        $hasil = array_filter($semua, fn($u) => $u['role'] === $role);
        return array_values($hasil);
    }
}