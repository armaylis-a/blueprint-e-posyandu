<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require();
auth_require_role('kader', 'bidan');

$month = request_string($_GET, 'bulan', 7);
$report = null;
$databaseReady = true;

try {
    $report = fetch_monthly_report($month);
} catch (PDOException $exception) {
    error_log('Gagal memuat laporan bulanan: ' . $exception->getMessage());
    $databaseReady = false;
}

$pageTitle = 'Laporan Bulanan';
$showNavigation = true;
$bodyClass = 'module-page';
require __DIR__ . '/../../partials/header.php';
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">MODUL LAPORAN · e-POSYANDU</p>
        <h1>Laporan Bulanan</h1>
        <p class="muted">Rekap pengukuran, status gizi, dan jadwal imunisasi balita per periode bulanan.</p>
    </div>
    <?php if ($report !== null): ?>
        <div class="heading-actions">
            <a class="button button-secondary" href="<?= e(app_url('modules/laporan/ekspor.php?bulan=' . urlencode($report['month']))) ?>">Export CSV</a>
            <a class="button button-primary" href="<?= e(app_url('modules/laporan/cetak.php?bulan=' . urlencode($report['month']))) ?>">Cetak Laporan</a>
        </div>
    <?php endif; ?>
</section>

<?php if (!$databaseReady || $report === null): ?>
    <div class="alert alert-error" role="alert">Laporan tidak dapat dimuat. Periksa konfigurasi koneksi database.</div>
