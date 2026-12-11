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

$childValue = request_string($_POST, 'id_balita', 12);
$scheduleValue = request_string($_POST, 'id_jadwal_imunisasi', 8);
$dateValue = request_string($_POST, 'tanggal_pemberian', 10);
$csrfValue = $_POST['csrf_token'] ?? null;
$childId = ctype_digit($childValue) ? (int) $childValue : 0;
$scheduleId = ctype_digit($scheduleValue) ? (int) $scheduleValue : 0;
$child = find_child_for_user($childId);
$date = parse_iso_date($dateValue);
$today = parse_iso_date(today_iso());

if (!is_string($csrfValue) || !csrf_verify($csrfValue)
    || $child === null || (int) $child['is_active'] !== 1
    || $scheduleId < 1 || $date === null || $today === null
    || $date < new DateTimeImmutable((string) $child['tgl_lahir'])
    || $date > $today) {
    set_flash('error', 'Data imunisasi tidak valid. Periksa balita dan tanggal pemberian.');
    redirect(app_url('modules/imunisasi/jadwal.php'));
}

try {
    $scheduleCheck = db()->prepare(
        'SELECT id_jadwal_imunisasi FROM jadwal_imunisasi WHERE id_jadwal_imunisasi = :id AND is_active = 1'
    );
    $scheduleCheck->execute(['id' => $scheduleId]);
    if (!$scheduleCheck->fetch()) {
        set_flash('error', 'Jadwal imunisasi tidak ditemukan atau sudah tidak aktif.');
        redirect(app_url('modules/imunisasi/jadwal.php?id_balita=' . $childId));
    }

    $insert = db()->prepare(
        'INSERT INTO riwayat_imunisasi
            (id_balita, id_jadwal_imunisasi, tanggal_pemberian, created_by_user_id)
         VALUES (:balita, :jadwal, :tanggal, :user)'
    );
    $insert->execute([
        'balita' => $childId,
        'jadwal' => $scheduleId,
        'tanggal' => $dateValue,
        'user' => current_user_id() ?: null,
    ]);
    write_audit('create', 'riwayat_imunisasi', (int) db()->lastInsertId(), 'Pemberian imunisasi dicatat.');
    set_flash('success', 'Pemberian imunisasi berhasil dicatat.');
} catch (PDOException $exception) {
    error_log('Gagal mencatat imunisasi: ' . $exception->getMessage());
    set_flash('error', 'Riwayat tidak tersimpan. Dosis ini mungkin sudah pernah dicatat.');
}

redirect(app_url('modules/imunisasi/jadwal.php?id_balita=' . $childId));
