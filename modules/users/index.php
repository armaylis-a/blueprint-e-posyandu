<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_account_manager();

$posyanduId = current_posyandu_id();
$currentUserId = current_user_id();

if (is_post()) {
    $csrfValue = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfValue) || !csrf_verify($csrfValue)) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect(app_url('modules/users/index.php'));
    }

    $action = request_string($_POST, 'action', 20);
    if ($action === 'create') {
        $username = request_string($_POST, 'username', 60);
        $name = request_string($_POST, 'nama_lengkap', 100);
        $role = request_string($_POST, 'role', 20);
        $jabatan = request_string($_POST, 'jabatan', 20);
        $passwordValue = $_POST['password'] ?? null;
        $password = is_string($passwordValue) ? $passwordValue : '';
        $errors = [];

        if (!preg_match('/\A[A-Za-z0-9._-]{3,60}\z/', $username)) {
            $errors[] = 'Username harus 3–60 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        if (mb_strlen($name) < 2) {
            $errors[] = 'Nama lengkap minimal 2 karakter.';
        }
        if (!in_array($role, ['kader', 'bidan'], true)) {
            $errors[] = 'Pilih role kader atau bidan.';
        }
        if (!in_array($jabatan, ['ketua', 'anggota'], true)) {
            $errors[] = 'Pilih jabatan ketua atau anggota.';
        }
        if (mb_strlen($password) < 8 || strlen($password) > 255) {
            $errors[] = 'Password harus 8–255 karakter.';
        }

        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            redirect(app_url('modules/users/index.php'));
        }

        try {
            $insert = db()->prepare(
                'INSERT INTO users
                    (id_posyandu, username, password_hash, nama_lengkap, role, jabatan, is_active)
                 VALUES
                    (:id_posyandu, :username, :password_hash, :nama_lengkap, :role, :jabatan, 1)'
            );
            $insert->execute([
                'id_posyandu' => $posyanduId,
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'nama_lengkap' => $name,
                'role' => $role,
                'jabatan' => $jabatan,
            ]);

            $newUserId = (int) db()->lastInsertId();
            write_audit('create', 'user', $newUserId, 'Akun ' . $username . ' dibuat sebagai ' . $role . '/' . $jabatan . '.');
            set_flash('success', 'Akun baru berhasil dibuat.');
        } catch (PDOException $exception) {
            error_log('Gagal membuat akun pengguna: ' . $exception->getMessage());
            set_flash(
                'error',
                $exception->getCode() === '23000'
                    ? 'Username sudah digunakan.'
                    : 'Akun tidak dapat dibuat. Periksa koneksi database.'
            );
        }

        redirect(app_url('modules/users/index.php'));
    }

    if ($action === 'delete') {
        $idValue = request_string($_POST, 'id_user', 12);
        if (!ctype_digit($idValue) || (int) $idValue < 1) {
            set_flash('error', 'Akun yang dipilih tidak valid.');
            redirect(app_url('modules/users/index.php'));
        }

        $targetId = (int) $idValue;
        if ($targetId === $currentUserId) {
            set_flash('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
            redirect(app_url('modules/users/index.php'));
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $targetStatement = $pdo->prepare(
                'SELECT id_user, username, role, jabatan, is_active
                 FROM users
                 WHERE id_user = :id_user
                   AND id_posyandu = :id_posyandu
                   AND role IN (\'kader\', \'bidan\')
                 FOR UPDATE'
            );
            $targetStatement->execute([
                'id_user' => $targetId,
                'id_posyandu' => $posyanduId,
            ]);
            $target = $targetStatement->fetch();

            if (!is_array($target)) {
                $pdo->rollBack();
                set_flash('error', 'Akun tidak ditemukan atau tidak dapat dihapus.');
                redirect(app_url('modules/users/index.php'));
            }

            if (
                (int) $target['is_active'] === 1
                && $target['role'] === 'kader'
                && $target['jabatan'] === 'ketua'
            ) {
                $chairStatement = $pdo->prepare(
                    'SELECT id_user
                     FROM users
                     WHERE id_posyandu = :id_posyandu
                       AND role = \'kader\'
                       AND jabatan = \'ketua\'
                       AND is_active = 1
                     FOR UPDATE'
                );
                $chairStatement->execute(['id_posyandu' => $posyanduId]);
                if (count($chairStatement->fetchAll()) <= 1) {
                    $pdo->rollBack();
                    set_flash('error', 'Ketua kader aktif terakhir tidak dapat dihapus.');
                    redirect(app_url('modules/users/index.php'));
                }
            }

            write_audit('delete', 'user', $targetId, 'Akun ' . (string) $target['username'] . ' dihapus.');
            $delete = $pdo->prepare(
                'DELETE FROM users
                 WHERE id_user = :id_user AND id_posyandu = :id_posyandu'
            );
            $delete->execute([
                'id_user' => $targetId,
                'id_posyandu' => $posyanduId,
            ]);
            $pdo->commit();
            set_flash('success', 'Akun berhasil dihapus.');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menghapus akun pengguna: ' . $exception->getMessage());
            set_flash('error', 'Akun tidak dapat dihapus. Periksa relasi data dan koneksi database.');
        }

        redirect(app_url('modules/users/index.php'));
    }

    set_flash('error', 'Aksi akun tidak dikenali.');
    redirect(app_url('modules/users/index.php'));
}

$users = [];
$activeChairCount = 0;
$databaseReady = true;
try {
    $userStatement = db()->prepare(
        'SELECT id_user, username, nama_lengkap, role, jabatan, is_active
         FROM users
         WHERE id_posyandu = :id_posyandu
           AND role IN (\'kader\', \'bidan\')
         ORDER BY is_active DESC, role ASC, nama_lengkap ASC'
    );
    $userStatement->execute(['id_posyandu' => $posyanduId]);
    $users = $userStatement->fetchAll();

    $chairStatement = db()->prepare(
        'SELECT COUNT(*)
         FROM users
         WHERE id_posyandu = :id_posyandu
           AND role = \'kader\'
           AND jabatan = \'ketua\'
           AND is_active = 1'
    );
    $chairStatement->execute(['id_posyandu' => $posyanduId]);
    $activeChairCount = (int) $chairStatement->fetchColumn();
} catch (PDOException $exception) {
    error_log('Gagal memuat daftar akun: ' . $exception->getMessage());
    $databaseReady = false;
}

$pageTitle = 'Kelola Akun';
$showNavigation = true;
$bodyClass = 'module-page';
require __DIR__ . '/../../partials/header.php';
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">MANAJEMEN PENGGUNA · KHUSUS KETUA KADER</p>
        <h1>Kelola Akun</h1>
        <p class="muted">Buat dan hapus akun kader atau bidan pada Posyandu ini.</p>
    </div>
</section>

<?php if (!$databaseReady): ?>
    <div class="alert alert-error" role="alert">Daftar akun tidak dapat dimuat. Periksa koneksi database.</div>
<?php else: ?>
    <section class="panel">
        <div class="panel-heading">
            <div><p class="eyebrow">AKUN POSYANDU</p><h2><?= count($users) ?> akun terdaftar</h2></div>
        </div>
        <?php if ($users === []): ?>
            <div class="empty-state-box"><strong>Belum ada akun kader atau bidan.</strong></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Jabatan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $isLastChair = (int) $user['is_active'] === 1
                            && $user['role'] === 'kader'
                            && $user['jabatan'] === 'ketua'
                            && $activeChairCount <= 1;
                        $canDelete = (int) $user['id_user'] !== $currentUserId && !$isLastChair;
                        ?>
                        <tr>
                            <td><?= e($user['nama_lengkap']) ?></td>
                            <td><code><?= e($user['username']) ?></code></td>
                            <td><?= e(ucfirst((string) $user['role'])) ?></td>
                            <td><?= e(ucfirst((string) ($user['jabatan'] ?? ''))) ?: '—' ?></td>
                            <td><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Tidak aktif' ?></td>
                            <td>
                                <?php if ($canDelete): ?>
                                    <form method="post" action="<?= e(app_url('modules/users/index.php')) ?>" data-confirm="Hapus akun <?= e($user['username']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_user" value="<?= (int) $user['id_user'] ?>">
                                        <button class="button button-secondary button-small" type="submit">Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <small class="muted"><?= (int) $user['id_user'] === $currentUserId ? 'Akun Anda' : 'Ketua aktif terakhir' ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel form-panel">
        <div class="panel-heading"><div><p class="eyebrow">AKUN BARU</p><h2>Tambah akun</h2></div></div>
        <form method="post" action="<?= e(app_url('modules/users/index.php')) ?>" class="data-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-grid">
                <div class="field">
                    <label for="nama_lengkap">Nama lengkap</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" maxlength="60" autocomplete="off" required>
                </div>
                <div class="field">
                    <label for="password">Password awal</label>
                    <input id="password" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required>
                </div>
                <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="kader">Kader</option>
                        <option value="bidan">Bidan</option>
                    </select>
                </div>
                <div class="field">
                    <label for="jabatan">Jabatan</label>
                    <select id="jabatan" name="jabatan" required>
                        <option value="anggota">Anggota</option>
                        <option value="ketua">Ketua</option>
                    </select>
                </div>
            </div>
            <button class="button button-primary" type="submit">Buat akun</button>
        </form>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../../partials/footer.php'; ?>
