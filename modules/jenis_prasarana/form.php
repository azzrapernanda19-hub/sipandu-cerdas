<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = $id
    ? Database::selectOne('SELECT * FROM jenis_prasarana WHERE id_jenis_prasarana = ?', [$id])
    : ['id_jenis_prasarana' => 0, 'nama_jenis' => '', 'keterangan' => ''];

if (! $row) {
    \App\Core\Flash::error('Jenis prasarana tidak ditemukan.');
    redirect('modules/jenis_prasarana/index.php');
}

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0"><?= $id ? 'Edit' : 'Tambah' ?> Jenis Prasarana</h2>
    <a href="<?= e(url('modules/jenis_prasarana/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card">
    <div class="card-body">
        <form action="<?= e(url('modules/jenis_prasarana/save.php')) ?>" method="post" novalidate>
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="id_jenis_prasarana" value="<?= (int) $row['id_jenis_prasarana'] ?>">

            <div class="mb-3">
                <label class="form-label">Nama Jenis <span class="text-danger">*</span></label>
                <input type="text" name="nama_jenis" class="form-control <?= errors('nama_jenis') ? 'is-invalid' : '' ?>"
                       value="<?= e(old('nama_jenis', $row['nama_jenis'])) ?>" required maxlength="100">
                <?php if ($e = errors('nama_jenis')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Keterangan</label>
                <textarea name="keterangan" class="form-control" rows="3" maxlength="255"><?= e(old('keterangan', $row['keterangan'])) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
            <a href="<?= e(url('modules/jenis_prasarana/index.php')) ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
<?php
\App\Core\Flash::clearOld();
$content = ob_get_clean();
layout(($id ? 'Edit' : 'Tambah') . ' Jenis Prasarana', $content);
