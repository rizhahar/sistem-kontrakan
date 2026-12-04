<?php

session_start();

$page = (string) ($_GET['page'] ?? 'home');

switch ($page) {
    case 'home':
        require_once __DIR__ . '/../Controller/HomeController.php';
        (new HomeController())->show();
        break;

    case 'login':
    case 'registrasi':
        require_once __DIR__ . '/../Controller/AuthPageController.php';
        (new AuthPageController())->show($page);
        break;

    default:
        http_response_code(404);
        exit('Halaman tidak ditemukan.');
}
