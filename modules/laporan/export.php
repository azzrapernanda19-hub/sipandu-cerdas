<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

Auth::requireRole('admin_utama', 'admin_paud', 'admin_sd', 'admin_smp', 'kepala_dinas');

if (! class_exists(Spreadsheet::class)) {
    \App\Core\Flash::error('Library PhpSpreadsheet belum terinstall. Jalankan: composer install');
    redirect('modules/laporan/index.php');
}

$type = $_GET['type'] ?? '';
$jenjangPim = Auth::pimpinanJenjang();

$schoolFilter = '';
$schoolParams = [];
if ($jenjangPim) {
    $schoolFilter = ' AND s.jenjang = ?';
    $schoolParams[] = $jenjangPim;
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$applyHeader = function ($sheet, array $headers): void {
    $col = 1;
    foreach ($headers as $h) {
        $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . '1';
        $sheet->setCellValue($cell, $h);
        $sheet->getStyle($cell)->getFont()->setBold(true);
        $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2563EB');
        $sheet->getStyle($cell)->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $col++;
    }
};

$filename = 'laporan-' . $type . '-' . date('Ymd-His') . '.xlsx';

switch ($type) {
    case 'sarana':
        $sheet->setTitle('Sarana');
        $applyHeader($sheet, ['No', 'NPSN', 'Sekolah', 'Jenjang', 'Jenis', 'Nama Barang', 'Jumlah', 'Kondisi', 'Persentase (%)', 'Keterangan']);
        $rows = Database::select(
            "SELECT s.npsn, s.nama_sekolah, s.jenjang, jx.nama_jenis, sa.nama_barang, sa.jumlah, sa.kondisi, sa.persentase, sa.keterangan
               FROM sarana sa
               JOIN sekolah s ON s.id_sekolah = sa.id_sekolah
               JOIN jenis_sarana jx ON jx.id_jenis_sarana = sa.id_jenis_sarana
              WHERE 1=1{$schoolFilter}
              ORDER BY s.nama_sekolah, sa.persentase DESC",
            $schoolParams
        );
        foreach ($rows as $i => $r) {
            $rowIdx = $i + 2;
            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValue("B{$rowIdx}", $r['npsn']);
            $sheet->setCellValue("C{$rowIdx}", $r['nama_sekolah']);
            $sheet->setCellValue("D{$rowIdx}", $r['jenjang']);
            $sheet->setCellValue("E{$rowIdx}", $r['nama_jenis']);
            $sheet->setCellValue("F{$rowIdx}", $r['nama_barang']);
            $sheet->setCellValue("G{$rowIdx}", (int) $r['jumlah']);
            $sheet->setCellValue("H{$rowIdx}", kondisi_label($r['kondisi']));
            $sheet->setCellValue("I{$rowIdx}", (int) $r['persentase']);
            $sheet->setCellValue("J{$rowIdx}", $r['keterangan']);
        }
        break;

    case 'prasarana':
        $sheet->setTitle('Prasarana');
        $applyHeader($sheet, ['No', 'NPSN', 'Sekolah', 'Jenjang', 'Jenis', 'Nama Prasarana', 'Luas (m²)', 'Kondisi', 'Persentase (%)', 'Keterangan']);
        $rows = Database::select(
            "SELECT s.npsn, s.nama_sekolah, s.jenjang, jx.nama_jenis, p.nama_prasarana, p.luas, p.kondisi, p.persentase, p.keterangan
               FROM prasarana p
               JOIN sekolah s ON s.id_sekolah = p.id_sekolah
               JOIN jenis_prasarana jx ON jx.id_jenis_prasarana = p.id_jenis_prasarana
              WHERE 1=1{$schoolFilter}
              ORDER BY s.nama_sekolah, p.persentase DESC",
            $schoolParams
        );
        foreach ($rows as $i => $r) {
            $rowIdx = $i + 2;
            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValue("B{$rowIdx}", $r['npsn']);
            $sheet->setCellValue("C{$rowIdx}", $r['nama_sekolah']);
            $sheet->setCellValue("D{$rowIdx}", $r['jenjang']);
            $sheet->setCellValue("E{$rowIdx}", $r['nama_jenis']);
            $sheet->setCellValue("F{$rowIdx}", $r['nama_prasarana']);
            $sheet->setCellValue("G{$rowIdx}", $r['luas']);
            $sheet->setCellValue("H{$rowIdx}", kondisi_label($r['kondisi']));
            $sheet->setCellValue("I{$rowIdx}", (int) $r['persentase']);
            $sheet->setCellValue("J{$rowIdx}", $r['keterangan']);
        }
        break;

    case 'pengajuan':
        $sheet->setTitle('Pengajuan');
        $applyHeader($sheet, ['No', 'Tanggal', 'Sekolah', 'Jenjang', 'Pengaju', 'Tipe', 'Judul', 'Status', 'Catatan']);
        $rows = Database::select(
            "SELECT p.created_at, s.nama_sekolah, s.jenjang, u.nama AS pengaju, p.target_type, p.judul, p.status, p.catatan
               FROM pengajuan p
               JOIN sekolah s ON s.id_sekolah = p.id_sekolah
               JOIN users   u ON u.id_user    = p.id_user
              WHERE 1=1{$schoolFilter}
              ORDER BY p.created_at DESC",
            $schoolParams
        );
        foreach ($rows as $i => $r) {
            $rowIdx = $i + 2;
            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValue("B{$rowIdx}", $r['created_at']);
            $sheet->setCellValue("C{$rowIdx}", $r['nama_sekolah']);
            $sheet->setCellValue("D{$rowIdx}", $r['jenjang']);
            $sheet->setCellValue("E{$rowIdx}", $r['pengaju']);
            $sheet->setCellValue("F{$rowIdx}", strtoupper($r['target_type']));
            $sheet->setCellValue("G{$rowIdx}", $r['judul']);
            $sheet->setCellValue("H{$rowIdx}", status_pengajuan_label((int) $r['status']));
            $sheet->setCellValue("I{$rowIdx}", $r['catatan']);
        }
        break;

    case 'prioritas':
        $sheet->setTitle('Prioritas Sarana');
        $applyHeader($sheet, ['Rank', 'Sekolah', 'Jenjang', 'Total Item', 'Persentase Kerusakan (%)']);
        $sarana = Database::select(
            "SELECT s.nama_sekolah, s.jenjang, COUNT(*) AS total_item, ROUND(AVG(sa.persentase),0) AS persentase
               FROM sarana sa
               JOIN sekolah s ON s.id_sekolah = sa.id_sekolah
              WHERE 1=1{$schoolFilter}
              GROUP BY s.id_sekolah, s.nama_sekolah, s.jenjang
              ORDER BY persentase DESC, total_item DESC",
            $schoolParams
        );
        foreach ($sarana as $i => $r) {
            $rowIdx = $i + 2;
            $sheet->setCellValue("A{$rowIdx}", $i + 1);
            $sheet->setCellValue("B{$rowIdx}", $r['nama_sekolah']);
            $sheet->setCellValue("C{$rowIdx}", $r['jenjang']);
            $sheet->setCellValue("D{$rowIdx}", (int) $r['total_item']);
            $sheet->setCellValue("E{$rowIdx}", (int) $r['persentase']);
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Prioritas Prasarana');
        $applyHeader($sheet2, ['Rank', 'Sekolah', 'Jenjang', 'Total Item', 'Persentase Kerusakan (%)']);
        $prasarana = Database::select(
            "SELECT s.nama_sekolah, s.jenjang, COUNT(*) AS total_item, ROUND(AVG(p.persentase),0) AS persentase
               FROM prasarana p
               JOIN sekolah s ON s.id_sekolah = p.id_sekolah
              WHERE 1=1{$schoolFilter}
              GROUP BY s.id_sekolah, s.nama_sekolah, s.jenjang
              ORDER BY persentase DESC, total_item DESC",
            $schoolParams
        );
        foreach ($prasarana as $i => $r) {
            $rowIdx = $i + 2;
            $sheet2->setCellValue("A{$rowIdx}", $i + 1);
            $sheet2->setCellValue("B{$rowIdx}", $r['nama_sekolah']);
            $sheet2->setCellValue("C{$rowIdx}", $r['jenjang']);
            $sheet2->setCellValue("D{$rowIdx}", (int) $r['total_item']);
            $sheet2->setCellValue("E{$rowIdx}", (int) $r['persentase']);
        }
        break;

    default:
        \App\Core\Flash::error('Tipe laporan tidak dikenali.');
        redirect('modules/laporan/index.php');
}

// Auto size kolom
foreach ($spreadsheet->getAllSheets() as $s) {
    foreach (range('A', 'J') as $col) {
        $s->getColumnDimension($col)->setAutoSize(true);
    }
}

Logger::log('laporan.export', "Export laporan: {$type}");

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
