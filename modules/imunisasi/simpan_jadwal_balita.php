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
$childValue = request_string($_POST, 'id_balita', 12);
$typeValue = request_string($_POST, 'id_jenis_imunisasi', 8);
$ageValue = request_string($_POST, 'usia_target', 50);
$dateValue = request_string($_POST, 'tanggal_jadwal', 10);
$childId = ctype_digit($childValue) ? (int) $childValue : 0;
$typeId = ctype_digit($typeValue) ? (int) $typeValue : 0;
$child = find_child_for_user($childId);
$date = parse_iso_date($dateValue);
$today = parse_iso_date(today_iso());

if (!is_string($csrfValue) || !csrf_verify($csrfValue)
    || $child === null || (int) $child['is_active'] !== 1
    || $typeId < 1 || $ageValue === ''
    || $date === null || $today === null || $date < $today) {
    set_flash('error', 'Pilih balita, jenis, usia target, dan tanggal jadwal yang valid.');
    redirect(app_url('modules/imunisasi/jadwal.php'));
}

try {
    $typeStatement = db()->prepare(
        'SELECT id_jenis_imunisasi, keterangan
         FROM jenis_imunisasi
         WHERE id_jenis_imunisasi = :id AND is_active = 1
         LIMIT 1'
    );
    $typeStatement->execute(['id' => $typeId]);
    $type = $typeStatement->fetch();
    $targetAge = is_array($type) ? trim((string) ($type['keterangan'] ?? '')) : '';

    if ($targetAge === '' || !hash_equals($targetAge, $ageValue)) {
        set_flash('error', 'Usia target tidak sesuai dengan jenis imunisasi yang dipilih.');
        redirect(app_url('modules/imunisasi/jadwal.php?id_balita=' . $childId));
    }

    $save = db()->prepare(
        'INSERT INTO jadwal_imunisasi_balita
            (id_balita, id_jenis_imunisasi, usia_target, tanggal_jadwal, created_by_user_id)
         VALUES (:balita, :jenis, :usia, :tanggal, :user)
         ON DUPLICATE KEY UPDATE
            usia_target = VALUES(usia_target),
            tanggal_jadwal = VALUES(tanggal_jadwal),
            created_by_user_id = VALUES(created_by_user_id)'
    );
    $save->execute([
        'balita' => $childId,
        'jenis' => $typeId,
        'usia' => $targetAge,
        'tanggal' => $dateValue,
        'user' => current_user_id() ?: null,
    ]);

    $savedId = db()->prepare(
        'SELECT id_jadwal_balita
         FROM jadwal_imunisasi_balita
         WHERE id_balita = :balita AND id_jenis_imunisasi = :jenis'
    );
    $savedId->execute(['balita' => $childId, 'jenis' => $typeId]);
    $appointmentId = (int) $savedId->fetchColumn();
    write_audit('save', 'jadwal_imunisasi_balita', $appointmentId, 'Jadwal imunisasi balita disimpan.');
    set_flash('success', 'Jadwal imunisasi balita berhasil disimpan.');
} catch (PDOException $exception) {
    error_log('Gagal menyimpan jadwal imunisasi balita: ' . $exception->getMessage());
    set_flash('error', 'Jadwal imunisasi tidak tersimpan. Periksa kembali data balita dan jenis imunisasi.');
}

redirect(app_url('modules/imunisasi/jadwal.php?id_balita=' . $childId));
