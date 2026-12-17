# E-Posyandu MVP Akademik

Aplikasi web-mobile berbasis PHP Native, MySQL/MariaDB, CSS responsif, dan PWA untuk tahap **MVP akademik**.

> **Penting:** proyek ini menggunakan data sintetis/demo. Jangan memasukkan NIK, nomor telepon, alamat, atau data pribadi anak/wali nyata.

## Fitur yang sudah tersedia

- Login kader/bidan berbasis session dengan pembatasan menu dan route per peran.
- Kelola akun kader/bidan untuk kader berjabatan ketua; jabatan ketua/anggota disimpan di database dan session.
- Password disimpan sebagai hash bcrypt (`password_hash`).
- Prepared statement PDO untuk query akun.
- Regenerasi session ID setelah login.
- CSRF token pada login, logout, dan seluruh operasi POST yang mengubah data (balita, timbangan, imunisasi, kelola akun, dan analisis antropometri).
- Session cookie `HttpOnly`, `SameSite=Lax`, dan opsi `Secure` untuk HTTPS.
- Rate limit login sederhana per session untuk demo.
- Dashboard terlindungi dengan pemeriksaan session.
- CRUD data balita: daftar, pencarian, tambah, edit, detail, dan arsip soft delete.
- Input timbangan kader dengan perhitungan usia server-side dan skrining LMS WHO 2006 (TB/U, BB/U, BB/TB).
- Panel analisis otomatis saat input pengukuran, dengan status utama BB/TB, indeks pendukung BB/U dan TB/U, median acuan, serta ambang berat badan menurut tinggi/panjang dan jenis kelamin.
- Katalog jenis imunisasi dan jadwal per balita dengan usia target pilihan serta tanggal kalender.
- Laporan bulanan pengukuran dan rekap jadwal imunisasi per balita, termasuk tampilan cetak dan ekspor CSV.
- PWA installable dengan halaman offline khusus informasi gizi/MPASI.
- Service Worker hanya meng-cache aset publik; halaman PHP/API tidak di-cache.
- Validasi server-side, prepared statement, CSRF, RBAC, dan audit log untuk perubahan data.
- Kader dapat melihat katalog jenis imunisasi dan memakai modul operasional; hanya bidan yang dapat menambah jenis imunisasi. Bidan juga dapat mengelola balita, jadwal imunisasi, dan laporan.
- Menu Kelola Akun hanya tampil dan dapat diakses oleh kader ketua. Akun demo `titik` menjadi ketua awal; kader anggota dan bidan tidak memiliki akses.
- Tampilan responsif untuk desktop dan ponsel.
- Database, seed, reset, dan dokumentasi pada folder `database/`.

## Menjalankan di XAMPP

### 1. Start service

1. Start **Apache** dan **MySQL** dari XAMPP.
2. Pastikan database sudah diimpor.

### 2. Import database

melalui phpMyAdmin:

1. Import `database/schema.sql`.
2. Import `database/seed_demo.sql`.
3. Jangan mengimpor `reset_demo.sql` kecuali ingin menghapus data demo.

### 3. Akses aplikasi

Jika project berada di `htdocs`, buka:

```text
http://localhost/nama-folder/login.php
```

Disarankan mengatur document root Apache langsung ke folder project. File `.htaccess` juga memblokir akses web ke `config`, `includes`, `partials`, `database`, `docs`, `tests`, dan metadata Git.

Untuk XAMPP tanpa mengubah document root, project dapat diakses melalui junction:

```text
C:\xampp\htdocs\eposyandu -> D:\Blueprint E-posyandu
```

URL lokal:

```text
http://localhost/eposyandu/login.php
```

## Konfigurasi database

Secara default, `config/database.php` menggunakan konfigurasi XAMPP lokal:

```text
host:     127.0.0.1
port:     3306
database: e_posyandu_mvp
user:     root
password: kosong
```

Untuk environment lain, set variabel lingkungan berikut:

```text
DB_HOST
DB_PORT
DB_NAME
DB_USER
DB_PASSWORD
SESSION_SECURE=true   # hanya saat memakai HTTPS
APP_DEBUG=false
```

Jika shared hosting tidak menyediakan environment variable, buat file `config/database.local.php` (sudah diabaikan Git) yang mengembalikan array konfigurasi:

```php
<?php
return [
    'DB_HOST'     => 'localhost',
    'DB_PORT'     => '3306',
    'DB_NAME'     => 'nama_database',
    'DB_USER'     => 'nama_user',
    'DB_PASSWORD' => 'password_database',
];
```

Variabel lingkungan tetap diutamakan jika keduanya diisi. Jangan menyimpan kredensial production di dalam file yang di-commit atau di repository.

## Akun demo

