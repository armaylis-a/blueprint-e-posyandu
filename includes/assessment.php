<?php

declare(strict_types=1);

/**
 * Utilitas usia dan skrining antropometri berdasarkan tabel LMS WHO 2006.
 * Hasilnya merupakan skrining, bukan diagnosis klinis.
 */
function calculate_age_details(string $birthDate, string $measureDate): ?array
{
    $birth = parse_iso_date($birthDate);
    $measurement = parse_iso_date($measureDate);

    if ($birth === null || $measurement === null || $measurement < $birth) {
        return null;
    }

    $difference = $birth->diff($measurement);
    $wholeMonths = ((int) $difference->y * 12) + (int) $difference->m;
    $days = (int) $difference->format('%a');
    $decimalMonths = round($days / 30.4375, 2);

    return [
        'whole_months'  => $wholeMonths,
        'decimal_months' => $decimalMonths,
        'days'           => $days,
    ];
}

function measurement_method_for_age(int $wholeMonths): string
{
    return $wholeMonths < 24 ? 'panjang_baring' : 'tinggi_berdiri';
}

function who_reference_tables(): array
{
    static $tables = null;
    if (is_array($tables)) {
        return $tables;
    }

    $path = __DIR__ . '/../database/who_anthro_2006.csv';
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException('Tabel referensi antropometri WHO tidak dapat dibuka.');
    }

    $header = fgetcsv($handle);
    if ($header !== ['indicator', 'sex', 'x', 'L', 'M', 'S', 'SD3neg', 'SD2neg', 'SD2', 'SD3']) {
        fclose($handle);
        throw new RuntimeException('Format tabel referensi antropometri WHO tidak valid.');
    }

    $tables = [];
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) !== 10) {
            continue;
        }
        [$indicator, $sex, $x, $l, $m, $s, $sd3neg, $sd2neg, $sd2, $sd3] = $row;
        $tables[$indicator][$sex][] = [
            'x' => (float) $x,
            'L' => (float) $l,
            'M' => (float) $m,
            'S' => (float) $s,
            'SD3neg' => (float) $sd3neg,
            'SD2neg' => (float) $sd2neg,
            'SD2' => (float) $sd2,
            'SD3' => (float) $sd3,
        ];
    }
    fclose($handle);

    return $tables;
}

function who_lms_at(string $indicator, string $sex, float $x): ?array
{
    $tables = who_reference_tables();
    $rows = $tables[$indicator][$sex] ?? [];
    $count = count($rows);
    if ($count === 0 || $x < $rows[0]['x'] || $x > $rows[$count - 1]['x']) {
        return null;
    }

    $low = 0;
    $high = $count - 1;
    while ($low <= $high) {
        $middle = intdiv($low + $high, 2);
        if ($rows[$middle]['x'] < $x) {
            $low = $middle + 1;
        } elseif ($rows[$middle]['x'] > $x) {
            $high = $middle - 1;
        } else {
            return $rows[$middle];
        }
    }

    $lower = $rows[$high];
    $upper = $rows[$low];
    $fraction = ($x - $lower['x']) / ($upper['x'] - $lower['x']);

    return [
        'x' => $x,
        'L' => $lower['L'] + ($upper['L'] - $lower['L']) * $fraction,
        'M' => $lower['M'] + ($upper['M'] - $lower['M']) * $fraction,
        'S' => $lower['S'] + ($upper['S'] - $lower['S']) * $fraction,
        'SD3neg' => $lower['SD3neg'] + ($upper['SD3neg'] - $lower['SD3neg']) * $fraction,
        'SD2neg' => $lower['SD2neg'] + ($upper['SD2neg'] - $lower['SD2neg']) * $fraction,
        'SD2' => $lower['SD2'] + ($upper['SD2'] - $lower['SD2']) * $fraction,
        'SD3' => $lower['SD3'] + ($upper['SD3'] - $lower['SD3']) * $fraction,
    ];
}

function who_lms_zscore(string $indicator, string $sex, float $x, float $measurement): ?float
{
    if ($measurement <= 0) {
        return null;
    }

    $lms = who_lms_at($indicator, $sex, $x);
    if ($lms === null) {
        return null;
    }

    $ratio = $measurement / $lms['M'];
    $zScore = abs($lms['L']) < 0.000001
        ? log($ratio) / $lms['S']
        : (pow($ratio, $lms['L']) - 1) / ($lms['L'] * $lms['S']);

    if ($measurement < $lms['SD3neg']) {
        $zScore = -3 + (($measurement - $lms['SD3neg']) / ($lms['SD2neg'] - $lms['SD3neg']));
    } elseif ($measurement > $lms['SD3']) {
        $zScore = 3 + (($measurement - $lms['SD3']) / ($lms['SD3'] - $lms['SD2']));
    } else {
        $zScore = max(-3.0, min(3.0, $zScore));
    }

    return is_finite($zScore) ? $zScore : null;
}

