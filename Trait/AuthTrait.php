<?php

trait AuthTrait
{
    //mulai session
    protected function startSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    //membuat session pengguna
    public function createSession(array $user)
    {
        session_regenerate_id(true);

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
    }

    //cek login user
    protected function isLogin(): bool
    {
        return isset($_SESSION['id_user']);
    }

    //cek role pengguna
    protected function hasRole(string $role): bool
    {
        return isset($_SESSION['role']) && ($_SESSION['role']) === $role;
    }

    //mengambil data 
    protected function getUserSession(): array
    {
        return [
            'id_user' => $_SESSION['id_user'] ?? null,
            'nama' => $_SESSION['nama'] ?? null,
            'email' => $_SESSION['email'] ?? null,
            'role' => $_SESSION['role'] ?? null
        ];
    }

    protected function destrouySession()
    {
        $_SESSION = [];
        session_destroy ();
    }
}