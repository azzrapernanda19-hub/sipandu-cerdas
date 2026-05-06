<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireLogin();
if (Auth::isKepalaDinas() || Auth::isAdminPimpinan()) {
    http_response_code(403);
    echo view('errors.403', [], 'layouts.app');
    exit;
}

$id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = $id
    ? Database::selectOne('SELECT * FROM prasarana WHERE id_prasarana = ?', [$id])
    : [
        'id_prasarana' => 0, 'id_sekolah' => Auth::sekolahId() ?? 0, 'id_jenis_prasarana' => 0,
        'nama_prasarana' => '', 'luas' => '', 'kondisi' => 'baik', 'persentase' => 0,
        'foto' => null, 'keterangan' => '',
    ];

if (! $row) {
    \App\Core\Flash::error('Data prasarana tidak ditemukan.');
    redirect('modules/prasarana/index.php');
}

if (Auth::isOperator() && $id && (int) $row['id_sekolah'] !== Auth::sekolahId()) {
    http_response_code(403);
    echo view('errors.403', [], 'layouts.app');
    exit;
}

$jenisList   = Database::select('SELECT id_jenis_prasarana, nama_jenis FROM jenis_prasarana ORDER BY nama_jenis');
$sekolahList = Database::select('SELECT id_sekolah, nama_sekolah, jenjang FROM sekolah ORDER BY nama_sekolah');

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0"><?= $id ? 'Edit' : 'Tambah' ?> Prasarana</h2>
    <a href="<?= e(url('modules/prasarana/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card">
    <div class="card-body">
        <form action="<?= e(url('modules/prasarana/save.php')) ?>" method="post" enctype="multipart/form-data" novalidate>
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="id_prasarana" value="<?= (int) $row['id_prasarana'] ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Sekolah <span class="text-danger">*</span></label>
                    <?php if (Auth::isOperator()): ?>
                        <input type="hidden" name="id_sekolah" value="<?= (int) Auth::sekolahId() ?>">
                        <input type="text" class="form-control" value="<?= e(Auth::user()['nama_sekolah'] ?? '-') ?>" disabled>
                    <?php else: ?>
                        <select name="id_sekolah" class="form-select" required>
                            <option value="">— Pilih Sekolah —</option>
                            <?php foreach ($sekolahList as $s): ?>
                                <option value="<?= (int) $s['id_sekolah'] ?>" <?= ((int) old('id_sekolah', $row['id_sekolah'])) === (int) $s['id_sekolah'] ? 'selected' : '' ?>>
                                    [<?= e($s['jenjang']) ?>] <?= e($s['nama_sekolah']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Jenis Prasarana <span class="text-danger">*</span></label>
                    <select name="id_jenis_prasarana" class="form-select" required>
                        <option value="">— Pilih Jenis —</option>
                        <?php foreach ($jenisList as $j): ?>
                            <option value="<?= (int) $j['id_jenis_prasarana'] ?>" <?= ((int) old('id_jenis_prasarana', $row['id_jenis_prasarana'])) === (int) $j['id_jenis_prasarana'] ? 'selected' : '' ?>>
                                <?= e($j['nama_jenis']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-8">
                    <label class="form-label">Nama Prasarana <span class="text-danger">*</span></label>
                    <input type="text" name="nama_prasarana" class="form-control"
                           value="<?= e(old('nama_prasarana', $row['nama_prasarana'])) ?>" required maxlength="150">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Luas (m²)</label>
                    <input type="number" step="0.01" min="0" name="luas" class="form-control"
                           value="<?= e(old('luas', $row['luas'])) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                    <select name="kondisi" class="form-select" data-kondisi-target="persentaseDisplay" required>
                        <?php foreach (config('app.kondisi') as $key => $info): ?>
                            <option value="<?= $key ?>" <?= old('kondisi', $row['kondisi']) === $key ? 'selected' : '' ?>>
                                <?= e($info['label']) ?> (<?= $info['persentase'] ?>%)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Persentase Kerusakan</label>
                    <input type="text" id="persentaseDisplay" class="form-control" disabled>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Foto Kondisi</label>
                    <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <small class="text-muted">JPG/PNG/WEBP max 2 MB.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Preview</label><br>
                    <img src="<?= e(upload_url($row['foto'])) ?>" class="photo-preview" alt="Foto">
                </div>

                <div class="col-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="3"><?= e(old('keterangan', $row['keterangan'])) ?></textarea>
                </div>
            </div>

            <hr class="my-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
            <a href="<?= e(url('modules/prasarana/index.php')) ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
<?php
\App\Core\Flash::clearOld();
$content = ob_get_clean();
layout(($id ? 'Edit' : 'Tambah') . ' Prasarana', $content);
