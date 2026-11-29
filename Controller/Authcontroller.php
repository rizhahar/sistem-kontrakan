<?php

require_once __DIR__ . '/../model/User.php';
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
        if($this->user->getByEmail($data['data'])){
            return false;
        }
        //role default untuk pendaftar
        $data['role'] = 'penyewa';

        return $this->user->createUser($data);
    }

    //login
    public function login(string $email, string $pw): bool
    {
        $user = $this->user->loginUser($email, $pw);

        if(!$user){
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