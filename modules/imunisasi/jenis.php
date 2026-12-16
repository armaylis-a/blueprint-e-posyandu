<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require();
auth_require_role('kader', 'bidan');
$canManageTypes = (auth_user()['role'] ?? '') === 'bidan';

$types = [];
$databaseReady = true;
try {
    $types = active_immunization_types();
} catch (PDOException $exception) {
    error_log('Gagal memuat jenis imunisasi: ' . $exception->getMessage());
    $databaseReady = false;
}

$pageTitle = 'Jenis Imunisasi';
$showNavigation = true;
$bodyClass = 'module-page';
require __DIR__ . '/../../partials/header.php';
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">MODUL IMUNISASI · POSYANDU ANGGREK</p>
        <h1>Jenis Imunisasi</h1>
        <p class="muted"><?= $canManageTypes ? 'Kelola katalog vaksin yang digunakan pada jadwal posyandu.' : 'Daftar vaksin yang digunakan pada jadwal posyandu.' ?></p>
    </div>
</section>

<?php if (!$databaseReady): ?>
    <div class="alert alert-error" role="alert">Data imunisasi tidak dapat dimuat. Periksa schema database.</div>
<?php endif; ?>

<div class="alert alert-warning" role="note">
    Jadwal dosis belum diisi otomatis. Bidan perlu memasukkan jadwal yang sudah dicocokkan dengan pedoman Kemenkes dan kebijakan wilayah terkini.
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">KATALOG VAKSIN</p>
            <h2><?= count($types) ?> jenis tersedia</h2>
        </div>
    </div>

    <?php if ($types === []): ?>
        <div class="empty-state-box">
            <strong>Belum ada jenis imunisasi.</strong>
            <p><?= $canManageTypes ? 'Tambahkan jenis vaksin melalui formulir di bawah.' : 'Minta bidan menambahkan jenis vaksin ke katalog.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Kode</th><th>Jenis imunisasi</th><th>Usia pemberian</th></tr></thead>
                <tbody>
                <?php foreach ($types as $type): ?>
                    <tr>
                        <td><code><?= e($type['kode_imunisasi']) ?></code></td>
                        <td><?= e($type['nama_imunisasi']) ?></td>
                        <td><?= e(trim((string) ($type['usia_pemberian'] ?? '')) ?: 'Belum ditentukan') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($canManageTypes): ?>
<section class="panel form-panel">
    <div class="panel-heading"><div><p class="eyebrow">KATALOG</p><h2>Tambah jenis imunisasi</h2></div></div>
    <form method="post" action="<?= e(app_url('modules/imunisasi/simpan_jenis.php')) ?>" class="data-form">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="kode_imunisasi">Kode</label>
                <input id="kode_imunisasi" name="kode_imunisasi" type="text" maxlength="30" required>
            </div>
            <div class="field">
                <label for="nama_imunisasi">Nama imunisasi</label>
                <input id="nama_imunisasi" name="nama_imunisasi" type="text" maxlength="100" required>
            </div>
            <div class="field">
                <label for="usia_pemberian">Usia pemberian</label>
                <input id="usia_pemberian" name="usia_pemberian" type="text" maxlength="255" placeholder="Contoh: 0-7 hari">
            </div>
        </div>
        <button class="button button-primary" type="submit">Simpan jenis</button>
    </form>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../../partials/footer.php'; ?>
