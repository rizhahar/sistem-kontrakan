<?php

require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Authcontroller
{
    use AuthTrait;

    private User $user;

    public function __construct()
    {
        $this->startSession();
        $this->user = new User;
    }

    //registrasi
    public function register(array $data): bool
    {
        //periksa email
        if($this->user->getByEmail($data['email'])){
            return false;
        }
        //role default untuk pendaftar
        $data['role'] = 'penyewa';

        return $this->user->registerPenyewa($data);
    }

    //login
    public function login(string $email, string $pw): bool
    {
        $user = $this->user->getByEmail($email);
        
        if(!$user || !password_verify($pw, $user['pw'])){
            return false;
        }

        $this->createSession($user);

        return true;
    }

    //logout
    public function logout()
    {
        return $this->destrouySession();
    }

    //cek role
    public function checkRole(string $role): bool
    {
        return $this->hasRole($role);
    }

    //data user login
    public function currentUser(): array
    {
        return $this->getUserSession();
    }
}