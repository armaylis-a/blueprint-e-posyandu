<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require();
auth_require_role('kader');

$children = [];
$databaseReady = true;

try {
    $children = active_children_for_user();
} catch (PDOException $exception) {
    error_log('Gagal memuat pilihan balita: ' . $exception->getMessage());
    $databaseReady = false;
}

$formState = $_SESSION['measurement_form'] ?? null;
unset($_SESSION['measurement_form']);

$errors = is_array($formState) && is_array($formState['errors'] ?? null)
    ? $formState['errors']
    : [];
$old = is_array($formState) && is_array($formState['data'] ?? null)
    ? $formState['data']
    : [];

$selectedChild = (string) ($old['id_balita'] ?? request_string($_GET, 'id_balita', 12));
$selectedDate = (string) ($old['tgl_periksa'] ?? today_iso());
$selectedWeight = (string) ($old['berat_badan'] ?? '');
$selectedHeight = (string) ($old['tinggi_badan'] ?? '');
$note = (string) ($old['catatan'] ?? '');

$pageTitle = 'Input Timbangan';
$showNavigation = true;
$bodyClass = 'module-page';
require __DIR__ . '/../../partials/header.php';
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">MODUL TIMBANGAN · DATA SINTETIS</p>
        <h1>Input Timbangan Bulanan</h1>
        <p class="muted">Usia dan metode ukur dihitung server dari tanggal lahir balita.</p>
    </div>
    <a class="button button-secondary" href="<?= e(app_url('modules/timbangan/index.php')) ?>">Kembali ke riwayat</a>
</section>

<div class="alert alert-warning" role="note">
<strong>Hasil skrining antropometri.</strong>
Perhitungan menggunakan tabel LMS Standar Pertumbuhan Anak WHO 2006. Hasil skrining bukan diagnosis dan perlu ditinjau tenaga kesehatan.
</div>

<?php if (!$databaseReady): ?>
    <div class="alert alert-error" role="alert">Database tidak dapat diakses. Periksa konfigurasi dan import schema/seed.</div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <?= e(field_error($errors, 'form') ?? 'Periksa kembali isian yang ditandai.') ?>
    </div>
<?php endif; ?>

<?php if ($children === []): ?>
    <section class="panel">
        <div class="empty-state-box">
            <strong>Belum ada balita aktif.</strong>
            <p>Tambahkan data balita sintetis sebelum melakukan input timbangan.</p>
            <a class="button button-primary button-small" href="<?= e(app_url('modules/balita/form.php')) ?>">Tambah balita</a>
        </div>
    </section>
<?php else: ?>
    <section class="panel form-panel">
        <form method="post" action="<?= e(app_url('modules/timbangan/simpan.php')) ?>" class="data-form" data-anthro-analysis-url="<?= e(app_url('modules/timbangan/analisis.php')) ?>">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="field">
                    <label for="id_balita">Pilih balita <span class="required">*</span></label>
                    <select id="id_balita" name="id_balita" required>
                        <option value="">Pilih data balita</option>
                        <?php foreach ($children as $child): ?>
                            <option value="<?= (int) $child['id_balita'] ?>" <?= $selectedChild === (string) $child['id_balita'] ? 'selected' : '' ?>>
                                <?= e($child['kode_balita']) ?> — <?= e($child['nama_balita']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($message = field_error($errors, 'id_balita')): ?><small class="field-error"><?= e($message) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="tgl_periksa">Tanggal pemeriksaan <span class="required">*</span></label>
                    <input id="tgl_periksa" name="tgl_periksa" type="date" value="<?= e($selectedDate) ?>" max="<?= e(today_iso()) ?>" required>
                    <?php if ($message = field_error($errors, 'tgl_periksa')): ?><small class="field-error"><?= e($message) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="berat_badan">Berat badan (kg) <span class="required">*</span></label>
                    <input id="berat_badan" name="berat_badan" type="text" inputmode="decimal" pattern="[0-9]+([.,][0-9]{1,2})?" maxlength="10" value="<?= e($selectedWeight) ?>" placeholder="Contoh: 9,50" required>
                    <?php if ($message = field_error($errors, 'berat_badan')): ?><small class="field-error"><?= e($message) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="tinggi_badan">Tinggi badan (cm) <span class="required">*</span></label>
                    <input id="tinggi_badan" name="tinggi_badan" type="text" inputmode="decimal" pattern="[0-9]+([.,][0-9]{1,2})?" maxlength="10" value="<?= e($selectedHeight) ?>" placeholder="Contoh: 68,50" required>
                    <?php if ($message = field_error($errors, 'tinggi_badan')): ?><small class="field-error"><?= e($message) ?></small><?php endif; ?>
                </div>
            </div>

            <section class="analysis-panel" data-anthro-analysis aria-live="polite">
                <div class="panel-heading">
                    <div>
                        <p class="eyebrow">ANALISIS OTOMATIS · WHO 2006 · PERMENKES NO. 2/2020</p>
                        <h2>Analisis status gizi</h2>
                        <p class="muted" data-analysis-message>Isi balita, tanggal pemeriksaan, berat, dan tinggi untuk melihat hasil analisis.</p>
                    </div>
                </div>
                <div data-analysis-results hidden>
                    <div class="analysis-primary">
                        <div>
                            <span class="analysis-label">Status gizi utama · BB/TB</span>
                            <strong data-analysis-primary-status></strong>
                        </div>
                        <div class="analysis-zscore"><span data-analysis-primary-zscore></span><small>SD</small></div>
                    </div>
                    <p class="analysis-meta" data-analysis-meta></p>

                    <h3>Indeks pendukung</h3>
                    <div class="analysis-support-grid">
                        <article class="analysis-support-card">
                            <strong>BB/U</strong>
                            <span>Z-score <b data-analysis-bbu-zscore></b> SD</span>
                            <small data-analysis-bbu-detail></small>
                        </article>
                        <article class="analysis-support-card">
                            <strong>TB/U</strong>
                            <span>Z-score <b data-analysis-tbu-zscore></b> SD</span>
                            <small data-analysis-tbu-detail></small>
                        </article>
                    </div>

                    <div class="analysis-reference">
                        <h3>Median dan ambang BB/TB menurut jenis kelamin</h3>
                        <p class="muted" data-analysis-reference-meta></p>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead><tr><th>Nilai Z-score</th><th>Batas berat badan (kg)</th></tr></thead>
                                <tbody data-analysis-thresholds></tbody>
                            </table>
                        </div>
                    </div>
                    <p class="analysis-disclaimer">Status utama ditentukan dari BB/TB; BB/U dan TB/U adalah informasi pendukung. Untuk menampilkan empat kategori, seluruh BB/TB di atas +1 SD dikelompokkan sebagai risiko gizi lebih. Hasil merupakan skrining, bukan diagnosis klinis.</p>
                </div>
            </section>

            <div class="field">
                <label for="catatan">Catatan</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="255" placeholder="Catatan sintetis, misalnya alat ukur demo."><?= e($note) ?></textarea>
            </div>

            <div class="checkbox-field">
                <span class="info-icon" aria-hidden="true">i</span>
                <span>Metode ukur dipilih otomatis: panjang berbaring untuk usia &lt; 24 bulan dan tinggi berdiri untuk usia ≥ 24 bulan.</span>
            </div>

            <div class="form-actions">
                <a class="button button-ghost" href="<?= e(app_url('modules/timbangan/index.php')) ?>">Batal</a>
                <button class="button button-primary" type="submit">Simpan &amp; Skrining WHO</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../../partials/footer.php'; ?>