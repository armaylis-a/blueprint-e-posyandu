# Test Plan MVP Akademik

## Automated validation

Pada PowerShell, jalankan dari root project:

```powershell
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_NAME = 'e_posyandu_mvp'
$env:DB_USER = 'root'
$env:DB_PASSWORD = ''
& 'C:\xampp\php\php.exe' tests/validate_mvp.php
```

Script hanya memeriksa koneksi, seed demo, hash password, standar demo, dan integritas relasi. Hasil `PASS` berarti data demo siap untuk smoke test antarmuka.

Jalankan juga tes domain WHO yang tidak memerlukan database:

```powershell
& 'C:\xampp\php\php.exe' tests/test_assessment.php
```

Tes otorisasi menu dan halaman kelola akun:

```powershell
& 'C:\xampp\php\php.exe' tests/test_user_authorization.php
```

## Manual smoke test

| ID | Skenario | Expected |
|---|---|---|
| AUTH-01 | Login sebagai kader | Masuk ke dashboard kader |
| AUTH-01B | Login sebagai bidan | Masuk ke pengelolaan balita; menu hanya balita, imunisasi, laporan |
| AUTH-02 | Password salah | Pesan generik, tidak membuka dashboard |
| AUTH-03 | Membuka `index.php` tanpa session | Redirect ke login |
| AUTH-04 | Logout | Session berakhir, kembali ke login |
| AUTH-05 | Kirim form tanpa CSRF | Ditolak |
| AUTH-06 | Login sebagai akun selain kader/bidan atau tidak aktif | Ditolak; pilihan login hanya menampilkan akun kader/bidan aktif |
| AUTH-07 | Login sebagai kader ketua | Menu Kelola Akun tampil; halaman dapat dibuka |
| AUTH-08 | Login sebagai kader anggota atau bidan | Menu Kelola Akun tidak tampil; route kelola akun ditolak dengan HTTP 403 |
| AUTH-09 | Buat akun kader/bidan | Akun tersimpan dengan hash password, role, dan jabatan yang dipilih |
| AUTH-10 | Hapus akun sendiri atau ketua aktif terakhir | Ditolak untuk mencegah kehilangan akses ketua |
| BAL-01 | Tambah kode balita unik | Data tersimpan dan muncul di detail |
| BAL-02 | Tambah kode duplikat | Ditolak dengan pesan validasi |
| BAL-03 | Edit data | Perubahan tersimpan |
| BAL-04 | Arsipkan sebagai kader/bidan | `is_active=0`, riwayat tetap ada |
| RBAC-01 | Bidan membuka route timbangan langsung | Ditolak dengan HTTP 403 |
| TIM-01 | Input tanggal sebelum lahir | Ditolak |
| TIM-02 | Input tanggal masa depan | Ditolak |
| TIM-03 | Input usia di atas 60 bulan | Ditolak |
| TIM-04 | Input berat/tinggi valid sebagai kader | Z-score TB/U, BB/U, BB/TB tersimpan |
| TIM-05 | Input tanggal sama untuk balita yang sama | Ditolak |
| TIM-06 | Pengukuran memenuhi kriteria skrining | Status indikator dan flag tinjauan sesuai tabel WHO LMS |
| IMM-01 | Jadwalkan imunisasi untuk balita | Jenis dan usia sesuai katalog; tanggal tersimpan |
| IMM-02 | Pilih usia target dari dropdown | Usia target tersinkron dengan jenis imunisasi |
| RPT-01 | Laporan bulan dengan data | Ringkasan dan tabel sesuai periode |
| RPT-02 | Laporan bulan tanpa data | Empty state |
| RPT-03 | Halaman cetak | Layout print dan tombol browser print |
| RPT-04 | Laporan bulanan dengan jadwal imunisasi | Rekap per balita tampil di halaman, cetak, dan CSV |
| PWA-01 | Buka aplikasi sekali online | Service Worker terdaftar |
| PWA-02 | Buka panduan gizi offline | Konten tampil dari cache |
| PWA-03 | Buka halaman PHP offline | Data tidak diekspos, tampil fallback offline |

## Catatan

- Semua test wajib memakai data sintetis.
- WHO LMS 2006 telah digunakan untuk skrining, tetapi hasil belum divalidasi untuk pemakaian klinis.
- Rentang usia pada katalog imunisasi perlu diverifikasi terhadap pedoman Kemenkes/wilayah sebelum pelayanan.
- Sebelum production, jalankan backup restore drill dan security review.