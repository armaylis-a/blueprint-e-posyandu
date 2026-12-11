<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
auth_require();

$currentUser = auth_user() ?? [];
if (($currentUser['role'] ?? '') === 'bidan') {
    redirect(app_url('modules/balita/index.php'));
}
auth_require_role('kader');

$monthBounds = report_month_bounds(date('Y-m'));
$counts = [
    'balita' => 0,
    'timbangan' => 0,
    'month_measurements' => 0,
    'month_indication' => 0,
    'month_normal' => 0,
];
$recentMeasurements = [];
$databaseReady = true;

try {
    $countStatement = db()->prepare(
        'SELECT
            (SELECT COUNT(*) FROM data_balita
             WHERE id_posyandu = :posyandu_balita AND is_active = 1) AS balita,
            (SELECT COUNT(*) FROM timbangan_bulanan t
             INNER JOIN data_balita b ON b.id_balita = t.id_balita
             WHERE b.id_posyandu = :posyandu_timbangan AND t.deleted_at IS NULL) AS timbangan,
            (SELECT COUNT(*) FROM timbangan_bulanan t
             INNER JOIN data_balita b ON b.id_balita = t.id_balita
             WHERE b.id_posyandu = :posyandu_month AND t.deleted_at IS NULL
               AND t.tgl_periksa BETWEEN :month_start AND :month_end) AS month_measurements,
            (SELECT COUNT(*) FROM timbangan_bulanan t
             INNER JOIN data_balita b ON b.id_balita = t.id_balita
             INNER JOIN hasil_antropometri h ON h.id_timbangan = t.id_timbangan
             WHERE b.id_posyandu = :posyandu_indication AND t.deleted_at IS NULL
               AND t.tgl_periksa BETWEEN :indication_start AND :indication_end
               AND h.perlu_tinjauan = 1) AS month_indication,
            (SELECT COUNT(*) FROM timbangan_bulanan t
             INNER JOIN data_balita b ON b.id_balita = t.id_balita
             INNER JOIN hasil_antropometri h ON h.id_timbangan = t.id_timbangan
             WHERE b.id_posyandu = :posyandu_normal AND t.deleted_at IS NULL
               AND t.tgl_periksa BETWEEN :normal_start AND :normal_end
               AND h.perlu_tinjauan = 0 AND h.tb_u_zscore IS NOT NULL) AS month_normal'
    );
    $countStatement->execute([
        'posyandu_balita' => current_posyandu_id(),
        'posyandu_timbangan' => current_posyandu_id(),
        'posyandu_month' => current_posyandu_id(),
        'month_start' => $monthBounds['start'],
        'month_end' => $monthBounds['end'],
        'posyandu_indication' => current_posyandu_id(),
        'indication_start' => $monthBounds['start'],
        'indication_end' => $monthBounds['end'],
        'posyandu_normal' => current_posyandu_id(),
        'normal_start' => $monthBounds['start'],
        'normal_end' => $monthBounds['end'],
    ]);
    $counts = array_merge($counts, $countStatement->fetch() ?: []);

    $recentStatement = db()->prepare(
        'SELECT b.id_balita, b.kode_balita, b.nama_balita, t.tgl_periksa,
                h.status_stunting, h.tb_u_zscore, h.perlu_tinjauan
         FROM timbangan_bulanan t
         INNER JOIN data_balita b ON b.id_balita = t.id_balita
         LEFT JOIN hasil_antropometri h ON h.id_timbangan = t.id_timbangan
         WHERE b.id_posyandu = :id_posyandu AND t.deleted_at IS NULL
         ORDER BY t.tgl_periksa DESC, b.nama_balita ASC
         LIMIT 5'
    );
    $recentStatement->execute(['id_posyandu' => current_posyandu_id()]);
    $recentMeasurements = $recentStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Gagal memuat dashboard kader: ' . $exception->getMessage());
    $databaseReady = false;
}

