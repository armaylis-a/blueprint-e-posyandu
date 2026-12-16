<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/children.php';
require_once __DIR__ . '/../includes/assessment.php';

$checks = [
    'girl birth length median is z=0' =>
        abs((who_lms_zscore('height_for_age', 'P', 0, 49.1477) ?? 99.0)) < 0.001,
    'boy birth weight median is z=0' =>
        abs((who_lms_zscore('weight_for_age', 'L', 0, 3.3464) ?? 99.0)) < 0.001,
    'girl weight-for-length median is z=0' =>
        abs((who_lms_zscore('weight_for_length', 'P', 45, 2.4607) ?? 99.0)) < 0.001,
    'WHO lower-tail extension crosses minus three' =>
        (who_lms_zscore('weight_for_age', 'P', 0, 1.8) ?? 0.0) < -3,
    'WHO minus-three curve is classified exactly at boundary' =>
        abs((who_lms_zscore('weight_for_age', 'P', 0, 2.033) ?? 99.0) + 3.0) < 0.001,
    'minus-three stunting threshold is not severe' =>
        classify_who_indicator(-3.0, 'height_for_age') === 'pendek',
    'below-minus-three stunting is severe' =>
        classify_who_indicator(-3.001, 'height_for_age') === 'sangat_pendek',
    'stunting threshold treats minus two as normal' =>
        classify_who_indicator(-2.0, 'height_for_age') === 'normal',
    'weight threshold classifies below minus two' =>
        classify_who_indicator(-2.001, 'weight_for_age') === 'berat_kurang',
    'weight-for-height minus-three boundary is gizi kurang' =>
        classify_who_indicator(-3.0, 'weight_for_height') === 'gizi_kurang',
    'weight-for-height below minus-three is gizi buruk' =>
        classify_who_indicator(-3.001, 'weight_for_height') === 'gizi_buruk',
    'weight-for-height minus-two boundary is gizi baik' =>
        classify_who_indicator(-2.0, 'weight_for_height') === 'gizi_baik',
    'weight-for-height plus-one boundary remains gizi baik' =>
        classify_who_indicator(1.0, 'weight_for_height') === 'gizi_baik',
    'weight-for-height status is restricted to the four requested categories' =>
        classify_who_indicator(2.5, 'weight_for_height') === 'risiko_gizi_lebih',
    'age decimal is derived from total days once' =>
        calculate_age_details('2024-01-01', '2025-01-01')['decimal_months'] === 12.02,
];
$girlReference = who_weight_for_height_reference('P', 0, 45);
$checks['weight-for-length median matches the WHO reference'] =
    is_array($girlReference)
    && abs($girlReference['median_kg'] - 2.4607) < 0.001;
$plusOneThreshold = is_array($girlReference) ? $girlReference['thresholds'][3]['weight_kg'] : 0.0;
$checks['weight-for-length plus-one threshold calculates to z=1'] =
    abs((who_lms_zscore('weight_for_length', 'P', 45, $plusOneThreshold) ?? 99.0) - 1.0) < 0.01;
$partialAssessment = who_growth_assessment('L', 0, 0, 3.3464, 44.9);
$checks['out-of-range weight-for-length preserves other indicators and flags review'] =
    is_array($partialAssessment)
    && is_numeric($partialAssessment['tb_u_zscore'])
    && is_numeric($partialAssessment['bb_u_zscore'])
    && $partialAssessment['bb_tb_zscore'] === null
    && $partialAssessment['status_gizi'] === 'di_luar_cakupan'
    && $partialAssessment['perlu_tinjauan'] === 1;

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) {
        $failed++;
    }
}

exit($failed === 0 ? 0 : 1);
