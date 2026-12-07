<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_WALI);
csrf_cek();
$kelas = kelas_pengguna($u);
if (!$kelas) { exit('Anda belum ditetapkan sebagai wali kelas.'); }
$terkunci = (int)$kelas['terkunci'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hv = (int)($_POST['harian'] ?? 0); $uv = (int)($_POST['uts'] ?? 0); $sv = (int)($_POST['uas'] ?? 0);
    if ($terkunci) flash('Pengaturan tidak dapat diubah setelah nilai akhir dikunci.', 'err');
    elseif ($hv < 0 || $uv < 0 || $sv < 0 || $hv + $uv + $sv !== 100) flash('Total bobot harus tepat 100%.', 'err');
    else {
        q("UPDATE kelas SET bobot_harian = ?, bobot_uts = ?, bobot_uas = ? WHERE id = ?", [$hv, $uv, $sv, $kelas['id']]);
        flash('Pengaturan berhasil disimpan. Nilai akhir dihitung ulang otomatis.');
    }
    redirect('wali_pengaturan.php');
}

$b = bobot($kelas);
$rentang = rentang((int)$kelas['id']);
$dis = $terkunci ? 'disabled' : '';

layout_mulai('Pengaturan', 'Kelas / Pengaturan', 'wali_pengaturan.php');
?>
<h1 class="judul-hal">Pengaturan</h1>
<p class="sub-hal">Atur bobot nilai dan deskripsi capaian.</p>

<form method="post" style="margin-top:20px">
<?= csrf_field() ?>
<input type="hidden" name="harian" id="in-harian" value="<?= $b['harian'] ?>">
<input type="hidden" name="uts" id="in-uts" value="<?= $b['uts'] ?>">
<input type="hidden" name="uas" id="in-uas" value="<?= $b['uas'] ?>">
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="kartu pad">
            <h3 style="font-size:16px">Bobot nilai akademik</h3>
            <p class="kecil" style="margin-bottom:8px">Total bobot harus tepat 100%.</p>
            <?php foreach (['harian' => 'Harian', 'uts' => 'UTS', 'uas' => 'UAS'] as $k => $lbl): ?>
            <div class="baris-bobot"><span><?= $lbl ?></span>
                <button type="button" class="kotak-bobot" id="tampil-<?= $k ?>" data-buka="modal-bobot" <?= $dis ?>><?= $b[$k] ?>%</button></div>
            <?php endforeach; ?>
            <div class="valid">✓ Total bobot: 100% · Valid</div>
        </div>
        <div class="info-ungu">
            <strong>Perubahan berlaku untuk seluruh kelas.</strong>
            Bobot dan rentang tidak dapat diubah setelah nilai akhir dikunci. Pastikan aturan telah sesuai.
        </div>
        <button class="btn btn-primer btn-blok" type="submit" <?= $dis ?>><?= $terkunci ? 'Pengaturan terkunci' : 'Simpan pengaturan' ?></button>
    </div>
    <div class="col-12 col-lg-6"><div class="kartu pad">
        <h3 style="font-size:16px">Deskripsi capaian otomatis</h3>
        <p class="kecil">Rentang 0-100 tanpa celah atau tumpang tindih.</p>
        <?php foreach ($rentang as $r): ?>
        <div class="item-rentang"><b><?= (int)$r['nilai_min'] ?>–<?= (int)$r['nilai_maks'] ?></b><div><strong><?= h($r['label']) ?></strong><span><?= h($r['teks']) ?></span></div></div>
        <?php endforeach; ?>
        <p class="kecil" style="color:var(--hijau);margin-top:14px">✓ Semua nilai memiliki tepat satu deskripsi.</p>
    </div></div>
</div>
</form>

<div class="modal" id="modal-bobot"><div class="modal-isi">
    <div class="modal-kepala"><h3>Bobot penilaian</h3><button type="button" class="modal-x" data-tutup aria-label="Tutup">×</button></div>
    <p class="ket">Pilih pembobotan. Semua pilihan berjumlah 100%.</p>
    <div class="pilihan">
        <button type="button" data-bobot="40,30,30">Harian 40% · UTS 30% · UAS 30%</button>
        <button type="button" data-bobot="50,25,25">Harian 50% · UTS 25% · UAS 25%</button>
        <button type="button" class="btn-primer" style="background:var(--primer);color:#fff" data-tutup>Tutup</button>
    </div>
    <p class="kecil">Setelah memilih, klik “Simpan pengaturan” untuk menerapkan.</p>
</div></div>
<?php layout_selesai(); ?>
