# Database MVP Akademik E-Posyandu

Folder ini berisi skema dan data tiruan untuk tahap **MVP akademik**. Tidak ada data anak, ibu, wali, NIK, nomor telepon, atau alamat nyata di dalam seed.

## Isi folder

- `schema.sql` — membuat database `e_posyandu_mvp` dan tabel utama.
- `seed_demo.sql` — mengisi akun, Posyandu, balita, timbangan, hasil demo, persetujuan sintetis, dan audit log.
- `migrations/20261217_add_users_jabatan.sql` — menambahkan jabatan pengguna pada database yang sudah ada dan menetapkan akun demo `titik` sebagai ketua.
- `who_anthro_2006.csv` — LMS WHO 2006 dan SD-curve untuk tiga indikator antropometri.
- `reset_demo.sql` — menghapus seluruh isi database MVP dan digunakan sebelum memuat ulang seed.

## Cara import di XAMPP/phpMyAdmin

1. Start **Apache** dan **MySQL** dari XAMPP.
2. Buka `http://localhost/phpmyadmin`.
3. Import `database/schema.sql`.
4. Jalankan `database/migrations/20261217_add_users_jabatan.sql` pada database `e_posyandu_mvp`. Migration aman dijalankan jika kolom sudah ada.
5. Import `database/seed_demo.sql`.
5. Jalankan query verifikasi berikut:

```sql
USE e_posyandu_mvp;

SELECT * FROM v_demo_timbangan ORDER BY kode_balita;

SELECT username, role, jabatan, is_active
FROM users
ORDER BY id_user;

SELECT status_stunting, COUNT(*) AS jumlah
FROM hasil_antropometri
GROUP BY status_stunting;
```

## Akun demo

| Username | Password | Role / jabatan |
|---|---|---|
| `tilarsih` | `Tilarsih123!` | kader · anggota |
| `titik` | `Titik123!` | kader · ketua |
| `eka` | `Eka123!` | kader · anggota |
| `isroh` | `Isroh123!` | kader · anggota |
| `bidan.tri` | `BidanTri123!` | bidan · anggota |

Password di atas hanya untuk demo lokal. Jangan menggunakan kredensial ini di server publik.

## Catatan penting tentang stunting

Pengukuran baru memakai LMS Standar Pertumbuhan Anak WHO 2006 untuk TB/U, BB/U, dan BB/TB. Dataset CSV diringkas dari tabel XLSX resmi WHO:

- [Length/height-for-age](https://www.who.int/tools/child-growth-standards/standards/length-height-for-age)
- [Weight-for-age](https://www.who.int/tools/child-growth-standards/standards/weight-for-age)
- [Weight-for-length/height](https://www.who.int/tools/child-growth-standards/standards/weight-for-length-height)

Tabel referensi menggunakan parameter LMS dan SD -3/-2/+2/+3 WHO untuk menghitung z-score, termasuk ekstrapolasi ekor sesuai kurva tabel. Perhitungan adalah skrining, bukan diagnosis klinis. Validasi tenaga kesehatan tetap diperlukan sebelum penggunaan klinis.

Ambang klasifikasi antropometri mengacu pada [Permenkes No. 2 Tahun 2020 tentang Standar Antropometri Anak](https://peraturan.go.id/id/permenkes-no-2-tahun-2020), berstatus berlaku saat verifikasi.

Katalog demo berisi enam baris: HB-0 (0-7 hari), BCG + Polio 1 (1 bulan), DPT/HB 1 + Polio 2 (2 bulan), DPT/HB 2 + Polio 3 (3 bulan), DPT/HB 3 + Polio 4 (4 bulan), dan Campak (9 bulan), sesuai daftar yang diminta. Rentang pada katalog ini bukan pengganti jadwal dosis resmi. Jadwal imunisasi per balita menyimpan jenis, usia target, dan tanggal pilihan; sebelum digunakan untuk pelayanan, verifikasi rentang usia terhadap pedoman Kemenkes dan kebijakan wilayah terkini.

## Aturan selama pengembangan

- Gunakan hanya data sintetis.
- Jangan memasukkan NIK, telepon, alamat, atau data individu nyata.
- Jangan menyimpan password plaintext.
- Gunakan prepared statement pada PHP.
- Hitung umur di server dari `tgl_lahir` dan `tgl_periksa`.
- Verifikasi `id_balita` terhadap Posyandu pengguna.
- Jangan menghapus riwayat pengukuran dengan cascade.
- Jalankan `reset_demo.sql` hanya pada database demo.

## Melewati tahap produksi

Sebelum memakai data nyata:

1. Validasi algoritma dan reference vector WHO dengan tenaga kesehatan.
2. Verifikasi dan tinjau berkala jadwal imunisasi Kemenkes/wilayah.
3. Tambahkan kontrol akses, persetujuan wali, retention, backup, monitoring, dan UAT.
4. Hapus atau arsipkan seluruh data sintetis sebelum migrasi.
5. Gunakan migration terpisah; jangan mengedit langsung database produksi.