$pageTitle = 'Dashboard';
$showNavigation = true;
$bodyClass = 'dashboard-page';
require __DIR__ . '/partials/header.php';
?>

<section class="hero-card">
    <div>
        <p class="eyebrow">DASHBOARD KADER</p>
        <h1>Selamat datang, <?= e($currentUser['nama_lengkap'] ?? 'Kader') ?>.</h1>
        <p class="muted">Ringkasan pencatatan balita, pengukuran, imunisasi, dan laporan Posyandu Anggrek.</p>
        <div class="heading-actions">
            <a class="button button-light" href="<?= e(app_url('modules/balita/index.php')) ?>">Kelola Balita</a>
            <a class="button button-light" href="<?= e(app_url('modules/timbangan/form.php')) ?>">Input Timbangan</a>
            <a class="button button-light" href="<?= e(app_url('modules/imunisasi/jadwal.php')) ?>">Jadwal Imunisasi</a>
            <a class="button button-light" href="<?= e(app_url('modules/laporan/index.php')) ?>">Buka Laporan</a>
        </div>
    </div>
    <div class="role-chip">
        <span>Peran</span>
        <strong>Kader</strong>
    </div>
</section>

<?php if (!$databaseReady): ?>
    <div class="alert alert-error" role="alert">Dashboard tidak dapat dimuat. Periksa koneksi database dan schema.</div>
<?php endif; ?>

<section class="stats-grid" aria-label="Ringkasan data">
    <article class="stat-card"><span class="stat-label">Balita aktif</span><strong><?= e((string) $counts['balita']) ?></strong><small>Terdaftar</small></article>
    <article class="stat-card"><span class="stat-label">Total timbangan</span><strong><?= e((string) $counts['timbangan']) ?></strong><small>Seluruh riwayat</small></article>
    <article class="stat-card"><span class="stat-label">Timbangan bulan ini</span><strong><?= e((string) $counts['month_measurements']) ?></strong><small><?= e(report_month_label($monthBounds['month'])) ?></small></article>
    <article class="stat-card"><span class="stat-label">Perlu tinjauan</span><strong><?= e((string) $counts['month_indication']) ?></strong><small>Skrining bulan ini</small></article>
    <article class="stat-card"><span class="stat-label">Skrining tanpa flag</span><strong><?= e((string) $counts['month_normal']) ?></strong><small>Bulan ini</small></article>
</section>

<section class="panel">
    <div class="panel-heading">
        <div><p class="eyebrow">PENGUKURAN TERBARU</p><h2>Riwayat aktivitas</h2></div>
        <a class="text-action" href="<?= e(app_url('modules/timbangan/index.php')) ?>">Semua timbangan</a>
    </div>
    <?php if ($recentMeasurements === []): ?>
        <div class="empty-state-box"><strong>Belum ada pengukuran.</strong><p>Pengukuran terbaru akan muncul di sini.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Balita</th><th>Tanggal</th><th>Skrining TB/U</th><th>Z-score TB/U</th></tr></thead>
                <tbody>
                <?php foreach ($recentMeasurements as $item): ?>
                    <tr>
                        <td><a href="<?= e(app_url('modules/balita/detail.php?id=' . (int) $item['id_balita'])) ?>"><?= e($item['nama_balita']) ?></a><br><small><?= e($item['kode_balita']) ?></small></td>
                        <td><?= e(format_date_id((string) $item['tgl_periksa'])) ?></td>
                        <td><?= e(who_indicator_label((string) ($item['status_stunting'] ?? 'Belum dihitung'))) ?></td>
                        <td><?= is_numeric($item['tb_u_zscore'] ?? null) ? number_format((float) $item['tb_u_zscore'], 2) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="alert alert-warning" role="note">Hasil antropometri merupakan skrining WHO 2006, bukan diagnosis klinis. Konfirmasi tindak lanjut dengan tenaga kesehatan.</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
