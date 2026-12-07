<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_GURU);
csrf_cek();
$kelas = kelas_pengguna($u);
$daftar_mapel = rows("SELECT * FROM mapel WHERE guru_id = ? ORDER BY id", [$u['id']]);
if (!$kelas || !$daftar_mapel) halaman_guru_belum_ditugaskan('guru_input.php');

$mapel = $daftar_mapel[0];
$pilih = (int)($_REQUEST['mapel'] ?? 0);
foreach ($daftar_mapel as $m) if ((int)$m['id'] === $pilih) $mapel = $m;
$terkunci = (int)$kelas['terkunci'] === 1;
$b = bobot($kelas);

function baca_nilai($v)
{
    $v = trim((string)$v);
    if ($v === '') return null;
    if (!ctype_digit($v) || (int)$v > 100) return false;
    return (int)$v;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_id = (int)($_POST['siswa_id'] ?? 0);
    $hv = baca_nilai($_POST['harian'] ?? ''); $uv = baca_nilai($_POST['uts'] ?? ''); $sv = baca_nilai($_POST['uas'] ?? '');
    $ada = row("SELECT id FROM siswa WHERE id = ? AND kelas_id = ? AND status = 'Aktif'", [$siswa_id, $kelas['id']]);
    if ($terkunci) {
        flash('Nilai sudah dikunci oleh wali kelas dan tidak dapat diubah.', 'err');
    } elseif (!$ada) {
        flash('Siswa tidak ditemukan.', 'err');
    } elseif ($hv === false || $uv === false || $sv === false) {
        flash('Nilai harus berupa angka 0–100.', 'err');
    } else {
        $lama = row("SELECT id FROM nilai WHERE siswa_id = ? AND mapel_id = ?", [$siswa_id, $mapel['id']]);
        if ($lama) {
            q("UPDATE nilai SET harian = ?, uts = ?, uas = ? WHERE id = ?", [$hv, $uv, $sv, $lama['id']]);
        } else {
            q("INSERT INTO nilai (siswa_id, mapel_id, harian, uts, uas) VALUES (?, ?, ?, ?, ?)", [$siswa_id, $mapel['id'], $hv, $uv, $sv]);
        }
        flash('Nilai berhasil disimpan.');
    }
    redirect('guru_input.php?mapel=' . (int)$mapel['id']);
}

