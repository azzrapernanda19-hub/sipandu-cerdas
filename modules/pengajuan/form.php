<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;

Auth::requireRole('operator');

$sekolahId = Auth::sekolahId();
if (! $sekolahId) {
    Flash::error('Akun operator tidak terkait sekolah. Hubungi admin.');
    redirect('dashboard/index.php');
}

$ambang = (int) config('app.ambang_pengajuan');

// Daftar sarana & prasarana yang memenuhi syarat persentase >= ambang
$saranaItems = Database::select(
    "SELECT sa.id_sarana AS id, 'sarana' AS jenis, sa.nama_barang AS nama,
            sa.kondisi, sa.persentase, jx.nama_jenis AS jenis_label
       FROM sarana sa
       JOIN jenis_sarana jx ON jx.id_jenis_sarana = sa.id_jenis_sarana
      WHERE sa.id_sekolah = ? AND sa.persentase >= ?
      ORDER BY sa.persentase DESC",
    [$sekolahId, $ambang]
);

$prasaranaItems = Database::select(
    "SELECT p.id_prasarana AS id, 'prasarana' AS jenis, p.nama_prasarana AS nama,
            p.kondisi, p.persentase, jx.nama_jenis AS jenis_label
       FROM prasarana p
       JOIN jenis_prasarana jx ON jx.id_jenis_prasarana = p.id_jenis_prasarana
      WHERE p.id_sekolah = ? AND p.persentase >= ?
      ORDER BY p.persentase DESC",
    [$sekolahId, $ambang]
);

$preTargetType = $_GET['target_type'] ?? '';
$preTargetId   = (int) ($_GET['target_id'] ?? 0);

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Buat Pengajuan Perbaikan</h2>
    <a href="<?= e(url('modules/pengajuan/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="alert alert-info small">
    <i class="bi bi-info-circle me-1"></i>
    Pengajuan hanya dapat dibuat untuk sarpras dengan persentase kerusakan minimal <strong><?= $ambang ?>%</strong>.
</div>

<?php if (empty($saranaItems) && empty($prasaranaItems)): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-check2-circle display-3 text-success"></i>
            <p class="mt-3 mb-0">Tidak ada sarpras dengan kerusakan ≥ <?= $ambang ?>%. Tombol pengajuan tidak aktif.</p>
        </div>
    </div>
<?php else: ?>
<div class="card">
    <div class="card-body">
        <form action="<?= e(url('modules/pengajuan/save.php')) ?>" method="post" novalidate>
            <?= \App\Core\Csrf::field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Tipe Target <span class="text-danger">*</span></label>
                    <select name="target_type" id="targetType" class="form-select" required>
                        <option value="">— Pilih —</option>
                        <option value="sarana"    <?= $preTargetType === 'sarana'    ? 'selected' : '' ?>>Sarana</option>
                        <option value="prasarana" <?= $preTargetType === 'prasarana' ? 'selected' : '' ?>>Prasarana</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Item yang Diajukan <span class="text-danger">*</span></label>
                    <select name="target_id" id="targetId" class="form-select" required>
                        <option value="">— Pilih item —</option>
                        <optgroup label="Sarana" data-group="sarana">
                            <?php foreach ($saranaItems as $it): ?>
                                <option value="<?= (int) $it['id'] ?>"
                                        data-group="sarana"
                                        <?= ($preTargetType === 'sarana' && (int) $it['id'] === $preTargetId) ? 'selected' : '' ?>>
                                    <?= e($it['nama']) ?> (<?= e($it['jenis_label']) ?>) — <?= (int) $it['persentase'] ?>%
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Prasarana" data-group="prasarana">
                            <?php foreach ($prasaranaItems as $it): ?>
                                <option value="<?= (int) $it['id'] ?>"
                                        data-group="prasarana"
                                        <?= ($preTargetType === 'prasarana' && (int) $it['id'] === $preTargetId) ? 'selected' : '' ?>>
                                    <?= e($it['nama']) ?> (<?= e($it['jenis_label']) ?>) — <?= (int) $it['persentase'] ?>%
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">Judul Pengajuan <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control" required maxlength="150"
                           value="<?= e(old('judul')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi / Justifikasi</label>
                    <textarea name="deskripsi" class="form-control" rows="4"><?= e(old('deskripsi')) ?></textarea>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="kirim" value="1" id="kirim" checked>
                        <label class="form-check-label" for="kirim">
                            Langsung kirim ke Admin Dinas Utama (jika tidak dicentang, pengajuan akan disimpan sebagai Draft)
                        </label>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i> Ajukan</button>
            <a href="<?= e(url('modules/pengajuan/index.php')) ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>

<script>
// Filter dropdown item berdasarkan tipe target
(function () {
    const typeSel = document.getElementById('targetType');
    const idSel   = document.getElementById('targetId');
    const filter = function () {
        const t = typeSel.value;
        Array.from(idSel.options).forEach(function (opt) {
            if (! opt.value) return;
            opt.hidden = t && opt.dataset.group !== t;
        });
        if (idSel.selectedOptions[0] && idSel.selectedOptions[0].hidden) {
            idSel.value = '';
        }
    };
    typeSel.addEventListener('change', filter);
    filter();
})();
</script>
<?php endif; ?>
<?php
\App\Core\Flash::clearOld();
$content = ob_get_clean();
layout('Buat Pengajuan', $content);
