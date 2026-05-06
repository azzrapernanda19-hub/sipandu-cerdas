<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Validator;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/sekolah/index.php');
}

$id = (int) ($_POST['id_sekolah'] ?? 0);

$rules = [
    'npsn'         => 'required|min:5|max:20|unique:sekolah,npsn' . ($id ? ",{$id},id_sekolah" : ''),
    'nama_sekolah' => 'required|min:3|max:150',
    'jenjang'      => 'required|in:PAUD,SD,SMP',
    'status'       => 'required|in:Negeri,Swasta',
    'alamat'       => 'max:255',
    'kecamatan'    => 'max:100',
    'kabupaten'    => 'max:100',
    'provinsi'     => 'max:100',
];
$errors = Validator::make($_POST, $rules);

if ($errors) {
    Flash::withErrors($errors);
    Flash::withInput($_POST);
    Flash::error('Periksa kembali isian Anda.');
    redirect('modules/sekolah/form.php' . ($id ? "?id={$id}" : ''));
}

$data = [
    trim((string) $_POST['npsn']),
    trim((string) $_POST['nama_sekolah']),
    $_POST['jenjang'],
    $_POST['status'],
    trim((string) ($_POST['alamat']    ?? '')),
    trim((string) ($_POST['kecamatan'] ?? '')),
    trim((string) ($_POST['kabupaten'] ?? 'Langkat')),
    trim((string) ($_POST['provinsi']  ?? 'Sumatera Utara')),
    $_POST['latitude']  !== '' ? (float) $_POST['latitude']  : null,
    $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null,
];

if ($id) {
    Database::execute(
        'UPDATE sekolah SET npsn=?, nama_sekolah=?, jenjang=?, status=?, alamat=?, kecamatan=?, kabupaten=?, provinsi=?, latitude=?, longitude=?
         WHERE id_sekolah = ?',
        array_merge($data, [$id])
    );
    Logger::log('sekolah.update', 'Update sekolah: ' . $data[1]);
    Flash::success('Data sekolah berhasil diperbarui.');
} else {
    $newId = Database::insert(
        'INSERT INTO sekolah (npsn, nama_sekolah, jenjang, status, alamat, kecamatan, kabupaten, provinsi, latitude, longitude)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        $data
    );
    Logger::log('sekolah.create', 'Tambah sekolah: ' . $data[1] . ' (#' . $newId . ')');
    Flash::success('Sekolah baru berhasil ditambahkan.');
}

redirect('modules/sekolah/index.php');
