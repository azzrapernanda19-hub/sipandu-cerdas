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
    http_response_code(403); exit('Forbidden');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/prasarana/index.php');
}

$id = (int) ($_POST['id_prasarana'] ?? 0);

if (Auth::isOperator()) {
    $_POST['id_sekolah'] = (string) Auth::sekolahId();
}

$rules = [
    'id_sekolah'         => 'required|integer',
    'id_jenis_prasarana' => 'required|integer',
    'nama_prasarana'     => 'required|min:2|max:150',
    'kondisi'            => 'required|in:baik,rusak_ringan,rusak_sedang,rusak_berat',
];
$errors = Validator::make($_POST, $rules);

$existing = $id ? Database::selectOne('SELECT * FROM prasarana WHERE id_prasarana = ?', [$id]) : null;
if ($id && ! $existing) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/prasarana/index.php');
}

if (Auth::isOperator() && $id && (int) $existing['id_sekolah'] !== Auth::sekolahId()) {
    http_response_code(403); exit('Forbidden');
}

if ($errors) {
    Flash::withErrors($errors);
    Flash::withInput($_POST);
    Flash::error('Periksa kembali isian Anda.');
    redirect('modules/prasarana/form.php' . ($id ? "?id={$id}" : ''));
}

$kondisi    = (string) $_POST['kondisi'];
$persentase = kondisi_persentase($kondisi);
$luas       = ($_POST['luas'] ?? '') !== '' ? (float) $_POST['luas'] : null;

try {
    $foto = Upload::photo('foto', $existing['foto'] ?? null);
} catch (\RuntimeException $e) {
    Flash::error($e->getMessage());
    Flash::withInput($_POST);
    redirect('modules/prasarana/form.php' . ($id ? "?id={$id}" : ''));
}

if ($id) {
    Database::execute(
        'UPDATE prasarana SET id_sekolah=?, id_jenis_prasarana=?, nama_prasarana=?, luas=?, kondisi=?, persentase=?, foto=?, keterangan=?
         WHERE id_prasarana = ?',
        [
            (int) $_POST['id_sekolah'], (int) $_POST['id_jenis_prasarana'],
            trim((string) $_POST['nama_prasarana']), $luas,
            $kondisi, $persentase, $foto, trim((string) ($_POST['keterangan'] ?? '')),
            $id,
        ]
    );
    Logger::log('prasarana.update', "Update prasarana #{$id}: " . $_POST['nama_prasarana']);
    Flash::success('Data prasarana berhasil diperbarui.');
} else {
    $newId = Database::insert(
        'INSERT INTO prasarana (id_sekolah, id_jenis_prasarana, nama_prasarana, luas, kondisi, persentase, foto, keterangan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            (int) $_POST['id_sekolah'], (int) $_POST['id_jenis_prasarana'],
            trim((string) $_POST['nama_prasarana']), $luas,
            $kondisi, $persentase, $foto, trim((string) ($_POST['keterangan'] ?? '')),
        ]
    );
    Logger::log('prasarana.create', "Tambah prasarana #{$newId}: " . $_POST['nama_prasarana']);
    Flash::success('Data prasarana baru berhasil ditambahkan.');
}

redirect('modules/prasarana/index.php');
