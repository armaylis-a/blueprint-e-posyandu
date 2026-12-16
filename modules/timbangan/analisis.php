<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function measurement_analysis_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    measurement_analysis_response(['message' => 'Metode tidak diizinkan.'], 405);
}

if (!auth_check()) {
    measurement_analysis_response(['message' => 'Sesi login berakhir. Silakan login kembali.'], 401);
}

$currentUser = auth_user();
if (($currentUser['role'] ?? '') !== 'kader') {
    measurement_analysis_response(['message' => 'Akses analisis tidak diizinkan.'], 403);
}

$csrfToken = $_POST['csrf_token'] ?? null;
if (!is_string($csrfToken) || !csrf_verify($csrfToken)) {
    measurement_analysis_response(['message' => 'Sesi formulir tidak valid. Muat ulang halaman.'], 403);
}

try {
    $validation = validate_measurement_payload($_POST);
    if ($validation['errors'] !== [] || $validation['child'] === null || $validation['assessment'] === null) {
        measurement_analysis_response([
            'message' => 'Lengkapi data balita, tanggal, berat, dan tinggi dengan benar.',
            'errors' => $validation['errors'],
        ], 422);
    }

    $ageDetails = calculate_age_details(
        (string) $validation['child']['tgl_lahir'],
        (string) $validation['data']['tgl_periksa']
    );
    if ($ageDetails === null) {
        measurement_analysis_response(['message' => 'Umur balita tidak dapat dihitung.'], 422);
    }

    $sex = (string) $validation['child']['jenis_kelamin'];
    $references = who_growth_reference_details(
        $sex,
        (int) $ageDetails['days'],
        (int) $ageDetails['whole_months'],
        (float) $validation['data']['tinggi_badan']
    );
    if ($references === null) {
        measurement_analysis_response([
            'message' => 'Nilai median WHO untuk umur dan jenis kelamin ini tidak tersedia.',
        ], 422);
    }

    $assessment = $validation['assessment'];
    $method = (string) $validation['data']['jenis_pengukuran'];
    $sexLabel = $sex === 'L' ? 'Laki-laki' : 'Perempuan';
    $weightForHeight = $references['bb_tb'];

    measurement_analysis_response([
        'age_months' => (int) $ageDetails['whole_months'],
        'sex_label' => $sexLabel,
        'measurement_method' => $method === 'panjang_baring' ? 'Panjang badan berbaring' : 'Tinggi badan berdiri',
        'height_cm' => (float) $validation['data']['tinggi_badan'],
        'bb_tb' => [
            'z_score' => $assessment['bb_tb_zscore'],
            'status' => who_indicator_label((string) $assessment['status_gizi']),
            'median_kg' => $weightForHeight['median_kg'] ?? null,
            'thresholds' => $weightForHeight['thresholds'] ?? [],
        ],
        'supporting' => [
            'bb_u' => [
                'z_score' => $assessment['bb_u_zscore'],
                'status' => who_indicator_label((string) $assessment['status_berat_badan']),
                'median_kg' => $references['bb_u_median_kg'],
            ],
            'tb_u' => [
                'z_score' => $assessment['tb_u_zscore'],
                'status' => who_indicator_label((string) $assessment['status_stunting']),
                'median_cm' => $references['tb_u_median_cm'],
            ],
        ],
        'out_of_reference_range' => $weightForHeight === null,
        'needs_review' => $assessment['perlu_tinjauan'] === 1,
    ]);
} catch (PDOException $exception) {
    error_log('Gagal menghitung analisis antropometri: ' . $exception->getMessage());
    measurement_analysis_response(['message' => 'Analisis tidak dapat dimuat. Periksa koneksi database.'], 500);
} catch (RuntimeException $exception) {
    error_log('Referensi antropometri tidak dapat dimuat: ' . $exception->getMessage());
    measurement_analysis_response(['message' => 'Tabel referensi WHO tidak dapat dimuat.'], 500);
}
