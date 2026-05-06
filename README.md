# SIPANDU CERDAS

**Sistem Pembangunan Terpadu & Digital — Sarana Pendidikan**
Dinas Pendidikan Kabupaten Langkat

Aplikasi web berbasis PHP Native untuk **pendataan, monitoring, dan pengajuan perbaikan sarana & prasarana sekolah** dari jenjang PAUD, SD, dan SMP.

---

## Fitur Utama

- Multi-role: **Operator Sekolah, Admin Dinas Utama, Admin Pimpinan PAUD/SD/SMP, Kepala Dinas**
- Master data: Sekolah, User, Jenis Sarana, Jenis Prasarana
- Data Sarana & Prasarana dengan upload foto kondisi
- Persentase kerusakan otomatis berdasarkan kondisi (Baik 0%, Rusak Ringan 30%, Rusak Sedang 60%, Rusak Berat 90%)
- Workflow pengajuan perbaikan 4-level: Operator → Admin Utama → Admin Pimpinan → Kepala Dinas
- Dashboard interaktif (Chart.js) dengan **Top 10 prioritas** sarana & prasarana
- Import sarana dari Excel (PhpSpreadsheet)
- Export laporan ke Excel (sarana, prasarana, pengajuan, prioritas)
- Log aktivitas user
- Pencarian, filter kecamatan/jenjang, pagination via DataTables
- RBAC, CSRF protection, password bcrypt, prepared statements

---

## Tech Stack

| Layer        | Tools                                              |
|--------------|----------------------------------------------------|
| Backend      | PHP 8.x (Native)                                   |
| Database     | MySQL 8.x / MariaDB 10.x                           |
| Frontend     | Bootstrap 5.3, Bootstrap Icons, jQuery             |
| Charts       | Chart.js 4                                         |
| DataTable    | DataTables 1.13                                    |
| Excel        | PhpSpreadsheet (`phpoffice/phpspreadsheet`)        |
| Web Server   | Apache (XAMPP/cPanel) atau PHP built-in server     |

---

## Instalasi

### 1. Clone repo

```bash
git clone https://github.com/azzrapernanda19-hub/sipandu-cerdas.git
cd sipandu-cerdas
```

### 2. Install dependency

```bash
composer install
```

### 3. Setup database

Buat database MySQL bernama `sipandu_cerdas` lalu import:

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p sipandu_cerdas < database/seed.sql
```

Atau melalui phpMyAdmin: import kedua file SQL berurutan.

### 4. Konfigurasi environment

```bash
cp .env.example .env
```

Edit `.env` sesuaikan kredensial database:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sipandu_cerdas
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://localhost:8000
```

### 5. Jalankan

**XAMPP / Apache:**
- Pindahkan folder ini ke `htdocs/` lalu akses `http://localhost/sipandu-cerdas`

**PHP built-in server (untuk development):**
```bash
php -S localhost:8000
```
Buka http://localhost:8000

---

## Akun Demo

Semua akun demo memakai password **`password123`**.

| Role                      | Username           | Akses                                    |
|---------------------------|--------------------|------------------------------------------|
| Kepala Dinas              | `kepala`           | Lihat semua data (read-only)             |
| Admin Dinas Utama         | `admin`            | Penuh: master data, verifikasi, import   |
| Admin Pimpinan PAUD       | `pimpinan_paud`    | Lihat & setujui pengajuan jenjang PAUD   |
| Admin Pimpinan SD         | `pimpinan_sd`      | Lihat & setujui pengajuan jenjang SD     |
| Admin Pimpinan SMP        | `pimpinan_smp`     | Lihat & setujui pengajuan jenjang SMP    |
| Operator Sekolah (SD)     | `op_sdn1stabat`    | Hanya SDN 1 Stabat                       |
| Operator Sekolah (SMP)    | `op_smpn3stabat`   | Hanya SMPN 3 Stabat                      |
| Operator Sekolah (PAUD)   | `op_paudth`        | Hanya PAUD Tunas Harapan                 |

---

## Struktur Folder

```
sipandu-cerdas/
├── auth/                  # login.php, logout.php
├── dashboard/             # halaman dashboard utama
├── modules/
│   ├── sekolah/           # CRUD sekolah
│   ├── user/              # User management
│   ├── jenis_sarana/      # Master jenis sarana
│   ├── jenis_prasarana/   # Master jenis prasarana
│   ├── sarana/            # CRUD sarana + import Excel
│   ├── prasarana/         # CRUD prasarana
│   ├── pengajuan/         # Workflow pengajuan perbaikan
│   ├── laporan/           # Export Excel
│   └── log_aktivitas/     # Log user
├── core/                  # Database, Auth, Csrf, Validator, Upload, Logger, helpers
├── config/                # database.php, app.php
├── views/                 # Layout & partials
├── assets/                # css, js, img, uploads
├── database/              # schema.sql, seed.sql
├── storage/               # backups, logs
├── bootstrap.php          # Bootstrap aplikasi
├── index.php              # Entry point + redirect
└── composer.json
```

---

## Workflow Pengajuan

```
Operator Sekolah         (Status 0=Draft, 1=Diajukan)
        ↓
Admin Dinas Utama        (verifikasi → Status 2, atau tolak → 4)
        ↓
Admin Pimpinan jenjang   (setujui → Status 3, atau tolak → 4)
        ↓
Kepala Dinas             (monitoring read-only)
```

Persyaratan: tombol **Ajukan Perbaikan** baru aktif jika persentase kerusakan ≥ **30%**.

---

## Mapping Kondisi Sarpras

| Kondisi      | Persentase |
|--------------|-----------:|
| Baik         |   0%       |
| Rusak Ringan |  30%       |
| Rusak Sedang |  60%       |
| Rusak Berat  |  90%       |

Sistem menghitung persentase kerusakan secara otomatis ketika operator memilih kondisi.

---

## Format Import Excel (Sarana)

Header baris pertama:

| NPSN | Sekolah | Jenis Sarpras | Nama Sarpras | Jumlah | Kondisi |

- **NPSN** harus sudah terdaftar di tabel `sekolah`
- **Jenis Sarpras** akan auto-create jika belum ada
- **Kondisi** menerima nilai: `Baik`, `Rusak Ringan`, `Rusak Sedang`, `Rusak Berat`

---

## Keamanan

- Password di-hash dengan **bcrypt** (`password_hash`)
- Semua query memakai **prepared statements** (PDO) untuk anti SQL injection
- **CSRF token** otomatis untuk semua POST/PUT/DELETE
- **Session cookie** httpOnly + SameSite=Lax + secure (jika HTTPS)
- **RBAC** (Role-Based Access Control) di tiap modul
- Output di-escape via `e()` helper (htmlspecialchars)

---

## Lisensi

MIT
