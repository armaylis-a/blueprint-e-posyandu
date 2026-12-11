<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require();
auth_require_role('kader', 'bidan');

$children = [];
$types = [];
$appointments = [];
$selectedChild = 0;
$child = null;
$databaseReady = true;

try {
    $children = active_children_for_user();
    $types = active_immunization_types();
    $childIdValue = request_string($_GET, 'id_balita', 12);
    $selectedChild = ctype_digit($childIdValue) ? (int) $childIdValue : 0;
    if ($selectedChild > 0) {
        $child = find_child_for_user($selectedChild);
        if ($child === null || (int) $child['is_active'] !== 1) {
            $selectedChild = 0;
            $child = null;
        }
    }

    $query = 'SELECT a.id_jadwal_balita, a.usia_target, a.tanggal_jadwal,
                     b.kode_balita, b.nama_balita, j.kode_imunisasi, j.nama_imunisasi
              FROM jadwal_imunisasi_balita a
              INNER JOIN data_balita b ON b.id_balita = a.id_balita
              INNER JOIN jenis_imunisasi j ON j.id_jenis_imunisasi = a.id_jenis_imunisasi
              WHERE b.id_posyandu = :id_posyandu';
    if ($selectedChild > 0) {
        $query .= ' AND a.id_balita = :id_balita';
    }
    $query .= ' ORDER BY a.tanggal_jadwal ASC, b.nama_balita ASC, j.nama_imunisasi ASC';
    $statement = db()->prepare($query);
    $parameters = ['id_posyandu' => current_posyandu_id()];
    if ($selectedChild > 0) {
        $parameters['id_balita'] = $selectedChild;
    }
    $statement->execute($parameters);
    $appointments = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Gagal memuat jadwal imunisasi balita: ' . $exception->getMessage());
    $databaseReady = false;
}

$pageTitle = 'Jadwal Imunisasi';
$showNavigation = true;
$bodyClass = 'module-page';
require __DIR__ . '/../../partials/header.php';
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">MODUL IMUNISASI · POSYANDU ANGGREK</p>
        <h1>Jadwal Imunisasi</h1>
        <p class="muted">Pilih balita, jenis imunisasi, usia target, dan tanggal jadwal.</p>
    </div>
</section>

<?php if (!$databaseReady): ?>
    <div class="alert alert-error" role="alert">Jadwal imunisasi balita tidak dapat dimuat. Periksa schema database.</div>
<?php endif; ?>

<div class="alert alert-warning" role="note">
    Usia target mengikuti jenis imunisasi yang dipilih. Tanggal jadwal dipilih melalui kalender dan tetap perlu disesuaikan dengan arahan tenaga kesehatan.
</div>

<section class="panel filter-panel">
    <form method="get" action="<?= e(app_url('modules/imunisasi/jadwal.php')) ?>" class="filter-form">
        <div class="field">
            <label for="filter_balita">Filter jadwal balita</label>
            <select id="filter_balita" name="id_balita">
                <option value="">Semua balita</option>
                <?php foreach ($children as $item): ?>
                    <option value="<?= (int) $item['id_balita'] ?>" <?= $selectedChild === (int) $item['id_balita'] ? 'selected' : '' ?>>
                        <?= e($item['kode_balita'] . ' — ' . $item['nama_balita']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-secondary" type="submit">Tampilkan</button>
    </form>
</section>

<section class="panel">
    <div class="panel-heading">
        <div><p class="eyebrow">JADWAL BALITA</p><h2><?= count($appointments) ?> jadwal terdaftar</h2></div>
    </div>
    <?php if ($appointments === []): ?>
        <div class="empty-state-box">
            <strong>Belum ada jadwal imunisasi balita.</strong>
            <p>Isi formulir di bawah untuk menambahkan jadwal.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Balita</th><th>Kode</th><th>Jenis imunisasi</th><th>Usia target</th><th>Tanggal jadwal</th></tr></thead>
                <tbody>
                <?php foreach ($appointments as $item): ?>
                    <tr>
                        <td><?= e($item['kode_balita'] . ' — ' . $item['nama_balita']) ?></td>
                        <td><code><?= e($item['kode_imunisasi']) ?></code></td>
                        <td><?= e($item['nama_imunisasi']) ?></td>
                        <td><?= e($item['usia_target']) ?></td>
                        <td><?= e(format_date_id((string) $item['tanggal_jadwal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel form-panel">
    <div class="panel-heading"><div><p class="eyebrow">JADWAL BARU</p><h2>Jadwalkan imunisasi balita</h2></div></div>
    <?php if ($children === []): ?>
        <p>Belum ada data balita aktif untuk dijadwalkan.</p>
    <?php elseif ($types === []): ?>
        <p>Belum ada jenis imunisasi aktif.</p>
    <?php else: ?>
        <form method="post" action="<?= e(app_url('modules/imunisasi/simpan_jadwal_balita.php')) ?>" class="data-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field">
                    <label for="id_balita">Balita</label>
                    <select id="id_balita" name="id_balita" required>
                        <option value="">Pilih balita</option>
                        <?php foreach ($children as $item): ?>
                            <option value="<?= (int) $item['id_balita'] ?>" <?= $selectedChild === (int) $item['id_balita'] ? 'selected' : '' ?>>
                                <?= e($item['kode_balita'] . ' — ' . $item['nama_balita']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="id_jenis_imunisasi">Jenis imunisasi</label>
                    <select id="id_jenis_imunisasi" name="id_jenis_imunisasi" required>
                        <option value="" data-age="">Pilih jenis imunisasi</option>
                        <?php foreach ($types as $type): ?>
                            <option
                                value="<?= (int) $type['id_jenis_imunisasi'] ?>"
                                data-age="<?= e(trim((string) ($type['usia_pemberian'] ?? ''))) ?>"
                            ><?= e($type['nama_imunisasi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="usia_target">Usia target</label>
                    <select id="usia_target" name="usia_target" required>
                        <option value="" data-type-id="">Pilih usia target</option>
                        <?php foreach ($types as $type): ?>
                            <?php $targetAge = trim((string) ($type['usia_pemberian'] ?? '')); ?>
                            <?php if ($targetAge !== ''): ?>
                                <option
                                    value="<?= e($targetAge) ?>"
                                    data-type-id="<?= (int) $type['id_jenis_imunisasi'] ?>"
                                ><?= e($targetAge) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tanggal_jadwal">Tanggal jadwal imunisasi</label>
                    <input id="tanggal_jadwal" name="tanggal_jadwal" type="date" min="<?= e(today_iso()) ?>" required>
                </div>
            </div>
            <button class="button button-primary" type="submit">Simpan jadwal</button>
        </form>
    <?php endif; ?>
</section>

<script src="<?= e(app_url('assets/js/immunization-schedule.js')) ?>" defer></script>

<?php require __DIR__ . '/../../partials/footer.php'; ?>