function classify_who_indicator(float $zScore, string $indicator): string
{
    if ($indicator === 'height_for_age') {
        if ($zScore < -3) {
            return 'sangat_pendek';
        }
        if ($zScore < -2) {
            return 'pendek';
        }
        return $zScore > 3 ? 'tinggi' : 'normal';
    }

    if ($indicator === 'weight_for_age') {
        if ($zScore < -3) {
            return 'berat_sangat_kurang';
        }
        if ($zScore < -2) {
            return 'berat_kurang';
        }
        if ($zScore > 1) {
            return 'risiko_berat_lebih';
        }
        return 'normal';
    }

    if ($zScore < -3) {
        return 'gizi_buruk';
    }
    if ($zScore < -2) {
        return 'gizi_kurang';
    }
    if ($zScore <= 1) {
        return 'gizi_baik';
    }
    return 'risiko_gizi_lebih';
}

function who_indicator_label(string $status): string
{
    $labels = [
        'sangat_pendek' => 'sangat pendek',
        'pendek' => 'pendek',
        'tinggi' => 'tinggi',
        'berat_sangat_kurang' => 'berat badan sangat kurang',
        'berat_kurang' => 'berat badan kurang',
        'risiko_berat_lebih' => 'risiko berat badan lebih',
        'gizi_buruk' => 'gizi buruk',
        'gizi_kurang' => 'gizi kurang',
        'gizi_baik' => 'gizi baik',
        'risiko_gizi_lebih' => 'berisiko gizi lebih',
        'gizi_lebih' => 'gizi lebih',
        'obesitas' => 'obesitas',
        'di_luar_cakupan' => 'di luar cakupan tabel WHO',
        'normal' => 'normal',
    ];

    return $labels[$status] ?? $status;
}

function who_growth_assessment(
    string $sex,
    int $ageDays,
    int $wholeMonths,
    float $weightKg,
    float $heightCm
): ?array {
    if (!in_array($sex, ['L', 'P'], true)) {
        return null;
    }

    $sexKey = $sex;
    $weightForLengthIndicator = $wholeMonths < 24 ? 'weight_for_length' : 'weight_for_height';
    $heightForAge = who_lms_zscore('height_for_age', $sexKey, $ageDays, $heightCm);
    $weightForAge = who_lms_zscore('weight_for_age', $sexKey, $ageDays, $weightKg);
    $weightForLength = who_lms_zscore($weightForLengthIndicator, $sexKey, $heightCm, $weightKg);

    if ($heightForAge === null || $weightForAge === null) {
        return null;
    }

    $statusHeight = classify_who_indicator($heightForAge, 'height_for_age');
    $statusWeight = classify_who_indicator($weightForAge, 'weight_for_age');
    $statusWeightLength = $weightForLength === null
        ? 'di_luar_cakupan'
        : classify_who_indicator($weightForLength, $weightForLengthIndicator);
    $needsReview = $weightForLength === null
        || $heightForAge < -2 || $weightForAge < -2
        || ($weightForLength !== null && ($weightForLength < -2 || $weightForLength > 1))
        || $heightForAge > 3 || $weightForAge > 1;
    $catatan = sprintf(
        'TB/U: %s; BB/U: %s; BB/TB: %s. Skrining WHO 2006, bukan diagnosis.',
        who_indicator_label($statusHeight),
        who_indicator_label($statusWeight),
        who_indicator_label($statusWeightLength)
    );

    return [
        'tb_u_zscore' => round($heightForAge, 3),
        'bb_u_zscore' => round($weightForAge, 3),
        'bb_tb_zscore' => $weightForLength === null ? null : round($weightForLength, 3),
        'status_stunting' => $statusHeight,
        'status_gizi' => $statusWeightLength,
        'status_berat_badan' => $statusWeight,
        'perlu_tinjauan' => $needsReview ? 1 : 0,
        'catatan' => $catatan,
    ];
}

function who_weight_for_height_reference(string $sex, int $wholeMonths, float $heightCm): ?array
{
    $indicator = $wholeMonths < 24 ? 'weight_for_length' : 'weight_for_height';
    $lms = who_lms_at($indicator, $sex, $heightCm);
    if ($lms === null) {
        return null;
    }

    $thresholds = [];
    foreach ([-3.0, -2.0, 0.0, 1.0, 2.0, 3.0] as $zScore) {
        $curveKey = [
            '-3.000' => 'SD3neg',
            '-2.000' => 'SD2neg',
            '0.000' => 'M',
            '2.000' => 'SD2',
            '3.000' => 'SD3',
        ][number_format($zScore, 3, '.', '')] ?? null;

        if ($curveKey !== null) {
            $weightKg = $lms[$curveKey];
        } elseif (abs($lms['L']) < 0.000001) {
            $weightKg = $lms['M'] * exp($zScore * $lms['S']);
        } else {
            $base = 1 + ($lms['L'] * $lms['S'] * $zScore);
            $weightKg = $base > 0
                ? $lms['M'] * pow($base, 1 / $lms['L'])
                : null;
        }

        if ($weightKg === null || !is_finite($weightKg)) {
            return null;
        }

        $thresholds[] = [
            'z_score' => $zScore,
            'weight_kg' => round($weightKg, 3),
        ];
    }

    return [
        'median_kg' => $lms['M'],
        'thresholds' => $thresholds,
    ];
}

