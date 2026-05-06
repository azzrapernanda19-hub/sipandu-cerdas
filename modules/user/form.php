<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama');

$id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = $id
    ? Database::selectOne('SELECT * FROM users WHERE id_user = ?', [$id])
    : ['id_user' => 0, 'nama' => '', 'username' => '', 'email' => '', 'role' => 'operator', 'id_sekolah' => null, 'is_active' => 1];

if (! $row) {
    \App\Core\Flash::error('User tidak ditemukan.');
    redirect('modules/user/index.php');
}

$sekolahList = Database::select('SELECT id_sekolah, nama_sekolah, jenjang FROM sekolah ORDER BY nama_sekolah ASC');
$roles = config('app.roles');

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0"><?= $id ? 'Edit' : 'Tambah' ?> User</h2>
    <a href="<?= e(url('modules/user/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="card">
    <div class="card-body">
        <form action="<?= e(url('modules/user/save.php')) ?>" method="post" autocomplete="off" novalidate>
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="id_user" value="<?= (int) $row['id_user'] ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control <?= errors('nama') ? 'is-invalid' : '' ?>"
                           value="<?= e(old('nama', $row['nama'])) ?>" required maxlength="100">
                    <?php if ($e = errors('nama')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control <?= errors('username') ? 'is-invalid' : '' ?>"
                           value="<?= e(old('username', $row['username'])) ?>" required maxlength="50">
                    <?php if ($e = errors('username')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control <?= errors('email') ? 'is-invalid' : '' ?>"
                           value="<?= e(old('email', $row['email'])) ?>" maxlength="120">
                    <?php if ($e = errors('email')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" id="role" class="form-select" required>
                        <?php foreach ($roles as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= old('role', $row['role']) === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-12" id="sekolahWrapper">
                    <label class="form-label">Sekolah (untuk role Operator)</label>
                    <select name="id_sekolah" class="form-select">
                        <option value="">— Tidak Terkait Sekolah —</option>
                        <?php foreach ($sekolahList as $s): ?>
                            <option value="<?= (int) $s['id_sekolah'] ?>" <?= ((int) old('id_sekolah', $row['id_sekolah'] ?? 0)) === (int) $s['id_sekolah'] ? 'selected' : '' ?>>
                                [<?= e($s['jenjang']) ?>] <?= e($s['nama_sekolah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Password <?= $id ? '<small class="text-muted">(kosongkan jika tidak diganti)</small>' : '<span class="text-danger">*</span>' ?></label>
                    <input type="password" name="password" class="form-control <?= errors('password') ? 'is-invalid' : '' ?>"
                           <?= $id ? '' : 'required' ?> minlength="6" autocomplete="new-password">
                    <?php if ($e = errors('password')): ?><div class="invalid-feedback"><?= e($e) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" class="form-control"
                           <?= $id ? '' : 'required' ?> minlength="6" autocomplete="new-password">
                </div>

                <div class="col-md-6">
                    <label class="form-label d-block">Status</label>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                               <?= (int) old('is_active', $row['is_active']) === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="isActive">Aktif</label>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
            <a href="<?= e(url('modules/user/index.php')) ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>

<script>
// Tampilkan/sembunyikan dropdown sekolah berdasarkan role
(function () {
    const roleSelect = document.getElementById('role');
    const sekolahWrapper = document.getElementById('sekolahWrapper');
    const update = function () {
        sekolahWrapper.style.display = roleSelect.value === 'operator' ? 'block' : 'none';
    };
    roleSelect.addEventListener('change', update);
    update();
})();
</script>
<?php
\App\Core\Flash::clearOld();
$content = ob_get_clean();
layout(($id ? 'Edit' : 'Tambah') . ' User', $content);