<?php else: ?>
    <section class="panel filter-panel">
        <form method="get" action="<?= e(app_url('modules/laporan/index.php')) ?>" class="filter-form">
            <div class="field">
                <label for="bulan">Periode bulan</label>
                <input id="bulan" name="bulan" type="month" value="<?= e($report['month']) ?>">
            </div>
            <button class="button button-secondary" type="submit">Tampilkan</button>
            <a class="button button-ghost" href="<?= e(app_url('modules/laporan/index.php')) ?>">Bulan ini</a>
        </form>
    </section>

    <section class="stats-grid report-stats" aria-label="Ringkasan laporan">
        <article class="stat-card">
            <span class="stat-label">Total pengukuran</span>
            <strong><?= e((string) $report['summary']['total']) ?></strong>
            <small><?= e($report['label']) ?></small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Balita terukur</span>
            <strong><?= e((string) $report['summary']['children']) ?></strong>
            <small>Unik dalam periode</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Perlu tinjauan</span>
            <strong><?= e((string) $report['summary']['indication']) ?></strong>
            <small>Perlu ditinjau</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Skrining tanpa flag</span>
            <strong><?= e((string) $report['summary']['normal']) ?></strong>
            <small>Hasil rekap</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Jadwal imunisasi</span>
            <strong><?= e((string) $report['immunization_summary']['total']) ?></strong>
            <small><?= e((string) $report['immunization_summary']['children']) ?> balita pada periode ini</small>
        </article>
    </section>

    <div class="alert alert-warning" role="note">
        <strong>Catatan skrining:</strong>
        Hasil memakai tabel LMS WHO 2006 dan bukan diagnosis klinis.
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">REKAP DATA</p>
                <h2><?= e($report['label']) ?></h2>
            </div>
            <span class="muted"><?= e(format_date_id($report['start'])) ?> — <?= e(format_date_id($report['end'])) ?></span>
        </div>

        <?php if ($report['rows'] === []): ?>
            <div class="empty-state-box">
                <strong>Belum ada pengukuran pada periode ini.</strong>
                <p>Pilih bulan lain atau tambahkan data timbangan balita.</p>
                <?php if ((auth_user()['role'] ?? '') === 'kader'): ?>
                    <a class="button button-primary button-small" href="<?= e(app_url('modules/timbangan/form.php')) ?>">Input timbangan</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama balita</th>
                            <th>JK</th>
                            <th>Wali</th>
                            <th>Periksa</th>
                            <th>Usia</th>
                            <th>BB</th>
                            <th>TB</th>
                            <th>Skrining TB/U</th>
                            <th>Z-score TB/U | BB/U | BB/TB</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($report['rows'] as $row): ?>
                        <?php
                        // Bersihkan -DEMO dari kode balita & nama balita
                        $cleanCode = str_replace('-DEMO', '', (string)($row['kode_balita'] ?? ''));
                        $cleanName = str_replace('Demo ', '', (string)($row['nama_balita'] ?? ''));

                        // Format Jenis Kelamin
                        $jkRaw = strtoupper((string)($row['jenis_kelamin'] ?? ''));
                        $jkLabel = $jkRaw === 'L' ? 'Laki-laki' : ($jkRaw === 'P' ? 'Perempuan' : $jkRaw);

                        // Format Tanggal Periksa ke Bahasa Indonesia
                        $rawDate = (string) ($row['tgl_periksa'] ?? '');
                        if ($rawDate !== '') {
                            $parts = explode('-', $rawDate);
                            if (count($parts) === 3) {
                                if (strlen($parts[0]) === 4) {
                                    $day = (int)$parts[2];
                                    $monthNum = (int)$parts[1];
                                    $year = $parts[0];
                                } else {
                                    $day = (int)$parts[0];
                                    $monthNum = (int)$parts[1];
                                    $year = $parts[2];
                                }
                                $bulanIndo = [
                                    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                                ];
                                $namaBulan = $bulanIndo[$monthNum] ?? '';
                                $formattedDate = "{$day} {$namaBulan} {$year}";
                            } else {
                                $formattedDate = $rawDate;
                            }
                        } else {
                            $formattedDate = '-';
                        }
                        ?>
                        <tr>
                            <td><code><?= e($cleanCode) ?></code></td>
                            <td><?= e($cleanName) ?></td>
                            <td><?= e($jkLabel) ?></td>
                            <td><?= e($row['nama_wali']) ?></td>
                            <td><?= e($formattedDate) ?></td>
                            <td><?= e((string) $row['umur_bulan']) ?> bln</td>
                            <td><?= e((string) $row['berat_badan_kg']) ?> kg</td>
                            <td><?= e((string) $row['tinggi_badan_cm']) ?> cm</td>
                            <td>
                                TB/U: <?= e(who_indicator_label((string) ($row['status_stunting'] ?? 'Belum dihitung'))) ?><br>
                                BB/U: <?= is_numeric($row['bb_u_zscore'] ?? null) ? e(who_indicator_label(classify_who_indicator((float) $row['bb_u_zscore'], 'weight_for_age'))) : 'Belum dihitung' ?><br>
                                BB/TB: <?= e(who_indicator_label((string) ($row['status_gizi'] ?? 'Belum dihitung'))) ?>
                            </td>
                            <td>
                                <?= is_numeric($row['tb_u_zscore'] ?? null) ? number_format((float) $row['tb_u_zscore'], 2) : '-' ?>
                                |
                                <?= is_numeric($row['bb_u_zscore'] ?? null) ? number_format((float) $row['bb_u_zscore'], 2) : '-' ?>
                                |
                                <?= is_numeric($row['bb_tb_zscore'] ?? null) ? number_format((float) $row['bb_tb_zscore'], 2) : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">REKAP IMUNISASI</p>
                <h2>Jadwal imunisasi balita · <?= e($report['label']) ?></h2>
            </div>
            <span class="muted"><?= e((string) $report['immunization_summary']['total']) ?> jadwal</span>
        </div>

        <?php if ($report['immunization_rows'] === []): ?>
            <div class="empty-state-box">
                <strong>Belum ada jadwal imunisasi pada periode ini.</strong>
                <p>Jadwalkan imunisasi untuk balita agar masuk ke rekap bulanan.</p>
                <a class="button button-primary button-small" href="<?= e(app_url('modules/imunisasi/jadwal.php')) ?>">Buka jadwal imunisasi</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode balita</th>
                            <th>Nama balita</th>
                            <th>Kode imunisasi</th>
                            <th>Jenis imunisasi</th>
                            <th>Usia target</th>
                            <th>Tanggal jadwal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($report['immunization_rows'] as $row): ?>
                        <tr>
                            <td><code><?= e($row['kode_balita']) ?></code></td>
                            <td><?= e($row['nama_balita']) ?></td>
                            <td><code><?= e($row['kode_imunisasi']) ?></code></td>
                            <td><?= e($row['nama_imunisasi']) ?></td>
                            <td><?= e($row['usia_target']) ?></td>
                            <td><?= e(format_date_id((string) $row['tanggal_jadwal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../../partials/footer.php'; ?>