$siswa = rows("SELECT s.*, n.harian, n.uts, n.uas FROM siswa s
    LEFT JOIN nilai n ON n.siswa_id = s.id AND n.mapel_id = ?
    WHERE s.kelas_id = ? AND s.status = 'Aktif' ORDER BY s.nis", [$mapel['id'], $kelas['id']]);
$rentang = rentang((int)$kelas['id']);
$belum = 0;
foreach ($siswa as $s) {
    if ($s['harian'] === null || $s['uts'] === null || $s['uas'] === null) $belum++;
}

layout_mulai('Input Nilai Akademik', 'Akademik / Input nilai', 'guru_input.php');
?>
<h1 class="judul-hal">Input Nilai Akademik</h1>
<p class="sub-hal">Nilai tersinkron otomatis ke rekap wali kelas.</p>

<div class="kartu panel-info">
    <div>
        <small>Mata pelajaran</small>
        <button type="button" class="pilih-mapel" data-buka="modal-mapel"><?= h($mapel['nama']) ?> <span style="font-size:10px">▾</span></button>
    </div>
    <div>
        <small>Bobot penilaian</small>
        <strong>Harian <?= $b['harian'] ?>% · UTS <?= $b['uts'] ?>% · UAS <?= $b['uas'] ?>%</strong>
    </div>
    <div style="margin-left:auto"><span class="badge badge-biru"><?= $terkunci ? 'Penilaian terkunci' : 'Penilaian terbuka' ?></span></div>
</div>

<div class="cari"><?= ikon('search') ?><input class="input" id="cari-siswa" placeholder="Cari nama atau NIS siswa" autocomplete="off"></div>
<div class="chips">
    <button type="button" class="chip aktif" data-filter="semua">Semua (<?= count($siswa) ?>)</button>
    <button type="button" class="chip" data-filter="belum">Belum Lengkap (<?= $belum ?>)</button>
</div>
<p class="kecil" style="margin-bottom:10px">Rentang 0-100 · Nilai akhir dihitung otomatis<?= $terkunci ? ' · Nilai terkunci (hanya baca)' : ' · Klik baris untuk mengubah nilai' ?></p>

<div class="kartu tabel-bungkus">
<table class="tabel" id="tabel-nilai">
    <thead><tr><th>Siswa / NIS</th><th>Harian</th><th>UTS</th><th>UAS</th><th>Akhir</th><th>Deskripsi capaian</th></tr></thead>
    <tbody>
    <?php foreach ($siswa as $s):
        $hv = nol_atau_int($s['harian']); $uv = nol_atau_int($s['uts']); $sv = nol_atau_int($s['uas']);
        $akhir = hitung_akhir($hv, $uv, $sv, $b);
        $desk = deskripsi_nilai($akhir, $rentang);
        $kurang = $hv === null ? 'Harian' : ($uv === null ? 'UTS' : 'UAS');
        $nilai_td = fn($v) => $v === null ? '<span class="kosong-oranye">—</span>' : h($v);
    ?>
        <tr class="<?= $terkunci ? '' : 'klik' ?>" data-id="<?= (int)$s['id'] ?>" data-nama="<?= h($s['nama']) ?>" data-nis="<?= h($s['nis']) ?>"
            data-h="<?= h($hv) ?>" data-u="<?= h($uv) ?>" data-s="<?= h($sv) ?>"
            data-cari="<?= h(strtolower($s['nama'] . ' ' . $s['nis'])) ?>" data-lengkap="<?= $akhir === null ? 0 : 1 ?>">
            <td><strong><?= h($s['nama']) ?></strong><div class="nis"><?= h($s['nis']) ?></div></td>
            <td><span class="kotak-nilai"><?= $nilai_td($hv) ?></span></td>
            <td><span class="kotak-nilai"><?= $nilai_td($uv) ?></span></td>
            <td><span class="kotak-nilai"><?= $nilai_td($sv) ?></span></td>
            <td><?= $akhir === null ? '<span class="pil-akhir kosong">—</span>' : '<span class="pil-akhir">' . (int)round($akhir) . '</span>' ?></td>
            <td class="desk <?= $akhir === null ? 'peringatan' : '' ?>"><?= $akhir === null ? 'Lengkapi nilai ' . $kurang . ' terlebih dahulu' : h($desk['teks'] ?? '') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- pilih mapel -->
<div class="modal" id="modal-mapel"><div class="modal-isi">
    <div class="modal-kepala"><h3>Mata pelajaran yang diampu</h3></div>
    <p class="ket">Hanya penugasan <?= h($u['nama']) ?></p>
    <div class="pilihan">
        <?php foreach ($daftar_mapel as $m): ?><a href="guru_input.php?mapel=<?= (int)$m['id'] ?>"><?= h($m['nama']) ?></a><?php endforeach; ?>
        <button type="button" data-tutup>Batal</button>
    </div>
</div></div>

<!-- edit nilai siswa -->
<div class="modal" id="modal-nilai"><div class="modal-isi">
    <form method="post" id="form-nilai">
        <?= csrf_field() ?>
        <input type="hidden" name="mapel" value="<?= (int)$mapel['id'] ?>">
        <input type="hidden" name="siswa_id" value="">
        <div class="modal-kepala"><div><h3 id="modal-nama"></h3><p class="kecil" id="modal-sub" style="margin-top:4px"></p></div>
            <button type="button" class="modal-x" data-tutup aria-label="Tutup">×</button></div>
        <p class="ket" style="margin-top:14px">Nilai 0-100 · Ketuk − atau + untuk mengubah, atau ketik langsung.</p>
        <?php foreach ([['harian', 'Harian', $b['harian']], ['uts', 'UTS', $b['uts']], ['uas', 'UAS', $b['uas']]] as [$f, $lbl, $w]): ?>
        <div class="baris-nilai"><span><?= $lbl ?> (<?= $w ?>%)</span>
            <span class="stepper"><button type="button" data-step="-1">−</button><input type="number" name="<?= $f ?>" min="0" max="100" placeholder="—"><button type="button" data-step="1">+</button></span>
        </div>
        <?php endforeach; ?>
        <div class="panel-akhir"><div><small>Nilai Akhir</small><small><?= $b['harian'] ?>% Harian + <?= $b['uts'] ?>% UTS + <?= $b['uas'] ?>% UAS</small></div><strong id="nilai-akhir">—</strong></div>
        <div class="label-kecil">DESKRIPSI CAPAIAN · OTOMATIS</div>
        <p id="deskripsi-otomatis" style="margin:6px 0 18px;font-size:13px"></p>
        <button class="btn btn-primer btn-blok" type="submit">Simpan nilai</button>
    </form>
</div></div>

<script>
window.BOBOT = <?= json_encode($b) ?>;
window.NAMA_MAPEL = <?= json_encode($mapel['nama']) ?>;
window.RENTANG = <?= json_encode(array_map(fn($r) => ['min' => (int)$r['nilai_min'], 'maks' => (int)$r['nilai_maks'], 'teks' => $r['teks']], $rentang)) ?>;
</script>
<?php layout_selesai(); ?>
