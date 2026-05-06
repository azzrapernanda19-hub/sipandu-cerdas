<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Validator;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/jenis_prasarana/index.php');
}

$id = (int) ($_POST['id_jenis_prasarana'] ?? 0);
$rules = [
    'nama_jenis' => 'required|min:2|max:100|unique:jenis_prasarana,nama_jenis' . ($id ? ",{$id},id_jenis_prasarana" : ''),
    'keterangan' => 'max:255',
];
$errors = Validator::make($_POST, $rules);

if ($errors) {
    Flash::withErrors($errors);
    Flash::withInput($_POST);
    Flash::error('Periksa kembali isian Anda.');
    redirect('modules/jenis_prasarana/form.php' . ($id ? "?id={$id}" : ''));
}

$nama = trim((string) $_POST['nama_jenis']);
$ket  = trim((string) ($_POST['keterangan'] ?? ''));

if ($id) {
    Database::execute(
        'UPDATE jenis_prasarana SET nama_jenis = ?, keterangan = ? WHERE id_jenis_prasarana = ?',
        [$nama, $ket, $id]
    );
    Logger::log('jenis_prasarana.update', "Update jenis prasarana: {$nama}");
    Flash::success('Jenis prasarana berhasil diperbarui.');
} else {
    Database::insert(
        'INSERT INTO jenis_prasarana (nama_jenis, keterangan) VALUES (?, ?)',
        [$nama, $ket]
    );
    Logger::log('jenis_prasarana.create', "Tambah jenis prasarana: {$nama}");
    Flash::success('Jenis prasarana baru berhasil ditambahkan.');
}

redirect('modules/jenis_prasarana/index.php');
