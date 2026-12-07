<?php
require_once __DIR__ . '/fungsi.php';

if (user()) redirect('index.php');

$galat = '';
$peran = ($_POST['peran'] ?? PERAN_WALI) === PERAN_GURU ? PERAN_GURU : PERAN_WALI;
$nama = trim($_POST['nama'] ?? '');
$nama_kelas = trim($_POST['kelas'] ?? '');
$tahun = trim($_POST['tahun_ajaran'] ?? '2025/2026');
$semester = ($_POST['semester'] ?? 'Ganjil') === 'Genap' ? 'Genap' : 'Ganjil';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');
    if ($nama === '' || mb_strlen($nama) > 100) $galat = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    elseif (strlen($pw) < 6) $galat = 'Kata sandi minimal 6 karakter.';
    elseif ($pw !== $pw2) $galat = 'Konfirmasi kata sandi tidak sama.';
    elseif ($peran === PERAN_WALI && ($nama_kelas === '' || $tahun === '')) $galat = 'Nama kelas dan tahun ajaran wajib diisi untuk wali kelas.';
    elseif (row("SELECT id FROM pengguna WHERE nama = ? AND peran = ?", [$nama, $peran])) $galat = 'Akun dengan nama dan peran tersebut sudah terdaftar. Silakan masuk.';
    else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q("INSERT INTO pengguna (nama, password, peran) VALUES (?, ?, ?)", [$nama, password_hash($pw, PASSWORD_DEFAULT), $peran]);
            if ($peran === PERAN_WALI) {
                $uid = (int)$pdo->lastInsertId();
                q("INSERT INTO kelas (nama, tahun_ajaran, semester, walikelas_id) VALUES (?, ?, ?, ?)", [$nama_kelas, $tahun, $semester, $uid]);
                $kid = (int)$pdo->lastInsertId();
                foreach ([[90, 100, 'Sangat Baik', 'Sangat baik dalam menguasai kompetensi.'], [80, 89, 'Baik', 'Baik dalam memahami kompetensi.'],
                          [70, 79, 'Cukup', 'Cukup dalam memahami kompetensi.'], [0, 69, 'Perlu Bimbingan', 'Perlu bimbingan pada kompetensi dasar.']] as $d) {
                    q("INSERT INTO deskripsi_capaian (kelas_id, nilai_min, nilai_maks, label, teks) VALUES (?, ?, ?, ?, ?)", array_merge([$kid], $d));
                }
            }
            $pdo->commit();
            flash('Pendaftaran berhasil. Silakan masuk dengan akun Anda.');
            redirect('login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $galat = 'Pendaftaran gagal. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun · SmartRecap</title>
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
            <h1>Daftar Akun</h1>
            <p class="sub">Buat akun baru untuk mulai menggunakan aplikasi.</p>
            <?php if ($galat): ?><div class="galat"><?= h($galat) ?></div><?php endif; ?>
            <div class="peran">
                <label><input type="radio" name="peran" value="walikelas" <?= $peran === PERAN_WALI ? 'checked' : '' ?>><span>Wali Kelas</span></label>
                <label><input type="radio" name="peran" value="guru" <?= $peran === PERAN_GURU ? 'checked' : '' ?>><span>Guru Mata Pelajaran</span></label>
            </div>
            <div class="field"><label for="nama">Nama Lengkap</label>
                <input class="input" id="nama" name="nama" value="<?= h($nama) ?>" placeholder="Contoh: Ibu Rahma" maxlength="100" required autofocus></div>
            <div id="blok-wali">
                <div class="field"><label for="kelas">Nama Kelas yang Diampu</label>
                    <input class="input" id="kelas" name="kelas" value="<?= h($nama_kelas) ?>" placeholder="Contoh: Kelas 5"></div>
                <div class="row g-2">
                    <div class="col-6 field"><label for="tahun">Tahun Ajaran</label><input class="input" id="tahun" name="tahun_ajaran" value="<?= h($tahun) ?>" placeholder="2025/2026"></div>
                    <div class="col-6 field"><label for="semester">Semester</label>
                        <select class="input" id="semester" name="semester"><option <?= $semester === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option><option <?= $semester === 'Genap' ? 'selected' : '' ?>>Genap</option></select></div>
                </div>
            </div>
            <p class="kecil" id="info-guru" style="display:none;margin:-4px 0 16px">Mapel yang Anda ampu akan ditetapkan oleh wali kelas setelah Anda mendaftar.</p>
            <div class="field"><label for="password">Kata sandi</label>
                <input class="input" id="password" type="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required></div>
            <div class="field"><label for="password2">Ulangi kata sandi</label>
                <input class="input" id="password2" type="password" name="password2" minlength="6" required></div>
            <button class="btn btn-primer btn-blok" type="submit">Daftar</button>
            <p class="kecil" style="text-align:center;margin-top:16px">Sudah punya akun? <a class="tautan" href="login.php">Masuk</a></p>
        </form>
    </section>
</div>
<script>
(function () {
    var r = document.querySelectorAll('input[name=peran]');
    function atur() {
        var wali = document.querySelector('input[name=peran]:checked').value === 'walikelas';
        document.getElementById('blok-wali').style.display = wali ? '' : 'none';
        document.getElementById('info-guru').style.display = wali ? 'none' : '';
        document.getElementById('kelas').required = wali;
    }
    r.forEach(function (x) { x.addEventListener('change', atur); });
    atur();
})();
</script>
</body>
</html>
