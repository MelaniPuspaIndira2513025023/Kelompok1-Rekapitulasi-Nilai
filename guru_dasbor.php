<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_GURU);
$kelas = kelas_pengguna($u);
if (!$kelas) halaman_guru_belum_ditugaskan('guru_dasbor.php');

$mapel = rows("SELECT * FROM mapel WHERE guru_id = ? ORDER BY id", [$u['id']]);
$jumlah_siswa = (int)row("SELECT COUNT(*) AS c FROM siswa WHERE kelas_id = ? AND status = 'Aktif'", [$kelas['id']])['c'];
$rk = rekap($kelas);

$total = 0; $lengkap = 0; $info = [];
foreach ($mapel as $m) {
    $l = $rk['per_mapel'][$m['id']] ?? 0;
    $info[] = ['m' => $m, 'lengkap' => $l];
    $total += $jumlah_siswa; $lengkap += $l;
}
$kurang = $total - $lengkap;
$pendek = implode(' & ', array_map(fn($m) => $m['kode'] === 'IPA' || $m['kode'] === 'MTK' ? ($m['kode'] === 'MTK' ? 'Matematika' : 'IPA') : $m['nama'], $mapel));
$terkunci = (int)$kelas['terkunci'] === 1;

layout_mulai('Dasbor Mapel', 'Akademik / Dasbor', 'guru_dasbor.php');
?>
<h1 class="judul-hal">Dasbor Mapel</h1>
<p class="sub-hal"><?= h($kelas['nama']) ?> · Semester <?= h($kelas['semester']) ?> <?= h($kelas['tahun_ajaran']) ?></p>

<div class="banner">
    <div>
        <small>SEMANGAT MENGAJAR</small>
        <h2>Halo, <?= h($u['nama']) ?></h2>
        <p><?= $kurang > 0 ? 'Tinggal ' . $kurang . ' nilai lagi untuk melengkapi capaian siswa.' : 'Semua nilai pada mapel Anda sudah lengkap. Terima kasih!' ?></p>
    </div>
    <a class="btn btn-oranye" href="guru_input.php">Lanjut input nilai →</a>
</div>

<div class="row g-3 jarak">
    <div class="col-12 col-md-4"><div class="kartu stat"><small>Mapel diampu</small><strong><?= count($mapel) ?></strong><span><?= h($pendek) ?></span></div></div>
    <div class="col-12 col-md-4"><div class="kartu stat"><small>Kelengkapan nilai</small><strong><?= persen($lengkap, $total) ?>%</strong><span><?= $lengkap ?> dari <?= $total ?> nilai lengkap</span></div></div>
    <div class="col-12 col-md-4"><div class="kartu stat"><small>Status penilaian</small><strong><?= $terkunci ? 'Terkunci' : 'Terbuka' ?></strong><span><?= $terkunci ? 'Sudah dikunci wali kelas' : 'Belum dikunci wali kelas' ?></span></div></div>
</div>

<h2 class="judul-seksi">Mata pelajaran Anda</h2>
<p class="sub-seksi">Hanya mapel yang ditugaskan kepada Anda.</p>
<div class="row g-3">
    <?php foreach ($info as $x): $ok = $x['lengkap'] >= $jumlah_siswa; $p = persen($x['lengkap'], $jumlah_siswa); ?>
    <div class="col-12 col-lg-6"><div class="kartu kartu-mapel">
        <h3><?= h($x['m']['nama']) ?></h3>
        <div class="baris-sp kecil" style="margin:6px 0 8px"><span><?= $x['lengkap'] ?> dari <?= $jumlah_siswa ?> siswa</span><strong style="color:var(--primer-teks)"><?= $p ?>%</strong></div>
        <div class="bar"><i style="width:<?= $p ?>%"></i></div>
        <div class="baris-sp" style="margin-top:16px">
            <span class="badge <?= $ok ? 'badge-hijau' : 'badge-kuning' ?>"><?= $ok ? 'Lengkap' : 'Belum Lengkap' ?></span>
            <a class="tautan" href="guru_input.php?mapel=<?= (int)$x['m']['id'] ?>">Input nilai →</a>
        </div>
    </div></div>
    <?php endforeach; ?>
</div>
<p class="catatan">Perubahan nilai tersimpan langsung ke server dan otomatis masuk ke rekap wali kelas.</p>
<?php layout_selesai(); ?>
