<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$checks = [];
$addCheck = static function (string $name, bool $passed, string $detail = '') use (&$checks): void {
    $checks[] = [
        'name'   => $name,
        'passed' => $passed,
        'detail' => $detail,
    ];
};

try {
    $database = db()->query('SELECT DATABASE() AS nama')->fetch();
    $addCheck('Koneksi database', is_array($database), (string) ($database['nama'] ?? ''));

    $row = db()->query(
        'SELECT
            (SELECT COUNT(*) FROM posyandu WHERE is_active = 1) AS posyandu,
            (SELECT COUNT(*) FROM users WHERE is_active = 1) AS users,
            (SELECT COUNT(*) FROM data_balita WHERE is_active = 1) AS balita,
            (SELECT COUNT(*) FROM timbangan_bulanan WHERE deleted_at IS NULL) AS timbangan,
            (SELECT COUNT(*) FROM hasil_antropometri) AS hasil'
    )->fetch() ?: [];
    $addCheck('Seed minimal tersedia', (int) ($row['posyandu'] ?? 0) >= 1, json_encode($row, JSON_UNESCAPED_UNICODE));
    $addCheck('Balita sintetis tersedia', (int) ($row['balita'] ?? 0) >= 8, 'minimal 8 data demo');

    $jabatanColumn = (int) db()->query(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'users'
           AND column_name = 'jabatan'"
    )->fetchColumn();
    $addCheck('Kolom jabatan pengguna tersedia', $jabatanColumn === 1);

    $initialChair = db()->query(
        "SELECT COUNT(*) FROM users
         WHERE username = 'titik' AND role = 'kader'
           AND jabatan = 'ketua' AND is_active = 1"
    )->fetchColumn();
    $addCheck('Akun demo ketua tersedia', (int) $initialChair === 1, 'titik');

    $hashCount = (int) db()->query(
        'SELECT COUNT(*) FROM users WHERE password_hash LIKE \'$2y$%\' OR password_hash LIKE \'$2b$%\''
    )->fetchColumn();
    $addCheck('Password tersimpan sebagai hash', $hashCount >= 2, $hashCount . ' akun terverifikasi');

    $standard = db()->query(
        "SELECT COUNT(*) FROM standar_antropometri
         WHERE kode_standar IN ('WHO-2006-LMS', 'WHO-LHFA')
           AND versi_standar = '2006' AND is_demo = 0"
    )->fetchColumn();
    $addCheck('Standar WHO tersedia', (int) $standard >= 1);

    $immunizationTypes = (int) db()->query(
        'SELECT COUNT(*) FROM jenis_imunisasi WHERE is_active = 1'
    )->fetchColumn();
    $expectedImmunizationRows = (int) db()->query(
        "SELECT COUNT(*) FROM jenis_imunisasi
         WHERE is_active = 1 AND (
            (kode_imunisasi = 'HB0' AND nama_imunisasi = 'Hepatitis B (HB-0)' AND keterangan = '0-7 hari')
            OR (kode_imunisasi = 'BCG_POLIO1' AND nama_imunisasi = 'BCG + Polio 1' AND keterangan = '1 bulan')
            OR (kode_imunisasi = 'DPT_HB1_POLIO2' AND nama_imunisasi = 'DPT/HB 1 + Polio 2' AND keterangan = '2 bulan')
            OR (kode_imunisasi = 'DPT_HB2_POLIO3' AND nama_imunisasi = 'DPT/HB 2 + Polio 3' AND keterangan = '3 bulan')
            OR (kode_imunisasi = 'DPT_HB3_POLIO4' AND nama_imunisasi = 'DPT/HB 3 + Polio 4' AND keterangan = '4 bulan')
            OR (kode_imunisasi = 'CAMPAK' AND nama_imunisasi = 'Campak' AND keterangan = '9 bulan')
         )"
    )->fetchColumn();
    $addCheck(
        'Katalog imunisasi sesuai daftar dan usia',
        $immunizationTypes === 6 && $expectedImmunizationRows === 6,
        $immunizationTypes . ' jenis aktif; ' . $expectedImmunizationRows . ' cocok'
    );
    $appointmentTable = (int) db()->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'jadwal_imunisasi_balita'"
    )->fetchColumn();
    $addCheck('Tabel jadwal imunisasi per balita tersedia', $appointmentTable === 1);

    $whoTable = __DIR__ . '/../database/who_anthro_2006.csv';
    $addCheck(
        'Tabel LMS WHO tersedia',
        is_file($whoTable) && filesize($whoTable) > 100000,
        is_file($whoTable) ? number_format((int) filesize($whoTable)) . ' bytes' : 'file tidak ditemukan'
    );

    $orphans = (int) db()->query(
        'SELECT COUNT(*)
         FROM hasil_antropometri h
         LEFT JOIN timbangan_bulanan t ON t.id_timbangan = h.id_timbangan
         WHERE t.id_timbangan IS NULL'
    )->fetchColumn();
    $addCheck('Hasil tidak memiliki measurement orphan', $orphans === 0, $orphans . ' orphan');

    $demoChildren = (int) db()->query(
        "SELECT COUNT(*) FROM data_balita WHERE kode_balita LIKE 'BALITA-DEMO-%'"
    )->fetchColumn();
    $addCheck('Kode balita contoh terdeteksi', $demoChildren >= 8, $demoChildren . ' kode demo');
} catch (Throwable $exception) {
    $addCheck('Eksekusi validasi', false, $exception->getMessage());
}

$failed = 0;
foreach ($checks as $check) {
    $status = $check['passed'] ? 'PASS' : 'FAIL';
    echo $status . ' - ' . $check['name'];

    if ($check['detail'] !== '') {
        echo ' (' . $check['detail'] . ')';
    }

    echo PHP_EOL;

    if (!$check['passed']) {
        $failed++;
    }
}

echo PHP_EOL . 'Total: ' . count($checks) . ' | Gagal: ' . $failed . PHP_EOL;
exit($failed === 0 ? 0 : 1);