function who_growth_reference_details(
    string $sex,
    int $ageDays,
    int $wholeMonths,
    float $heightCm
): ?array {
    $heightForAge = who_lms_at('height_for_age', $sex, $ageDays);
    $weightForAge = who_lms_at('weight_for_age', $sex, $ageDays);

    if ($heightForAge === null || $weightForAge === null) {
        return null;
    }

    return [
        'tb_u_median_cm' => $heightForAge['M'],
        'bb_u_median_kg' => $weightForAge['M'],
        'bb_tb' => who_weight_for_height_reference($sex, $wholeMonths, $heightCm),
    ];
}

function validate_measurement_payload(array $input): array
{
    $errors = [];
    $data = [
        'id_balita'     => request_string($input, 'id_balita', 12),
        'tgl_periksa'   => request_string($input, 'tgl_periksa', 10),
        'berat_badan'   => str_replace(',', '.', request_string($input, 'berat_badan', 10)),
        'tinggi_badan'  => str_replace(',', '.', request_string($input, 'tinggi_badan', 10)),
        'catatan'       => request_string($input, 'catatan', 255),
    ];

    if (!ctype_digit($data['id_balita']) || (int) $data['id_balita'] < 1) {
        $errors['id_balita'] = 'Pilih balita yang valid.';
    }

    $child = ctype_digit($data['id_balita'])
        ? find_child_for_user((int) $data['id_balita'])
        : null;

    if ($child !== null && (int) ($child['is_active'] ?? 0) !== 1) {
        $child = null;
    }

    if ($child === null) {
        $errors['id_balita'] = 'Data balita tidak ditemukan atau tidak dapat diakses.';
    }

    $measurementDate = parse_iso_date($data['tgl_periksa']);
    $today = parse_iso_date(today_iso());

    if ($measurementDate === null) {
        $errors['tgl_periksa'] = 'Tanggal pemeriksaan tidak valid.';
    }

    if ($today !== null && $measurementDate !== null && $measurementDate > $today) {
        $errors['tgl_periksa'] = 'Tanggal pemeriksaan tidak boleh berada di masa depan.';
    }

    $weight = is_numeric($data['berat_badan']) ? (float) $data['berat_badan'] : null;
    $height = is_numeric($data['tinggi_badan']) ? (float) $data['tinggi_badan'] : null;

    if ($weight === null || $weight <= 0 || $weight > 200) {
        $errors['berat_badan'] = 'Berat badan harus angka 0–200 kg.';
    }

    if ($height === null || $height <= 0 || $height > 200) {
        $errors['tinggi_badan'] = 'Tinggi badan harus angka 0–200 cm.';
    }

    $ageDetails = null;
    if ($child !== null && $measurementDate !== null) {
        $ageDetails = calculate_age_details((string) $child['tgl_lahir'], $data['tgl_periksa']);
        $birthDate = parse_iso_date((string) $child['tgl_lahir']);

        if ($ageDetails === null) {
            $errors['tgl_periksa'] = 'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir.';
        } elseif ($birthDate !== null && $measurementDate > $birthDate->modify('+60 months')) {
            $errors['tgl_periksa'] = 'Cakupan MVP hanya mengukur balita usia 0–60 bulan.';
        }
    }

    $assessment = null;
    if ($ageDetails !== null && $weight !== null && $height !== null && $weight > 0 && $height > 0) {
        $assessment = who_growth_assessment(
            (string) ($child['jenis_kelamin'] ?? ''),
            (int) $ageDetails['days'],
            (int) $ageDetails['whole_months'],
            $weight,
            $height
        );
        if ($assessment === null) {
            $errors['tinggi_badan'] = 'Pengukuran berada di luar cakupan tabel WHO untuk usia atau metode ini.';
        }
        $data['umur_bulan'] = $ageDetails['decimal_months'];
        $data['jenis_pengukuran'] = measurement_method_for_age((int) $ageDetails['whole_months']);
    } else {
        $data['umur_bulan'] = 0.0;
        $data['jenis_pengukuran'] = 'panjang_baring';
    }

    return [
        'data'       => $data,
        'errors'     => $errors,
        'child'      => $child,
        'assessment' => $assessment,
    ];
}

function measurement_form_redirect(array $data, array $errors): never
{
    $_SESSION['measurement_form'] = [
        'data'   => $data,
        'errors' => $errors,
    ];

    redirect(app_url('modules/timbangan/form.php'));
}

function find_who_standard(): ?array
{
    $statement = db()->prepare(
        'SELECT id_standar, kode_standar, versi_standar, nama_standar
         FROM standar_antropometri
         WHERE kode_standar IN (:who_code, :legacy_who_code)
           AND versi_standar = :versi_standar
           AND is_demo = 0
         LIMIT 1'
    );
    $statement->execute([
        'who_code' => 'WHO-2006-LMS',
        'legacy_who_code' => 'WHO-LHFA',
        'versi_standar' => '2006',
    ]);
    $standard = $statement->fetch();

    return is_array($standard) ? $standard : null;
}