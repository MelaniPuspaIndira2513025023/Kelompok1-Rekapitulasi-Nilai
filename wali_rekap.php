<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_WALI);
csrf_cek();
$kelas = kelas_pengguna($u);
if (!$kelas) { exit('Anda belum ditetapkan sebagai wali kelas.'); }
$terkunci = (int)$kelas['terkunci'] === 1;
$rk = rekap($kelas);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kunci') {
    if ($terkunci) flash('Nilai sudah terkunci.', 'err');
    elseif (!$rk['semua_lengkap']) flash('Nilai belum lengkap. Lengkapi dulu seluruh nilai akademik dan non-akademik.', 'err');
    else { q("UPDATE kelas SET terkunci = 1 WHERE id = ?", [$kelas['id']]); flash('Nilai akhir kelas berhasil dikunci.'); }
    redirect('wali_rekap.php');
}

// daftar nilai yang belum lengkap (untuk banner peringatan)
$mentah = [];
foreach (rows("SELECT n.* FROM nilai n JOIN siswa s ON s.id = n.siswa_id WHERE s.kelas_id = ?", [$kelas['id']]) as $r) $mentah[$r['siswa_id']][$r['mapel_id']] = $r;
$kosong = [];
foreach ($rk['baris'] as $br) {
    foreach ($rk['mapel'] as $m) {
        if ($br['nilai'][$m['id']] !== null) continue;
        $r = $mentah[$br['siswa']['id']][$m['id']] ?? [];
        $bagian = !isset($r['harian']) ? 'Harian' : (!isset($r['uts']) ? 'UTS' : 'UAS');
        $kosong[] = $bagian . ' ' . $m['nama'] . ' · ' . $br['siswa']['nama'] . ' · ' . ($m['guru'] ?? '-');
    }
}
$non_kurang = $rk['jumlah_siswa'] - $rk['non_lengkap'];
$status = $terkunci ? 'Terkunci' : ($rk['semua_lengkap'] ? 'Siap' : 'Draf');

layout_mulai('Rekap & Peringkat', 'Kelas / Rekap', 'wali_rekap.php');
?>
<div class="kepala-hal">
    <div><h1 class="judul-hal">Rekap &amp; Peringkat</h1><p class="sub-hal">Nilai akhir, capaian, dan peringkat otomatis.</p></div>
    <div class="aksi-master">
        <?php if ($terkunci): ?>
            <button class="btn btn-primer" data-buka="modal-ekspor">Ekspor CSV/Excel</button>
            <span class="btn badge-hijau" style="cursor:default">✓ Nilai Terkunci</span>
        <?php else: ?>
            <button class="btn btn-putih" disabled title="Kunci nilai akhir terlebih dahulu">Ekspor CSV/Excel</button>
            <button class="btn btn-oranye" data-buka="modal-kunci" <?= $rk['semua_lengkap'] ? '' : 'disabled title="Lengkapi seluruh nilai terlebih dahulu"' ?>>Kunci Nilai Akhir</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($terkunci): ?>
    <div class="status status-hijau"><strong>✓ Nilai Terkunci</strong>Rekap final hanya-baca. Ekspor sudah tersedia.</div>
<?php elseif ($rk['semua_lengkap']): ?>
    <div class="status status-hijau"><strong>✓ Semua nilai sudah lengkap</strong><?= $rk['lengkap'] ?>/<?= $rk['total'] ?> nilai akademik · <?= $rk['non_lengkap'] ?>/<?= $rk['jumlah_siswa'] ?> nilai non-akademik.</div>
<?php else: ?>
    <div class="status status-kuning">
        <strong><?= count($kosong) ?> nilai akademik<?= $non_kurang > 0 ? ' dan ' . $non_kurang . ' non-akademik' : '' ?> belum lengkap</strong>
        <?= h(implode(' | ', array_slice($kosong, 0, 3))) ?><?= count($kosong) > 3 ? ' | …' : '' ?>
        <?= $non_kurang > 0 && !$kosong ? 'Lengkapi nilai non-akademik di menu Nilai Non-Akademik.' : '' ?>
    </div>
<?php endif; ?>

<div class="row g-3 jarak">
    <div class="col-12 col-md-4"><div class="kartu stat"><small>Nilai akademik</small><strong><?= $rk['lengkap'] ?>/<?= $rk['total'] ?></strong></div></div>
    <div class="col-12 col-md-4"><div class="kartu stat"><small>Non-akademik</small><strong><?= $rk['non_lengkap'] ?>/<?= $rk['jumlah_siswa'] ?></strong></div></div>
    <div class="col-12 col-md-4"><div class="kartu stat"><small>Status rekap</small><strong><?= $status ?></strong></div></div>
</div>

<h2 class="judul-seksi">Rekap nilai akhir</h2>
<p class="sub-seksi">Bobot: Harian <?= $rk['bobot']['harian'] ?>% · UTS <?= $rk['bobot']['uts'] ?>% · UAS <?= $rk['bobot']['uas'] ?>% &nbsp;|&nbsp; Peringkat dihitung setelah semua nilai lengkap.</p>
<div class="kartu tabel-bungkus">
<table class="tabel">
    <thead><tr><th>Siswa</th>
        <?php foreach ($rk['mapel'] as $m): ?><th class="c"><?= h($m['kode']) ?></th><?php endforeach; ?>
        <th class="c">Rata²</th><th class="c">Rank</th></tr></thead>
    <tbody>
    <?php foreach ($rk['baris'] as $br): ?>
        <tr><td><strong><?= h($br['siswa']['nama']) ?></strong></td>
            <?php foreach ($rk['mapel'] as $m): $v = $br['nilai'][$m['id']]; ?>
                <td class="c"><?= $v === null ? '<span class="kosong-oranye">—</span>' : $v ?></td>
            <?php endforeach; ?>
            <td class="c"><strong><?= $br['rata'] === null ? '<span class="kosong-oranye">—</span>' : fmt_angka($br['rata'], fmod($br['rata'], 1) == 0 ? 0 : 1) ?></strong></td>
            <td class="c rank"><?= $br['rank'] === null ? '<span class="nis">—</span>' : (int)$br['rank'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if (!$terkunci): ?>
<div class="modal" id="modal-kunci"><div class="modal-isi">
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="kunci">
        <div class="modal-kepala"><h3>Kunci nilai akhir <?= h(strtolower($kelas['nama'])) ?>?</h3><button type="button" class="modal-x" data-tutup aria-label="Tutup">×</button></div>
        <p class="ket">Seluruh nilai akademik dan non-akademik akan menjadi hanya-baca. Pastikan rekap sudah benar.</p>
        <div class="kotak-peringatan">Setelah dikunci, bobot dan nilai tidak dapat diubah.</div>
        <div class="dua-tombol"><button type="button" class="btn" data-tutup>Batal</button><button type="submit" class="btn btn-primer">Ya, kunci nilai</button></div>
    </form>
</div></div>
<?php else: ?>
<div class="modal" id="modal-ekspor"><div class="modal-isi">
    <div class="modal-kepala"><h3>Ekspor rekap kelas</h3><button type="button" class="modal-x" data-tutup aria-label="Tutup">×</button></div>
    <p class="ket">Pilih format berkas. Hanya rekap final terkunci yang dapat diekspor.</p>
    <div class="pilihan">
        <a href="wali_ekspor.php?format=csv">CSV · Data tabel</a>
        <a href="wali_ekspor.php?format=xls" style="background:var(--primer);color:#fff">Excel · Rekap lengkap</a>
    </div>
</div></div>
<?php endif; ?>
<?php layout_selesai(); ?>
