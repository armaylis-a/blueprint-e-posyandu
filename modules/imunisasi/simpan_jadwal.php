<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require();
auth_require_role('kader', 'bidan');

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

$csrfValue = $_POST['csrf_token'] ?? null;
if (!is_string($csrfValue) || !csrf_verify($csrfValue)) {
    set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    redirect(app_url('modules/imunisasi/jadwal.php'));
}

$typeValue = request_string($_POST, 'id_jenis_imunisasi', 8);
$doseValue = request_string($_POST, 'nomor_dosis', 2);
$ageValue = request_string($_POST, 'umur_target_bulan', 2);
$source = request_string($_POST, 'sumber_rujukan', 255);
$notes = request_string($_POST, 'keterangan', 255);
if (!ctype_digit($typeValue) || !ctype_digit($doseValue) || !ctype_digit($ageValue)
    || (int) $doseValue < 1 || (int) $doseValue > 10 || (int) $ageValue > 60 || $source === '') {
    set_flash('error', 'Lengkapi jenis, dosis, usia target, dan sumber rujukan yang valid.');
    redirect(app_url('modules/imunisasi/jadwal.php'));
}

try {
    $statement = db()->prepare(
        'INSERT INTO jadwal_imunisasi
            (id_jenis_imunisasi, nomor_dosis, umur_target_bulan, keterangan, sumber_rujukan)
         VALUES (:jenis, :dosis, :umur, :keterangan, :sumber)'
    );
    $statement->execute([
        'jenis' => (int) $typeValue,
        'dosis' => (int) $doseValue,
        'umur' => (int) $ageValue,
        'keterangan' => $notes !== '' ? $notes : null,
        'sumber' => $source,
    ]);
    write_audit('create', 'jadwal_imunisasi', (int) db()->lastInsertId(), 'Jadwal imunisasi ditambahkan.');
    set_flash('success', 'Jadwal dosis berhasil ditambahkan.');
} catch (PDOException $exception) {
    error_log('Gagal menyimpan jadwal imunisasi: ' . $exception->getMessage());
    set_flash('error', 'Jadwal tidak tersimpan. Pastikan jenis imunisasi aktif dan nomor dosis belum dipakai.');
}

redirect(app_url('modules/imunisasi/jadwal.php'));
