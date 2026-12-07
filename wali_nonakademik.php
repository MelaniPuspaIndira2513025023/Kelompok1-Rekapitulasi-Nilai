<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_WALI);
csrf_cek();
$kelas = kelas_pengguna($u);
if (!$kelas) { exit('Anda belum ditetapkan sebagai wali kelas.'); }
$terkunci = (int)$kelas['terkunci'] === 1;

$siswa = rows("SELECT * FROM siswa WHERE kelas_id = ? AND status = 'Aktif' ORDER BY nis", [$kelas['id']]);
if (!$siswa) { layout_mulai('Nilai Non-Akademik', 'Kelas / Non-Akademik', 'wali_nonakademik.php'); echo '<p>Belum ada siswa. Tambahkan di Data Master.</p>'; layout_selesai(); exit; }

$terpilih = $siswa[0];
$id = (int)($_REQUEST['siswa'] ?? 0);
foreach ($siswa as $s) if ((int)$s['id'] === $id) $terpilih = $s;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($terkunci) {
        flash('Nilai sudah dikunci dan tidak dapat diubah.', 'err');
    } else {
        $nilai = [];
        foreach (['kedisiplinan', 'kerapian', 'akhlak'] as $f) {
            $v = $_POST[$f] ?? '';
            $nilai[$f] = in_array($v, PILIHAN_SIKAP, true) ? $v : null;
        }
        $hadir = [];
        foreach (['sakit', 'izin', 'alpa'] as $f) $hadir[$f] = max(0, min(366, (int)($_POST[$f] ?? 0)));
        $ada = row("SELECT siswa_id FROM non_akademik WHERE siswa_id = ?", [$terpilih['id']]);
        $par = [$nilai['kedisiplinan'], $nilai['kerapian'], $nilai['akhlak'], $hadir['sakit'], $hadir['izin'], $hadir['alpa'], $terpilih['id']];
        if ($ada) q("UPDATE non_akademik SET kedisiplinan = ?, kerapian = ?, akhlak = ?, sakit = ?, izin = ?, alpa = ? WHERE siswa_id = ?", $par);
        else q("INSERT INTO non_akademik (kedisiplinan, kerapian, akhlak, sakit, izin, alpa, siswa_id) VALUES (?, ?, ?, ?, ?, ?, ?)", $par);
        flash('Penilaian ' . $terpilih['nama'] . ' berhasil disimpan.');
    }
    redirect('wali_nonakademik.php?siswa=' . (int)$terpilih['id']);
}

$semua = [];
foreach (rows("SELECT n.* FROM non_akademik n JOIN siswa s ON s.id = n.siswa_id WHERE s.kelas_id = ?", [$kelas['id']]) as $r) $semua[$r['siswa_id']] = $r;
$na = $semua[$terpilih['id']] ?? ['kedisiplinan' => null, 'kerapian' => null, 'akhlak' => null, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
$lengkap = $na['kedisiplinan'] && $na['kerapian'] && $na['akhlak'];
$dis = $terkunci ? 'disabled' : '';

layout_mulai('Nilai Non-Akademik', 'Kelas / Non-Akademik', 'wali_nonakademik.php');
?>
<h1 class="judul-hal">Nilai Non-Akademik</h1>
<p class="sub-hal">Sikap, karakter, dan kehadiran siswa.</p>

<div class="row g-3" style="margin-top:8px">
  <div class="col-12 col-lg-4">
    <div class="kartu daftar-siswa">
        <h3>Siswa <?= h(strtolower($kelas['nama'])) ?></h3>
        <p class="kecil" style="margin-bottom:8px"><?= count($siswa) ?> siswa · Ketuk untuk melihat</p>
        <?php foreach ($siswa as $s): ?>
        <a class="item-siswa <?= (int)$s['id'] === (int)$terpilih['id'] ? 'aktif' : '' ?>" href="wali_nonakademik.php?siswa=<?= (int)$s['id'] ?>">
            <span><strong><?= h($s['nama']) ?></strong><span class="nis">NIS <?= h($s['nis']) ?></span></span>
            <?php $r = $semua[$s['id']] ?? null; $ok = $r && $r['kedisiplinan'] && $r['kerapian'] && $r['akhlak']; ?>
            <?php if ((int)$s['id'] === (int)$terpilih['id']): ?><span>→</span><?php elseif (!$ok): ?><span class="badge badge-kuning">Belum</span><?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <form class="kartu panel-form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="siswa" value="<?= (int)$terpilih['id'] ?>">
        <div class="baris-sp">
            <div><h2 style="font-size:20px"><?= h($terpilih['nama']) ?></h2><p class="kecil" style="margin-top:4px">NIS <?= h($terpilih['nis']) ?> · <?= h($kelas['nama']) ?></p></div>
            <span class="badge <?= $lengkap ? 'badge-hijau' : 'badge-kuning' ?>"><?= $lengkap ? 'Lengkap' : 'Belum lengkap' ?></span>
        </div>
        <div style="height:10px"></div>
        <?php foreach (['kedisiplinan' => 'Kedisiplinan', 'kerapian' => 'Kerapian', 'akhlak' => 'Akhlak'] as $f => $lbl): ?>
        <div class="baris-sikap"><span style="font-size:13px"><?= $lbl ?></span>
            <div class="opsi">
                <?php foreach (PILIHAN_SIKAP as $p): ?>
                <label><input type="radio" name="<?= $f ?>" value="<?= h($p) ?>" <?= $na[$f] === $p ? 'checked' : '' ?> <?= $dis ?>><span><?= h($p) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <h3 style="font-size:13px;margin-top:26px">Kehadiran (hari)</h3>
        <div class="grid-hadir" style="margin-top:12px">
            <?php foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa'] as $f => $lbl): ?>
            <div><small><?= $lbl ?></small>
                <span class="stepper"><button type="button" data-step="-1" <?= $dis ?>>−</button><input type="number" name="<?= $f ?>" min="0" max="366" value="<?= (int)$na[$f] ?>" <?= $dis ?>><button type="button" data-step="1" <?= $dis ?>>+</button></span>
            </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-primer btn-blok" type="submit" <?= $dis ?>>Simpan penilaian</button>
    </form>
  </div>
</div>
<p class="catatan" style="color:var(--hijau)">✓ Semua perubahan tersinkron ke rekap kelas.</p>
<?php layout_selesai(); ?>
