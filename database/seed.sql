-- =====================================================================
-- SIPANDU CERDAS - Data Seed
-- Password default semua user demo: password123
-- (hash bcrypt digenerate via password_hash($pw, PASSWORD_BCRYPT))
-- =====================================================================

USE `sipandu_cerdas`;

-- ---------------------------------------------------------------------
-- Sekolah contoh
-- ---------------------------------------------------------------------
INSERT INTO `sekolah` (`id_sekolah`, `npsn`, `nama_sekolah`, `jenjang`, `status`, `alamat`, `kecamatan`, `kabupaten`, `provinsi`, `latitude`, `longitude`) VALUES
(1, '10200001', 'PAUD Tunas Harapan',     'PAUD', 'Swasta', 'Jl. Merdeka No. 12', 'Stabat',     'Langkat', 'Sumatera Utara', 3.7686500, 98.4534200),
(2, '10200002', 'SDN 1 Stabat',           'SD',   'Negeri', 'Jl. Pendidikan No. 1', 'Stabat',     'Langkat', 'Sumatera Utara', 3.7702100, 98.4569100),
(3, '10200003', 'SDN 3 Binjai',           'SD',   'Negeri', 'Jl. Sudirman No. 21',  'Binjai',     'Langkat', 'Sumatera Utara', 3.5985200, 98.4900100),
(4, '10200004', 'SMPN 3 Stabat',          'SMP',  'Negeri', 'Jl. Diponegoro No. 5', 'Stabat',     'Langkat', 'Sumatera Utara', 3.7720300, 98.4651000),
(5, '10200005', 'SMPN 1 Tanjung Pura',    'SMP',  'Negeri', 'Jl. Veteran No. 9',    'Tanjung Pura','Langkat','Sumatera Utara', 4.0143000, 98.3961000),
(6, '10200006', 'PAUD Mawar Indah',       'PAUD', 'Swasta', 'Jl. Mawar No. 3',      'Selesai',    'Langkat', 'Sumatera Utara', 3.5990200, 98.4580500);

