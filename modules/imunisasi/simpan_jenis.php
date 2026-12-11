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
    redirect(app_url('modules/imunisasi/jenis.php'));
}

$code = strtoupper(request_string($_POST, 'kode_imunisasi', 30));
$name = request_string($_POST, 'nama_imunisasi', 100);
$ageRange = request_string($_POST, 'usia_pemberian', 255);
if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $code) || mb_strlen($name) < 2) {
    set_flash('error', 'Kode atau nama jenis imunisasi tidak valid.');
    redirect(app_url('modules/imunisasi/jenis.php'));
}

try {
    $statement = db()->prepare(
        'INSERT INTO jenis_imunisasi (kode_imunisasi, nama_imunisasi, keterangan)
         VALUES (:kode, :nama, :keterangan)'
    );
    $statement->execute([
        'kode' => $code,
        'nama' => $name,
        'keterangan' => $ageRange !== '' ? $ageRange : null,
    ]);
    write_audit('create', 'jenis_imunisasi', (int) db()->lastInsertId(), 'Jenis imunisasi ditambahkan.');
    set_flash('success', 'Jenis imunisasi berhasil ditambahkan.');
} catch (PDOException $exception) {
    error_log('Gagal menyimpan jenis imunisasi: ' . $exception->getMessage());
    set_flash('error', 'Jenis imunisasi tidak tersimpan. Periksa apakah kode sudah digunakan.');
}

redirect(app_url('modules/imunisasi/jenis.php'));
