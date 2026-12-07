<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/koneksi.php';

const PERAN_WALI = 'walikelas';
const PERAN_GURU = 'guru';
const PILIHAN_SIKAP = ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'];

/* ---------- umum ---------- */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header('Location: ' . $url); exit; }

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }

/* ---------- sesi & keamanan ---------- */
function user(): ?array { return $_SESSION['user'] ?? null; }

function wajib(string $peran): array
{
    $u = user();
    if (!$u) redirect('login.php');
    if ($u['peran'] !== $peran) redirect('index.php');
    return $u;
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }
function csrf_cek(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
}

function flash(string $pesan, string $tipe = 'ok'): void { $_SESSION['flash'] = [$tipe, $pesan]; }
function ambil_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

/* ---------- data kelas ---------- */
function kelas_pengguna(array $u): ?array
{
    if ($u['peran'] === PERAN_WALI) {
        return row("SELECT * FROM kelas WHERE walikelas_id = ? ORDER BY id LIMIT 1", [$u['id']]);
    }
    return row("SELECT k.* FROM kelas k JOIN mapel m ON m.kelas_id = k.id WHERE m.guru_id = ? ORDER BY k.id LIMIT 1", [$u['id']]);
}

function bobot(array $kelas): array
{
    return ['harian' => (int)$kelas['bobot_harian'], 'uts' => (int)$kelas['bobot_uts'], 'uas' => (int)$kelas['bobot_uas']];
}

function rentang(int $kelas_id): array
{
    return rows("SELECT * FROM deskripsi_capaian WHERE kelas_id = ? ORDER BY nilai_min DESC", [$kelas_id]);
}

/* ---------- perhitungan ---------- */
function hitung_akhir($h, $u, $s, array $b): ?float
{
    if ($h === null || $u === null || $s === null) return null;
    return ($h * $b['harian'] + $u * $b['uts'] + $s * $b['uas']) / 100;
}

function deskripsi_nilai(?float $akhir, array $rentang): ?array
{
    if ($akhir === null) return null;
    $n = (int)round($akhir);
    foreach ($rentang as $r) {
        if ($n >= (int)$r['nilai_min'] && $n <= (int)$r['nilai_maks']) return $r;
    }
    return null;
}

function nol_atau_int($v): ?int { return ($v === null || $v === '') ? null : (int)$v; }

function fmt_angka(?float $n, int $desimal = 0): string
{
    if ($n === null) return '—';
    return number_format($n, $desimal, ',', '');
}

/** Rekap seluruh kelas: nilai akhir per mapel, rata-rata, dan peringkat. */
function rekap(array $kelas): array
{
    $b = bobot($kelas);
    $mapel = rows("SELECT m.*, p.nama AS guru FROM mapel m LEFT JOIN pengguna p ON p.id = m.guru_id WHERE m.kelas_id = ? ORDER BY m.id", [$kelas['id']]);
    $siswa = rows("SELECT * FROM siswa WHERE kelas_id = ? AND status = 'Aktif' ORDER BY nis", [$kelas['id']]);
    $nl = [];
    foreach (rows("SELECT n.* FROM nilai n JOIN siswa s ON s.id = n.siswa_id WHERE s.kelas_id = ?", [$kelas['id']]) as $r) {
        $nl[$r['siswa_id']][$r['mapel_id']] = $r;
    }
    $per_mapel = [];
    foreach ($mapel as $m) $per_mapel[$m['id']] = 0;
    $lengkap = 0;
    $baris = [];
    foreach ($siswa as $s) {
        $item = ['siswa' => $s, 'nilai' => [], 'lengkap' => true, 'rata' => null, 'rank' => null];
        $jumlah = 0;
        foreach ($mapel as $m) {
            $r = $nl[$s['id']][$m['id']] ?? null;
            $akhir = $r ? hitung_akhir(nol_atau_int($r['harian']), nol_atau_int($r['uts']), nol_atau_int($r['uas']), $b) : null;
            if ($akhir === null) {
                $item['lengkap'] = false;
                $item['nilai'][$m['id']] = null;
            } else {
                $lengkap++;
                $per_mapel[$m['id']]++;
                $item['nilai'][$m['id']] = (int)round($akhir);
                $jumlah += (int)round($akhir);
            }
        }
        if ($item['lengkap'] && count($mapel) > 0) $item['rata'] = round($jumlah / count($mapel), 2);
        $baris[] = $item;
    }
    $semua_lengkap = count($baris) > 0 && count(array_filter($baris, fn($x) => !$x['lengkap'])) === 0;
    if ($semua_lengkap) {
        foreach ($baris as $i => $x) {
            $lebih = 0;
            foreach ($baris as $y) if ($y['rata'] > $x['rata']) $lebih++;
            $baris[$i]['rank'] = $lebih + 1;
        }
    }
    $non = (int)(row("SELECT COUNT(*) AS c FROM non_akademik n JOIN siswa s ON s.id = n.siswa_id
        WHERE s.kelas_id = ? AND s.status = 'Aktif' AND n.kedisiplinan IS NOT NULL AND n.kerapian IS NOT NULL AND n.akhlak IS NOT NULL", [$kelas['id']])['c'] ?? 0);
    return [
        'mapel' => $mapel, 'baris' => $baris, 'bobot' => $b,
        'jumlah_siswa' => count($siswa),
        'lengkap' => $lengkap, 'total' => count($mapel) * count($siswa),
        'per_mapel' => $per_mapel,
        'non_lengkap' => $non,
        'semua_lengkap' => $semua_lengkap && $non >= count($siswa),
    ];
}

function persen(int $a, int $b): int { return $b > 0 ? (int)round($a * 100 / $b) : 0; }

/* ---------- ikon (SVG gaya garis) ---------- */
function ikon(string $nama): string
{
    $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'book' => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        'layout' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
        'settings' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nama] ?? '') . '</svg>';
}

