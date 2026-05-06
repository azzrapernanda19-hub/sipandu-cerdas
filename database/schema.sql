-- =====================================================================
-- SIPANDU CERDAS - Skema Database
-- Database: MySQL 8.x / MariaDB 10.x
-- Charset:  utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `sipandu_cerdas`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `sipandu_cerdas`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `log_aktivitas`;
DROP TABLE IF EXISTS `foto_sarpras`;
DROP TABLE IF EXISTS `pengajuan`;
DROP TABLE IF EXISTS `prasarana`;
DROP TABLE IF EXISTS `sarana`;
DROP TABLE IF EXISTS `jenis_prasarana`;
DROP TABLE IF EXISTS `jenis_sarana`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `sekolah`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Tabel: sekolah
-- ---------------------------------------------------------------------
CREATE TABLE `sekolah` (
    `id_sekolah`    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `npsn`          VARCHAR(20)  NOT NULL,
    `nama_sekolah`  VARCHAR(150) NOT NULL,
    `jenjang`       ENUM('PAUD','SD','SMP') NOT NULL,
    `status`        ENUM('Negeri','Swasta') NOT NULL DEFAULT 'Negeri',
    `alamat`        VARCHAR(255) NULL,
    `kecamatan`     VARCHAR(100) NULL,
    `kabupaten`     VARCHAR(100) NOT NULL DEFAULT 'Langkat',
    `provinsi`      VARCHAR(100) NOT NULL DEFAULT 'Sumatera Utara',
    `latitude`      DECIMAL(10,7) NULL,
    `longitude`     DECIMAL(10,7) NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sekolah`),
    UNIQUE KEY `sekolah_npsn_unique` (`npsn`),
    KEY `sekolah_jenjang_idx` (`jenjang`),
    KEY `sekolah_kecamatan_idx` (`kecamatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: users
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id_user`     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama`        VARCHAR(100) NOT NULL,
    `username`    VARCHAR(50)  NOT NULL,
    `email`       VARCHAR(120) NULL,
    `password`    VARCHAR(255) NOT NULL,
    `role`        ENUM('operator','admin_utama','admin_paud','admin_sd','admin_smp','kepala_dinas') NOT NULL,
    `id_sekolah`  BIGINT UNSIGNED NULL,
    `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_user`),
    UNIQUE KEY `users_username_unique` (`username`),
    KEY `users_role_idx` (`role`),
    KEY `users_sekolah_fk` (`id_sekolah`),
    CONSTRAINT `users_sekolah_fk` FOREIGN KEY (`id_sekolah`)
        REFERENCES `sekolah`(`id_sekolah`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: jenis_sarana
-- ---------------------------------------------------------------------
CREATE TABLE `jenis_sarana` (
    `id_jenis_sarana` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_jenis`      VARCHAR(100) NOT NULL,
    `keterangan`      VARCHAR(255) NULL,
    `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_jenis_sarana`),
    UNIQUE KEY `jenis_sarana_nama_unique` (`nama_jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: jenis_prasarana
-- ---------------------------------------------------------------------
CREATE TABLE `jenis_prasarana` (
    `id_jenis_prasarana` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_jenis`         VARCHAR(100) NOT NULL,
    `keterangan`         VARCHAR(255) NULL,
    `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_jenis_prasarana`),
    UNIQUE KEY `jenis_prasarana_nama_unique` (`nama_jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: sarana
-- ---------------------------------------------------------------------
CREATE TABLE `sarana` (
    `id_sarana`       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_sekolah`      BIGINT UNSIGNED NOT NULL,
    `id_jenis_sarana` BIGINT UNSIGNED NOT NULL,
    `nama_barang`     VARCHAR(150) NOT NULL,
    `jumlah`          INT UNSIGNED NOT NULL DEFAULT 1,
    `kondisi`         ENUM('baik','rusak_ringan','rusak_sedang','rusak_berat') NOT NULL DEFAULT 'baik',
    `persentase`      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `foto`            VARCHAR(255) NULL,
    `keterangan`      TEXT NULL,
    `verified_at`     TIMESTAMP NULL,
    `verified_by`     BIGINT UNSIGNED NULL,
    `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sarana`),
    KEY `sarana_sekolah_idx` (`id_sekolah`),
    KEY `sarana_jenis_idx` (`id_jenis_sarana`),
    KEY `sarana_kondisi_idx` (`kondisi`),
    CONSTRAINT `sarana_sekolah_fk` FOREIGN KEY (`id_sekolah`)
        REFERENCES `sekolah`(`id_sekolah`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `sarana_jenis_fk` FOREIGN KEY (`id_jenis_sarana`)
        REFERENCES `jenis_sarana`(`id_jenis_sarana`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `sarana_verified_by_fk` FOREIGN KEY (`verified_by`)
        REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: prasarana
-- ---------------------------------------------------------------------
CREATE TABLE `prasarana` (
    `id_prasarana`       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_sekolah`         BIGINT UNSIGNED NOT NULL,
    `id_jenis_prasarana` BIGINT UNSIGNED NOT NULL,
    `nama_prasarana`     VARCHAR(150) NOT NULL,
    `luas`               DECIMAL(10,2) NULL,
    `kondisi`            ENUM('baik','rusak_ringan','rusak_sedang','rusak_berat') NOT NULL DEFAULT 'baik',
    `persentase`         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `foto`               VARCHAR(255) NULL,
    `keterangan`         TEXT NULL,
    `verified_at`        TIMESTAMP NULL,
    `verified_by`        BIGINT UNSIGNED NULL,
    `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_prasarana`),
    KEY `prasarana_sekolah_idx` (`id_sekolah`),
    KEY `prasarana_jenis_idx` (`id_jenis_prasarana`),
    KEY `prasarana_kondisi_idx` (`kondisi`),
    CONSTRAINT `prasarana_sekolah_fk` FOREIGN KEY (`id_sekolah`)
        REFERENCES `sekolah`(`id_sekolah`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `prasarana_jenis_fk` FOREIGN KEY (`id_jenis_prasarana`)
        REFERENCES `jenis_prasarana`(`id_jenis_prasarana`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `prasarana_verified_by_fk` FOREIGN KEY (`verified_by`)
        REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: pengajuan
-- ---------------------------------------------------------------------
CREATE TABLE `pengajuan` (
    `id_pengajuan`     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_sekolah`       BIGINT UNSIGNED NOT NULL,
    `id_user`          BIGINT UNSIGNED NOT NULL,
    `target_type`      ENUM('sarana','prasarana') NOT NULL,
    `target_id`        BIGINT UNSIGNED NOT NULL,
    `judul`            VARCHAR(150) NOT NULL,
    `deskripsi`        TEXT NULL,
    `status`           TINYINT NOT NULL DEFAULT 0
        COMMENT '0=Draft, 1=Diajukan, 2=Verified Admin Utama, 3=Disetujui Pimpinan, 4=Ditolak',
    `verified_by`      BIGINT UNSIGNED NULL,
    `verified_at`      TIMESTAMP NULL,
    `approved_by`      BIGINT UNSIGNED NULL,
    `approved_at`      TIMESTAMP NULL,
    `rejected_by`      BIGINT UNSIGNED NULL,
    `rejected_at`      TIMESTAMP NULL,
    `catatan`          TEXT NULL,
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pengajuan`),
    KEY `pengajuan_sekolah_idx` (`id_sekolah`),
    KEY `pengajuan_user_idx` (`id_user`),
    KEY `pengajuan_status_idx` (`status`),
    KEY `pengajuan_target_idx` (`target_type`, `target_id`),
    CONSTRAINT `pengajuan_sekolah_fk` FOREIGN KEY (`id_sekolah`)
        REFERENCES `sekolah`(`id_sekolah`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `pengajuan_user_fk` FOREIGN KEY (`id_user`)
        REFERENCES `users`(`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `pengajuan_verified_by_fk` FOREIGN KEY (`verified_by`)
        REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `pengajuan_approved_by_fk` FOREIGN KEY (`approved_by`)
        REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `pengajuan_rejected_by_fk` FOREIGN KEY (`rejected_by`)
        REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: foto_sarpras (galeri foto tambahan, opsional)
-- ---------------------------------------------------------------------
CREATE TABLE `foto_sarpras` (
    `id_foto`     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `target_type` ENUM('sarana','prasarana','pengajuan') NOT NULL,
    `target_id`   BIGINT UNSIGNED NOT NULL,
    `filename`    VARCHAR(255) NOT NULL,
    `keterangan`  VARCHAR(255) NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_foto`),
    KEY `foto_target_idx` (`target_type`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: log_aktivitas
-- ---------------------------------------------------------------------
CREATE TABLE `log_aktivitas` (
    `id_log`      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_user`     BIGINT UNSIGNED NULL,
    `aksi`        VARCHAR(50)  NOT NULL,
    `deskripsi`   VARCHAR(500) NULL,
    `ip_address`  VARCHAR(64)  NULL,
    `user_agent`  VARCHAR(255) NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_log`),
    KEY `log_user_idx` (`id_user`),
    KEY `log_created_idx` (`created_at`),
    CONSTRAINT `log_user_fk` FOREIGN KEY (`id_user`)
        REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