| Username | Password | Role / jabatan |
|---|---|---|
| `tilarsih` | `Tilarsih123!` | kader · anggota |
| `titik` | `Titik123!` | kader · ketua |
| `eka` | `Eka123!` | kader · anggota |
| `isroh` | `Isroh123!` | kader · anggota |
| `bidan.tri` | `BidanTri123!` | bidan · anggota |

## Skrining pertumbuhan

Perhitungan memakai LMS dan tabel referensi WHO Child Growth Standards 2006 untuk panjang/tinggi-untuk-usia, berat-untuk-usia, serta berat-untuk-panjang/tinggi. Panel input menampilkan status BB/TB, nilai median dan ambang berat menurut panjang/tinggi serta jenis kelamin; BB/U dan TB/U hanya informasi pendukung. Untuk mempertahankan empat label yang diminta pada panel, nilai BB/TB di atas +1 SD diringkas sebagai risiko gizi lebih, sementara ambang +2 dan +3 SD tetap ditampilkan. Dataset ringkas tersedia di `database/who_anthro_2006.csv`; sumber dan indikatornya dicantumkan di `database/README.md`.

Hasil adalah skrining, **bukan diagnosis klinis**. Perlu validasi perhitungan dan tindak lanjut oleh tenaga kesehatan sebelum penggunaan klinis.

## Jadwal imunisasi

Pilih balita, jenis imunisasi, usia target dari katalog, dan tanggal jadwal melalui kalender. Jadwal ditampilkan per balita dan masuk ke rekap laporan sesuai bulan tanggal jadwal. Rentang usia katalog tetap perlu diverifikasi tenaga kesehatan sebelum dipakai untuk pelayanan.

## Laporan imunisasi

Laporan bulanan merangkum jadwal imunisasi balita pada bulan terpilih. Rekap tersedia pada halaman laporan, cetak, dan ekspor CSV.

## PWA dan offline

- `manifest.json` mengaktifkan instalasi PWA.
- `sw.js` menyimpan halaman `./offline.html`, panduan `./modules/gizi/index.html`, CSS, JavaScript, dan ikon.
- Halaman PHP, API, session, dan data balita tidak masuk cache.
- Naikkan `CACHE_NAME` di `sw.js` setiap kali aset PWA berubah.
- Service Worker hanya berjalan pada HTTPS atau `localhost`.
- Fitur offline yang tersedia adalah **baca panduan gizi**, bukan input data klinis.

## Struktur Ringkas

```text
config/
  database.php       # koneksi PDO
  session.php        # konfigurasi session
includes/
  bootstrap.php      # bootstrap aplikasi
  functions.php      # helper output/flash/url
  auth.php           # login, CSRF, authorization
  children.php       # validasi dan operasi domain balita
  assessment.php     # usia, WHO LMS, dan klasifikasi skrining
  reports.php        # query laporan bulanan dan imunisasi
partials/
  header.php
  footer.php
database/
  .htaccess
  README.md          # sumber dan cakupan data WHO
  schema.sql
  seed_demo.sql
  reset_demo.sql
  who_anthro_2006.csv # dataset LMS WHO 2006
  migrations/
    20261217_add_users_jabatan.sql
modules/balita/
  index.php          # daftar, pencarian, filter
  form.php           # tambah/edit
  simpan.php         # endpoint POST create/update
  detail.php         # detail dan riwayat
  hapus.php          # arsip soft delete
modules/timbangan/
  index.php          # riwayat timbangan
  form.php           # input pengukuran
  simpan.php         # validasi, simpan, skrining WHO
modules/imunisasi/
  jenis.php          # katalog jenis imunisasi
  jadwal.php         # jadwal imunisasi per balita
modules/laporan/
  index.php          # laporan bulanan dan rekap imunisasi
  cetak.php          # tampilan cetak/PDF dari browser
  ekspor.php         # ekspor CSV aman
modules/users/
  index.php          # kelola akun kader/bidan khusus ketua kader
modules/gizi/
  index.html         # panduan MPASI offline
assets/js/app.js       # tombol cetak dan registrasi Service Worker
assets/images/         # ikon PWA
assets/css/style-v2.css
tests/
  validate_mvp.php   # validasi database/seed
  test_assessment.php # tes domain perhitungan WHO
  test_user_authorization.php # tes akses kelola akun berdasarkan role/jabatan
  README.md          # test plan
docs/
  DEPLOYMENT.md
  PRODUCTION_CHECKLIST.md
manifest.json
sw.js
offline.html
login.php
index.php
logout.php
```

## Langkah berikutnya

1. Validasi perhitungan WHO dan alur tindak lanjut bersama tenaga kesehatan.
2. Isi jadwal dosis dari pedoman Kemenkes/wilayah terkini dan tinjau berkala.
3. Jalankan test plan, security review, dan UAT.
4. Siapkan backup, monitoring, staging, dan rollback.