-- ---------------------------------------------------------------------
-- Users demo (password = password123 untuk semua)
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id_user`, `nama`, `username`, `email`, `password`, `role`, `id_sekolah`, `is_active`) VALUES
(1, 'Kepala Dinas Pendidikan',     'kepala',       'kepala@diknas.langkatkab.go.id',     '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'kepala_dinas', NULL, 1),
(2, 'Admin Dinas Utama',           'admin',        'admin@diknas.langkatkab.go.id',      '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'admin_utama',  NULL, 1),
(3, 'Pimpinan Bidang PAUD',        'pimpinan_paud','paud@diknas.langkatkab.go.id',       '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'admin_paud',   NULL, 1),
(4, 'Pimpinan Bidang SD',          'pimpinan_sd',  'sd@diknas.langkatkab.go.id',         '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'admin_sd',     NULL, 1),
(5, 'Pimpinan Bidang SMP',         'pimpinan_smp', 'smp@diknas.langkatkab.go.id',        '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'admin_smp',    NULL, 1),
(6, 'Operator SDN 1 Stabat',       'op_sdn1stabat','op.sdn1stabat@sekolah.id',           '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'operator',     2,    1),
(7, 'Operator SMPN 3 Stabat',      'op_smpn3stabat','op.smpn3stabat@sekolah.id',         '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'operator',     4,    1),
(8, 'Operator PAUD Tunas Harapan', 'op_paudth',    'op.paudth@sekolah.id',               '$2y$10$sPDMp/q2IUtxFocI1qXuSeU6nuwdDoC7KNBZBRaSlqts8XMFHU3qS', 'operator',     1,    1);

-- ---------------------------------------------------------------------
-- Jenis sarana
-- ---------------------------------------------------------------------
INSERT INTO `jenis_sarana` (`id_jenis_sarana`, `nama_jenis`, `keterangan`) VALUES
(1, 'Meja',       'Meja siswa, guru, dan kantor'),
(2, 'Kursi',      'Kursi siswa, guru, dan kantor'),
(3, 'Komputer',   'PC, laptop, dan perangkat komputer'),
(4, 'Proyektor',  'LCD/Proyektor untuk pembelajaran'),
(5, 'Printer',    'Printer untuk administrasi'),
(6, 'Papan Tulis','Papan tulis kelas dan whiteboard'),
(7, 'Lemari',     'Lemari arsip, lemari kelas');

-- ---------------------------------------------------------------------
-- Jenis prasarana
-- ---------------------------------------------------------------------
INSERT INTO `jenis_prasarana` (`id_jenis_prasarana`, `nama_jenis`, `keterangan`) VALUES
(1, 'Ruang Kelas',         'Ruang belajar siswa'),
(2, 'Perpustakaan',        'Ruang perpustakaan'),
(3, 'Laboratorium',        'Laboratorium IPA / komputer'),
(4, 'Mushola',             'Tempat ibadah'),
(5, 'Toilet',              'Toilet siswa dan guru'),
(6, 'Lapangan Olahraga',   'Lapangan upacara dan olahraga'),
(7, 'Ruang Guru',          'Ruang kerja guru'),
(8, 'Ruang Kepala Sekolah','Ruang kepala sekolah dan TU');

-- ---------------------------------------------------------------------
-- Sarana contoh
-- ---------------------------------------------------------------------
INSERT INTO `sarana` (`id_sekolah`, `id_jenis_sarana`, `nama_barang`, `jumlah`, `kondisi`, `persentase`, `keterangan`) VALUES
(2, 1, 'Meja Siswa Kelas 1A',     30, 'rusak_ringan', 30, 'Beberapa kaki meja goyang'),
(2, 2, 'Kursi Siswa Kelas 1A',    30, 'rusak_ringan', 30, NULL),
(2, 3, 'Komputer Lab',             5, 'rusak_berat',  90, 'Sudah tidak dapat menyala'),
(2, 4, 'Proyektor Kelas 6',        2, 'rusak_sedang', 60, 'Lampu redup'),
(4, 1, 'Meja Siswa Kelas 7-9',    90, 'rusak_sedang', 60, NULL),
(4, 3, 'Komputer Lab Komputer',   20, 'rusak_berat',  90, 'Sebagian besar PC mati'),
(4, 4, 'Proyektor Kelas Multimedia',1,'baik',          0, NULL),
(1, 1, 'Meja Anak',                12,'rusak_ringan', 30, NULL),
(1, 2, 'Kursi Anak',               24,'baik',          0, NULL);

-- ---------------------------------------------------------------------
-- Prasarana contoh
-- ---------------------------------------------------------------------
INSERT INTO `prasarana` (`id_sekolah`, `id_jenis_prasarana`, `nama_prasarana`, `luas`, `kondisi`, `persentase`, `keterangan`) VALUES
(2, 1, 'Ruang Kelas 1A',          56.00, 'rusak_sedang', 60, 'Atap bocor di beberapa titik'),
(2, 1, 'Ruang Kelas 6B',          56.00, 'rusak_berat',  90, 'Plafon ambruk'),
(2, 5, 'Toilet Siswa',            12.00, 'rusak_berat',  90, 'Pintu rusak, septic tank penuh'),
(4, 1, 'Ruang Kelas 7A',          63.00, 'rusak_sedang', 60, NULL),
(4, 3, 'Laboratorium Komputer',   72.00, 'rusak_berat',  90, 'Atap bocor, lantai retak'),
(4, 6, 'Lapangan Olahraga',      400.00, 'rusak_ringan', 30, 'Permukaan tidak rata'),
(1, 1, 'Ruang Bermain Indoor',    48.00, 'rusak_ringan', 30, NULL);

-- ---------------------------------------------------------------------
-- Pengajuan contoh (id_user = operator ybs)
-- ---------------------------------------------------------------------
INSERT INTO `pengajuan` (`id_sekolah`, `id_user`, `target_type`, `target_id`, `judul`, `deskripsi`, `status`) VALUES
(2, 6, 'sarana',    3, 'Pengadaan Komputer Lab Baru',           'Komputer lab sudah tidak dapat dipakai untuk ujian.', 1),
(2, 6, 'prasarana', 3, 'Renovasi Toilet Siswa',                  'Toilet siswa rusak berat, perlu renovasi total.',     2),
(4, 7, 'prasarana', 5, 'Perbaikan Atap Lab Komputer SMPN 3',     'Atap bocor menyebabkan kerusakan peralatan.',         3),
(2, 6, 'prasarana', 2, 'Renovasi Ruang Kelas 6B SDN 1 Stabat',   'Plafon ambruk berbahaya bagi siswa.',                 1);
