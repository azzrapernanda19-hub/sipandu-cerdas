<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama');

$id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = $id
    ? Database::selectOne('SELECT * FROM sekolah WHERE id_sekolah = ?', [$id])
    : [
        'id_sekolah' => 0, 'npsn' => '', 'nama_sekolah' => '', 'jenjang' => 'SD',
        'status' => 'Negeri', 'alamat' => '', 'kecamatan' => '',
        'kabupaten' => 'Langkat', 'provinsi' => 'Sumatera Utara',
        'latitude' => '', 'longitude' => '',
    ];

if (! $row) {
    \App\Core\Flash::error('Sekolah tidak ditemukan.');
    redirect('modules/sekolah/index.php');
}

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0"><?= $id ? 'Edit' : 'Tambah' ?> Sekolah</h2>
    <a href="<?= e(url('modules/sekolah/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card">
    <div class="card-body">
        <form action="<?= e(url('modules/sekolah/save.php')) ?>" method="post" novalidate>
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="id_sekolah" value="<?= (int) $row['id_sekolah'] ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">NPSN <span class="text-danger">*</span></label>
                    <input type="text" name="npsn" class="form-control <?= errors('npsn') ? 'is-invalid' : '' ?>"
                           value="<?= e(old('npsn', $row['npsn'])) ?>" required maxlength="20">
                    <?php if ($e = errors('npsn')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama Sekolah <span class="text-danger">*</span></label>
                    <input type="text" name="nama_sekolah" class="form-control <?= errors('nama_sekolah') ? 'is-invalid' : '' ?>"
                           value="<?= e(old('nama_sekolah', $row['nama_sekolah'])) ?>" required maxlength="150">
                    <?php if ($e = errors('nama_sekolah')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Jenjang <span class="text-danger">*</span></label>
                    <select name="jenjang" class="form-select <?= errors('jenjang') ? 'is-invalid' : '' ?>" required>
                        <?php foreach (['PAUD','SD','SMP'] as $j): ?>
                            <option value="<?= $j ?>" <?= old('jenjang', $row['jenjang']) === $j ? 'selected' : '' ?>><?= $j ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <?php foreach (['Negeri','Swasta'] as $s): ?>
                            <option value="<?= $s ?>" <?= old('status', $row['status']) === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kecamatan</label>
                    <input type="text" name="kecamatan" class="form-control"
                           value="<?= e(old('kecamatan', $row['kecamatan'])) ?>" maxlength="100">
                </div>

                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2" maxlength="255"><?= e(old('alamat', $row['alamat'])) ?></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Kabupaten</label>
                    <input type="text" name="kabupaten" class="form-control"
                           value="<?= e(old('kabupaten', $row['kabupaten'])) ?>" maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Provinsi</label>
                    <input type="text" name="provinsi" class="form-control"
                           value="<?= e(old('provinsi', $row['provinsi'])) ?>" maxlength="100">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Latitude</label>
                    <input type="number" step="0.0000001" name="latitude" class="form-control"
                           value="<?= e(old('latitude', $row['latitude'])) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Longitude</label>
                    <input type="number" step="0.0000001" name="longitude" class="form-control"
                           value="<?= e(old('longitude', $row['longitude'])) ?>">
                </div>
            </div>

            <hr class="my-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
            <a href="<?= e(url('modules/sekolah/index.php')) ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
<?php
\App\Core\Flash::clearOld();
$content = ob_get_clean();
layout(($id ? 'Edit' : 'Tambah') . ' Sekolah', $content);
