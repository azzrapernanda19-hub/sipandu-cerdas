<?php
require __DIR__ . '/../bootstrap.php';

use App\Core\Auth;
use App\Core\Flash;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard/index.php');
}

Auth::logout();
session_start(); // sesi baru untuk flash
Flash::info('Anda telah keluar dari sistem.');
redirect('auth/login.php');
