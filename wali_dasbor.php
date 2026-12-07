<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_WALI);
$kelas = kelas_pengguna($u);
if (!$kelas) { exit('Anda belum ditetapkan sebagai wali kelas. Hubungi administrator.'); }

$rk = rekap($kelas);
$kurang = $rk['total'] - $rk['lengkap'];
$no = (int)preg_replace('/\D/', '', $kelas['nama']);
$status = (int)$kelas['terkunci'] === 1 ? 'Terkunci' : ($rk['semua_lengkap'] ? 'Siap' : 'Draf');

layout_mulai('Dasbor Kelas', 'Kelas / Dasbor', 'wali_dasbor.php');
?>
<h1 class="judul-hal">Dasbor Kelas</h1>
<p class="sub-hal">Pantau capaian kelas dalam satu pandangan.</p>

<div class="banner">
    <div>
        <small>WALI <?= strtoupper(h($kelas['nama'])) ?></small>
        <h2>Halo, <?= h($u['nama']) ?></h2>
        <p><?= $kurang > 0 ? $kurang . ' nilai akademik menunggu dilengkapi.' : 'Seluruh nilai akademik sudah lengkap.' ?></p>
    </div>
    <a class="btn btn-oranye" href="wali_rekap.php">Lihat rekap kelas →</a>
</div>

<div class="row g-3 jarak">
    <div class="col-6 col-lg-3"><div class="kartu stat"><small>Total Siswa</small><strong><?= $rk['jumlah_siswa'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="kartu stat"><small>Total Mapel</small><strong><?= count($rk['mapel']) ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="kartu stat"><small>Kelengkapan</small><strong><?= persen($rk['lengkap'], $rk['total']) ?>%</strong></div></div>
    <div class="col-6 col-lg-3"><div class="kartu stat"><small>Status Rekap</small><strong><?= $status ?></strong></div></div>
</div>

<h2 class="judul-seksi">Kelengkapan per mata pelajaran</h2>
<p class="sub-seksi"><?= $rk['lengkap'] ?> dari <?= $rk['total'] ?> nilai akademik sudah lengkap.</p>
<div class="kartu daftar-lengkap">
    <?php foreach ($rk['mapel'] as $m): $l = $rk['per_mapel'][$m['id']]; $ok = $l >= $rk['jumlah_siswa']; ?>
    <div class="dl-baris">
        <div><strong><?= h($m['nama']) ?></strong><span class="nis"><?= h($m['guru'] ?? 'Belum ada guru') ?></span></div>
        <div class="bar"><i style="width:<?= persen($l, $rk['jumlah_siswa']) ?>%"></i></div>
        <span class="badge <?= $ok ? 'badge-hijau' : 'badge-kuning' ?>"><?= $ok ? 'Lengkap' : $l . '/' . $rk['jumlah_siswa'] . ' siswa' ?></span>
    </div>
    <?php endforeach; ?>
</div>
<?php layout_selesai(); ?>
