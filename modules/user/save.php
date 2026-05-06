<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Validator;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/user/index.php');
}

$id = (int) ($_POST['id_user'] ?? 0);

$rules = [
    'nama'     => 'required|min:3|max:100',
    'username' => 'required|min:3|max:50|unique:users,username' . ($id ? ",{$id},id_user" : ''),
    'email'    => 'email|max:120',
    'role'     => 'required|in:operator,admin_utama,admin_paud,admin_sd,admin_smp,kepala_dinas',
];
if (! $id) {
    $rules['password'] = 'required|min:6|confirmed';
} elseif (($_POST['password'] ?? '') !== '') {
    $rules['password'] = 'min:6|confirmed';
}

$errors = Validator::make($_POST, $rules);

// Validasi spesifik: operator wajib punya id_sekolah
$role     = $_POST['role'] ?? '';
$sekolahId = (int) ($_POST['id_sekolah'] ?? 0);
if ($role === 'operator' && $sekolahId === 0) {
    $errors['id_sekolah'] = 'Operator wajib dikaitkan dengan satu sekolah.';
}
if ($role !== 'operator') {
    $sekolahId = 0;
}

if ($errors) {
    Flash::withErrors($errors);
    Flash::withInput($_POST);
    Flash::error('Periksa kembali isian Anda.');
    redirect('modules/user/form.php' . ($id ? "?id={$id}" : ''));
}

$nama     = trim((string) $_POST['nama']);
$username = trim((string) $_POST['username']);
$email    = trim((string) ($_POST['email'] ?? '')) ?: null;
$isActive = (int) ($_POST['is_active'] ?? 0) === 1 ? 1 : 0;

if ($id) {
    if (($_POST['password'] ?? '') !== '') {
        $hash = password_hash((string) $_POST['password'], PASSWORD_BCRYPT);
        Database::execute(
            'UPDATE users SET nama=?, username=?, email=?, role=?, id_sekolah=?, is_active=?, password=? WHERE id_user=?',
            [$nama, $username, $email, $role, $sekolahId ?: null, $isActive, $hash, $id]
        );
    } else {
        Database::execute(
            'UPDATE users SET nama=?, username=?, email=?, role=?, id_sekolah=?, is_active=? WHERE id_user=?',
            [$nama, $username, $email, $role, $sekolahId ?: null, $isActive, $id]
        );
    }
    Logger::log('user.update', "Update user: {$username}");
    Flash::success('User berhasil diperbarui.');
} else {
    $hash = password_hash((string) $_POST['password'], PASSWORD_BCRYPT);
    Database::insert(
        'INSERT INTO users (nama, username, email, password, role, id_sekolah, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$nama, $username, $email, $hash, $role, $sekolahId ?: null, $isActive]
    );
    Logger::log('user.create', "Tambah user: {$username} ({$role})");
    Flash::success('User baru berhasil ditambahkan.');
}

redirect('modules/user/index.php');
