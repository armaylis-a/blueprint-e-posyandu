<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (auth_check()) {
    redirect('index.php');
}

$error = null;
$username = '';
$loginUsersStatement = db()->query(
    "SELECT username, nama_lengkap, role
     FROM users
     WHERE is_active = 1 AND role IN ('kader', 'bidan')
     ORDER BY role ASC, nama_lengkap ASC"
);
$loginUsers = $loginUsersStatement->fetchAll();

if (is_post()) {
    $usernameValue = $_POST['username'] ?? '';
    $passwordValue = $_POST['password'] ?? '';
    $username = is_string($usernameValue) ? trim($usernameValue) : '';
    $password = is_string($passwordValue) ? $passwordValue : '';
    $csrfValue = $_POST['csrf_token'] ?? null;

    if (!is_string($csrfValue) || !csrf_verify($csrfValue)) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } else {
        $result = auth_login($username, $password);

        if ($result['ok'] === true) {
            redirect('index.php');
        }

        $error = (string) ($result['error'] ?? 'Login gagal.');
    }
}

$pageTitle = 'Login Posyandu Anggrek';
$showNavigation = false;
$bodyClass = 'login-page';
require __DIR__ . '/partials/header.php';
?>

<section class="login-shell">
    <div class="login-story">
        <p class="login-brand">E-POSYANDU <span>·</span> POSYANDU ANGGREK</p>
        <p class="eyebrow">LAYANAN IBU &amp; ANAK</p>
        <h1>Sehat bersama, tumbuh lebih baik.</h1>
        <p class="login-intro">
            Temani setiap langkah tumbuh kembang si kecil melalui layanan dan pencatatan Posyandu Anggrek.
        </p>

        <div class="login-illustration">
            <svg viewBox="0 0 640 460" role="img" aria-labelledby="posyandu-illustration-title">
                <title id="posyandu-illustration-title">Bidan memeriksa balita bersama orang tua di Posyandu</title>
                <rect width="640" height="460" rx="28" fill="#eaf6ed"/>
                <circle cx="531" cy="82" r="44" fill="#ffe6a5"/>
                <path d="M0 329c87-45 148-37 221-7s135 39 212 4 137-49 207-12v146H0z" fill="#d5ecd9"/>
                <path d="M74 321V138a98 98 0 0 1 196 0v183" fill="#fff" opacity=".72"/>
                <path d="M97 319V139a75 75 0 0 1 150 0v180" fill="#f3faf2"/>
                <rect x="112" y="146" width="120" height="118" rx="14" fill="#d9efe0"/>
                <path d="M172 165v77M140 203h64" stroke="#fff" stroke-width="8" stroke-linecap="round"/>
                <circle cx="172" cy="203" r="27" fill="#b9dfc3"/>
                <path d="M45 371h550" stroke="#9bc9a6" stroke-width="4" stroke-linecap="round"/>

                <rect x="229" y="321" width="223" height="20" rx="10" fill="#138773"/>
                <path d="M251 341v69m178-69v69" stroke="#0f766e" stroke-width="12" stroke-linecap="round"/>
                <rect x="315" y="302" width="71" height="18" rx="8" fill="#f7c95e"/>
                <rect x="330" y="307" width="42" height="7" rx="3.5" fill="#fff8e4"/>

                <path d="M143 239c-25 9-40 33-41 69l-2 86h114l-5-95c-2-32-19-53-42-60z" fill="#e58c68"/>
                <path d="M120 262c-22-17-35-43-31-68 4-28 25-48 53-48 33 0 54 24 52 57-1 16-8 31-20 42l-4 25z" fill="#273c38"/>
                <ellipse cx="145" cy="196" rx="38" ry="43" fill="#d99470"/>
                <path d="M109 187c2-35 22-53 52-48 19 3 31 16 34 36-19-4-31-15-39-28-10 17-26 30-47 40z" fill="#273c38"/>
                <path d="M174 271c30 7 53 26 75 44l37-5c13-2 21 7 18 15-2 6-9 10-19 10h-47l-52-28" fill="#d99470"/>

                <path d="M287 257c-3-31 13-54 42-54 30 0 47 24 41 56l-6 28h-67z" fill="#714c39"/>
                <circle cx="328" cy="237" r="31" fill="#f2bc91"/>
                <path d="M299 231c3-29 18-42 38-41 15 1 26 9 31 24-19 0-35-6-44-17-5 14-14 25-25 34z" fill="#714c39"/>
                <path d="M295 280c18-12 48-13 68 0l16 42h-92z" fill="#f4c65e"/>
                <path d="M304 300c8 7 16 10 25 10s18-3 27-10" fill="none" stroke="#fff4d1" stroke-width="5" stroke-linecap="round"/>
                <path d="M308 237h2m34 0h2" stroke="#5b4135" stroke-width="4" stroke-linecap="round"/>
                <path d="M319 251c5 5 12 5 17 0" fill="none" stroke="#bd6f62" stroke-width="3" stroke-linecap="round"/>

                <path d="M459 233c-3-39 17-68 54-68 36 0 57 29 52 68l-8 31h-91z" fill="#0f786d"/>
                <path d="M476 222c0-23 13-39 36-39s37 16 37 39v16c0 25-17 42-37 42s-36-17-36-42z" fill="#d89570"/>
                <path d="M464 219c2-41 24-63 56-61 30 2 49 25 47 60-10-6-17-14-23-23-15 13-42 21-80 24z" fill="#14685f"/>
                <path d="M466 266c14-9 31-13 48-13s34 4 49 13l16 116H451z" fill="#fff"/>
                <path d="M514 265v56c0 17 10 27 21 27s21-10 21-27" fill="none" stroke="#168b7b" stroke-width="6" stroke-linecap="round"/>
                <circle cx="514" cy="326" r="7" fill="#f3c85b"/>
                <path d="M488 286h-22l-5 66h42z" fill="#e8f5ed"/>
                <rect x="454" y="290" width="33" height="49" rx="4" fill="#f6ca62" transform="rotate(-8 454 290)"/>
                <path d="M460 301l20-3m-19 12 18-3m-17 12 13-2" stroke="#fff9e9" stroke-width="3" stroke-linecap="round"/>
                <path d="M458 296c-20 8-34 20-48 35-7 8-18 8-23 1-4-6-1-13 6-19l41-39" fill="#d89570"/>
                <path d="M326 285c-9 7-14 17-15 31" fill="none" stroke="#e0a977" stroke-width="5" stroke-linecap="round"/>

                <rect x="44" y="44" width="110" height="14" rx="7" fill="#b9dfc3"/>
                <rect x="44" y="67" width="75" height="9" rx="4.5" fill="#cde8d2"/>
                <circle cx="581" cy="348" r="16" fill="#f3c85b"/>
                <path d="M581 331c-15-19-29-4 0 17 29-21 15-36 0-17z" fill="#fff8e4"/>
            </svg>
            <div class="illustration-note">
                <span class="illustration-dot"></span>
                <span>Pemeriksaan rutin, perhatian penuh kasih</span>
            </div>
        </div>

        <div class="login-highlights" aria-label="Layanan Posyandu">
            <span>Pantau tumbuh kembang</span>
            <span>Catat layanan dengan mudah</span>
        </div>
    </div>

    <div class="login-card">
        <div class="login-heading">
            <span class="brand-mark brand-mark-large">EP</span>
            <div>
                <p class="eyebrow">POSYANDU ANGGREK</p>
                <h2>Selamat datang</h2>
                <p class="muted">Masuk untuk melanjutkan ke sistem layanan.</p>
            </div>
        </div>

        <div class="alert alert-info demo-notice" role="note">
            <strong>Data demo.</strong> Gunakan akun lokal berikut; jangan gunakan data pribadi nyata.
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="stack-form" autocomplete="on">
            <?= csrf_field() ?>

            <label for="username">Pilih nama kader atau bidan</label>
            <select id="username" name="username" autocomplete="username" required autofocus>
                <option value="">Pilih nama</option>
                <?php foreach ($loginUsers as $loginUser): ?>
                    <option
                        value="<?= e($loginUser['username']) ?>"
                        <?= $username === $loginUser['username'] ? 'selected' : '' ?>
                    >
                        <?= e($loginUser['nama_lengkap']) ?> (<?= e(ucfirst($loginUser['role'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="password">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                maxlength="255"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="button button-primary button-block">Login</button>
        </form>

    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
