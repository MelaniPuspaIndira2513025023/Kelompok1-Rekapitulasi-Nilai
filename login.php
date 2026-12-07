<?php
require_once __DIR__ . '/fungsi.php';

if (user()) redirect('index.php');

$galat = '';
$flash = ambil_flash();
$peran = ($_POST['peran'] ?? PERAN_WALI) === PERAN_GURU ? PERAN_GURU : PERAN_WALI;
$nama = trim($_POST['nama'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $u = row("SELECT * FROM pengguna WHERE nama = ? AND peran = ?", [$nama, $peran]);
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'peran' => $u['peran']];
        redirect('index.php');
    }
    $galat = 'Nama lengkap, kata sandi, atau peran tidak sesuai.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SmartRecap</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 (hanya sistem grid) - https://getbootstrap.com -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login">
    <section class="login-kiri">
        <h2>Sistem Rekapitulasi Nilai Rapor Sekolah</h2>
        <div class="login-kartu">
            <h1>Semua capaian,<br>satu pandangan.</h1>
            <p>Rekap nilai lebih rapi. Waktu lebih berarti<br>untuk mendampingi murid bertumbuh.</p>
        </div>
    </section>
    <section class="login-kanan">
        <form class="form-login" method="post" autocomplete="off">
            <?= csrf_field() ?>
            <div class="eyebrow">PORTAL SISTEM REKAPITULASI NILAI RAPOR SEKOLAH</div>
            <h1>Selamat Datang</h1>
            <p class="sub">Masuk untuk menggunakan aplikasi Sistem Rekapitulasi Nilai Rapor Sekolah</p>
            <?php if ($flash): ?><div class="notif notif-<?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>
            <?php if ($galat): ?><div class="galat"><?= h($galat) ?></div><?php endif; ?>
            <div class="peran">
                <label><input type="radio" name="peran" value="walikelas" <?= $peran === PERAN_WALI ? 'checked' : '' ?>><span>Wali Kelas</span></label>
                <label><input type="radio" name="peran" value="guru" <?= $peran === PERAN_GURU ? 'checked' : '' ?>><span>Guru Mata Pelajaran</span></label>
            </div>
            <div class="field"><label for="nama">Nama Lengkap</label>
                <input class="input" id="nama" name="nama" value="<?= h($nama) ?>" placeholder="Contoh: Ibu Rahma" required autofocus></div>
            <div class="field"><label for="password">Kata sandi</label>
                <input class="input" id="password" type="password" name="password" required></div>
            <button class="btn btn-primer btn-blok" type="submit">Masuk</button>
            <p class="kecil" style="text-align:center;margin-top:16px">Belum punya akun? <a class="tautan" href="daftar.php">Daftar di sini</a></p>
        </form>
    </section>
</div>
</body>
</html>
