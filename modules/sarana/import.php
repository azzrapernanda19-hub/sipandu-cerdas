<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use PhpOffice\PhpSpreadsheet\IOFactory;

Auth::requireRole('admin_utama');

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (! class_exists(IOFactory::class)) {
        Flash::error('PhpSpreadsheet belum tersedia. Jalankan: composer install');
        redirect('modules/sarana/import.php');
    }

    if (! isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        Flash::error('File tidak terupload. Pilih file Excel terlebih dahulu.');
        redirect('modules/sarana/import.php');
    }

    $tmpPath = $_FILES['file']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
        Flash::error('Format file harus .xlsx, .xls, atau .csv');
        redirect('modules/sarana/import.php');
    }

    try {
        $spreadsheet = IOFactory::load($tmpPath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        // Format yang diharapkan: NPSN | Sekolah | Jenis Sarpras | Nama Sarpras | Jumlah | Kondisi
        // Baris pertama = header.
        array_shift($rows);

        $sukses = 0; $gagal = 0; $errs = [];
        foreach ($rows as $i => $row) {
            $rowNum = $i + 2;
            [$npsn, $namaSekolah, $jenis, $namaBarang, $jumlah, $kondisiInput] = array_pad($row, 6, null);

            if (empty($npsn) || empty($namaBarang)) {
                continue; // skip baris kosong
            }

            $sekolah = Database::selectOne('SELECT id_sekolah FROM sekolah WHERE npsn = ?', [trim((string) $npsn)]);
            if (! $sekolah) {
                $gagal++;
                $errs[] = "Baris {$rowNum}: NPSN '{$npsn}' tidak ditemukan.";
                continue;
            }

            $jenisRow = Database::selectOne('SELECT id_jenis_sarana FROM jenis_sarana WHERE LOWER(nama_jenis) = LOWER(?)', [trim((string) $jenis)]);
            if (! $jenisRow) {
                // Auto-create jenis baru
                $jenisId = (int) Database::insert('INSERT INTO jenis_sarana (nama_jenis) VALUES (?)', [trim((string) $jenis)]);
            } else {
                $jenisId = (int) $jenisRow['id_jenis_sarana'];
            }

            // Mapping kondisi
            $kondisiMap = [
                'baik' => 'baik',
                'rusak ringan' => 'rusak_ringan',
                'rusak_ringan' => 'rusak_ringan',
                'rusak sedang' => 'rusak_sedang',
                'rusak_sedang' => 'rusak_sedang',
                'rusak berat' => 'rusak_berat',
                'rusak_berat' => 'rusak_berat',
            ];
            $kondisiNorm = strtolower(trim((string) $kondisiInput));
            $kondisi = $kondisiMap[$kondisiNorm] ?? 'baik';
            $persentase = kondisi_persentase($kondisi);

            Database::insert(
                'INSERT INTO sarana (id_sekolah, id_jenis_sarana, nama_barang, jumlah, kondisi, persentase)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    (int) $sekolah['id_sekolah'], $jenisId,
                    trim((string) $namaBarang), max(1, (int) $jumlah), $kondisi, $persentase,
                ]
            );
            $sukses++;
        }

        Logger::log('sarana.import', "Import sarana: {$sukses} sukses, {$gagal} gagal");

        $result = compact('sukses', 'gagal', 'errs');
    } catch (\Throwable $e) {
        Flash::error('Gagal membaca file Excel: ' . $e->getMessage());
        redirect('modules/sarana/import.php');
    }
}

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Import Data Sarana dari Excel</h2>
    <a href="<?= e(url('modules/sarana/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<?php if ($result): ?>
    <div class="alert alert-info">
        <strong>Hasil Import:</strong> <?= (int) $result['sukses'] ?> data sukses, <?= (int) $result['gagal'] ?> data gagal.
        <?php if (! empty($result['errs'])): ?>
            <ul class="mt-2 mb-0">
                <?php foreach (array_slice($result['errs'], 0, 20) as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
                <?php if (count($result['errs']) > 20): ?>
                    <li>... dan <?= count($result['errs']) - 20 ?> error lainnya.</li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Upload File</div>
            <div class="card-body">
                <form action="<?= e(url('modules/sarana/import.php')) ?>" method="post" enctype="multipart/form-data" novalidate>
                    <?= \App\Core\Csrf::field() ?>
                    <div class="mb-3">
                        <label class="form-label">File Excel <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-upload me-1"></i> Upload &amp; Import</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Format Excel</div>
            <div class="card-body">
                <p class="small mb-2">Baris pertama adalah header, dengan urutan kolom:</p>
                <ol class="small">
                    <li><strong>NPSN</strong> &mdash; Nomor Pokok Sekolah Nasional</li>
                    <li><strong>Sekolah</strong> &mdash; Nama sekolah (informasi)</li>
                    <li><strong>Jenis Sarpras</strong> &mdash; mis. "Komputer" (auto-create jika baru)</li>
                    <li><strong>Nama Sarpras</strong> &mdash; nama barang spesifik</li>
                    <li><strong>Jumlah</strong> &mdash; integer ≥ 1</li>
                    <li><strong>Kondisi</strong> &mdash; Baik / Rusak Ringan / Rusak Sedang / Rusak Berat</li>
                </ol>
                <p class="small text-muted mb-0">Persentase kerusakan otomatis diisi berdasarkan kondisi.</p>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Import Sarana', $content);
