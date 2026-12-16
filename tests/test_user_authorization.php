<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$cases = [
    'kader ketua can manage accounts' => auth_user_can_manage_accounts([
        'role' => 'kader',
        'jabatan' => 'ketua',
    ]),
    'kader anggota cannot manage accounts' => !auth_user_can_manage_accounts([
        'role' => 'kader',
        'jabatan' => 'anggota',
    ]),
    'bidan ketua cannot manage accounts' => !auth_user_can_manage_accounts([
        'role' => 'bidan',
        'jabatan' => 'ketua',
    ]),
    'bidan anggota cannot manage accounts' => !auth_user_can_manage_accounts([
        'role' => 'bidan',
        'jabatan' => 'anggota',
    ]),
    'missing user cannot manage accounts' => !auth_user_can_manage_accounts([]),
];

$failed = 0;
foreach ($cases as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) {
        $failed++;
    }
}

exit($failed === 0 ? 0 : 1);