/* ---------- kerangka halaman ---------- */
function layout_mulai(string $judul, string $crumb, string $aktif, ?array $kelas = null): void
{
    $u = user();
    $wali = $u['peran'] === PERAN_WALI;
    $menu = $wali ? [
        ['wali_dasbor.php', 'Dasbor', 'home'],
        ['wali_nonakademik.php', 'Nilai Non-Akademik', 'user'],
        ['wali_rekap.php', 'Rekap & Peringkat', 'chart'],
        ['wali_master.php', 'Data Master', 'layout'],
        ['wali_pengaturan.php', 'Pengaturan', 'settings'],
    ] : [
        ['guru_dasbor.php', 'Dasbor', 'home'],
        ['guru_input.php', 'Input Nilai Akademik', 'book'],
    ];
    $flash = ambil_flash();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($judul) ?> · SmartRecap</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.3 (hanya sistem grid) - https://getbootstrap.com -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="merek">
            <span class="logo"><?= ikon('book') ?></span>
            <span><strong>SmartRecap</strong><small><?= $wali ? 'PORTAL WALI KELAS' : 'PORTAL GURU' ?></small></span>
        </div>
        <div class="menu-judul"><?= $wali ? 'RUANG KELOLA KELAS' : 'RUANG MENGAJAR' ?></div>
        <nav>
            <?php foreach ($menu as [$href, $label, $ik]): ?>
                <a href="<?= $href ?>" class="<?= $aktif === $href ? 'aktif' : '' ?>"><?= ikon($ik) ?><span><?= h($label) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bawah">
            <a href="logout.php" class="keluar"><?= ikon('logout') ?><span>Keluar</span></a>
            <div class="profil"><strong><?= h($u['nama']) ?></strong><small><?= $wali ? 'Wali Kelas' : 'Guru Mata Pelajaran' ?></small></div>
        </div>
    </aside>
    <div class="utama">
        <header class="topbar">
            <div class="crumb"><?= h($crumb) ?></div>
            <span class="pil-tersimpan">✓ Tersimpan di Server</span>
        </header>
        <main class="konten">
            <?php if ($flash): ?><div class="notif notif-<?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>
<?php
}

/** Tampilan untuk guru yang baru mendaftar dan belum ditugaskan pada mapel. */
function halaman_guru_belum_ditugaskan(string $aktif): void
{
    layout_mulai('Menunggu penugasan', 'Akademik / Dasbor', $aktif);
    echo '<div class="kartu pad" style="max-width:520px;margin-top:40px"><h2 style="font-size:20px">Akun Anda sudah aktif</h2>'
        . '<p class="sub-hal" style="margin-top:8px">Anda belum ditugaskan pada mata pelajaran apa pun. '
        . 'Minta wali kelas menetapkan mapel Anda di menu Data Master &rarr; Mapel, lalu muat ulang halaman ini.</p></div>';
    layout_selesai();
    exit;
}

function layout_selesai(): void
{
    ?>
        </main>
    </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}
