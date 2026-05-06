<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Upload;
use App\Core\Validator;

Auth::requireLogin();
if (Auth::isKepalaDinas() || Auth::isAdminPimpinan()) {
    http_response_code(403);
    echo view('errors.403', [], 'layouts.app');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/sarana/index.php');
}

$id = (int) ($_POST['id_sarana'] ?? 0);

// Operator otomatis dapat id_sekolahnya sendiri
if (Auth::isOperator()) {
    $_POST['id_sekolah'] = (string) Auth::sekolahId();
}

$rules = [
    'id_sekolah'      => 'required|integer',
    'id_jenis_sarana' => 'required|integer',
    'nama_barang'     => 'required|min:2|max:150',
    'jumlah'          => 'required|integer|min:1',
    'kondisi'         => 'required|in:baik,rusak_ringan,rusak_sedang,rusak_berat',
];
$errors = Validator::make($_POST, $rules);

$existing = $id ? Database::selectOne('SELECT * FROM sarana WHERE id_sarana = ?', [$id]) : null;
if ($id && ! $existing) {
    Flash::error('Data sarana tidak ditemukan.');
    redirect('modules/sarana/index.php');
}

// Operator hanya boleh edit sekolahnya sendiri
if (Auth::isOperator() && $id && (int) $existing['id_sekolah'] !== Auth::sekolahId()) {
    http_response_code(403); exit('Forbidden');
}

if ($errors) {
    Flash::withErrors($errors);
    Flash::withInput($_POST);
    Flash::error('Periksa kembali isian Anda.');
    redirect('modules/sarana/form.php' . ($id ? "?id={$id}" : ''));
}

$kondisi    = (string) $_POST['kondisi'];
$persentase = kondisi_persentase($kondisi);

try {
    $foto = Upload::photo('foto', $existing['foto'] ?? null);
} catch (\RuntimeException $e) {
    Flash::error($e->getMessage());
    Flash::withInput($_POST);
    redirect('modules/sarana/form.php' . ($id ? "?id={$id}" : ''));
}

if ($id) {
    Database::execute(
        'UPDATE sarana SET id_sekolah=?, id_jenis_sarana=?, nama_barang=?, jumlah=?, kondisi=?, persentase=?, foto=?, keterangan=?
         WHERE id_sarana = ?',
        [
            (int) $_POST['id_sekolah'], (int) $_POST['id_jenis_sarana'],
            trim((string) $_POST['nama_barang']), (int) $_POST['jumlah'],
            $kondisi, $persentase, $foto, trim((string) ($_POST['keterangan'] ?? '')),
            $id,
        ]
    );
    Logger::log('sarana.update', "Update sarana #{$id}: " . $_POST['nama_barang']);
    Flash::success('Data sarana berhasil diperbarui.');
} else {
    $newId = Database::insert(
        'INSERT INTO sarana (id_sekolah, id_jenis_sarana, nama_barang, jumlah, kondisi, persentase, foto, keterangan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            (int) $_POST['id_sekolah'], (int) $_POST['id_jenis_sarana'],
            trim((string) $_POST['nama_barang']), (int) $_POST['jumlah'],
            $kondisi, $persentase, $foto, trim((string) ($_POST['keterangan'] ?? '')),
        ]
    );
    Logger::log('sarana.create', "Tambah sarana #{$newId}: " . $_POST['nama_barang']);
    Flash::success('Data sarana baru berhasil ditambahkan.');
}

redirect('modules/sarana/index.php');
