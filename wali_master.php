<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_WALI);
csrf_cek();
$kelas = kelas_pengguna($u);
if (!$kelas) { exit('Anda belum ditetapkan sebagai wali kelas.'); }
$terkunci = (int)$kelas['terkunci'] === 1;

$tab = $_REQUEST['tab'] ?? 'siswa';
if (!in_array($tab, ['siswa', 'mapel', 'guru'], true)) $tab = 'siswa';
$kid = (int)$kelas['id'];

/* ---------- simpan satu data ---------- */
function simpan_master(string $tab, array $p, int $kid): string
{
    $id = (int)($p['id'] ?? 0);
    $nama = trim($p['nama'] ?? '');
    if ($nama === '') return 'Nama wajib diisi.';
    if ($tab === 'siswa') {
        $nis = trim($p['nis'] ?? '');
        if ($nis === '') return 'NIS wajib diisi.';
        $status = ($p['status'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
        $dup = row("SELECT id FROM siswa WHERE nis = ? AND id <> ?", [$nis, $id]);
        if ($dup) return 'NIS sudah terdaftar.';
        if ($id) q("UPDATE siswa SET nis = ?, nama = ?, status = ? WHERE id = ? AND kelas_id = ?", [$nis, $nama, $status, $id, $kid]);
        else q("INSERT INTO siswa (nis, nama, kelas_id, status) VALUES (?, ?, ?, ?)", [$nis, $nama, $kid, $status]);
    } elseif ($tab === 'mapel') {
        $kode = trim($p['kode'] ?? '');
        if ($kode === '') $kode = strtoupper(substr($nama, 0, 5));
        $guru = (int)($p['guru_id'] ?? 0);
        if ($guru && !row("SELECT id FROM pengguna WHERE id = ? AND peran = 'guru'", [$guru])) return 'Guru tidak valid.';
        $guru = $guru ?: null;
        if ($id) q("UPDATE mapel SET nama = ?, kode = ?, guru_id = ? WHERE id = ? AND kelas_id = ?", [$nama, $kode, $guru, $id, $kid]);
        else q("INSERT INTO mapel (nama, kode, kelas_id, guru_id) VALUES (?, ?, ?, ?)", [$nama, $kode, $kid, $guru]);
    } else {
        $pw = (string)($p['password'] ?? '');
        $dup = row("SELECT id FROM pengguna WHERE nama = ? AND peran = 'guru' AND id <> ?", [$nama, $id]);
        if ($dup) return 'Nama guru sudah terdaftar.';
        if ($id) {
            q("UPDATE pengguna SET nama = ? WHERE id = ? AND peran = 'guru'", [$nama, $id]);
            if ($pw !== '') q("UPDATE pengguna SET password = ? WHERE id = ? AND peran = 'guru'", [password_hash($pw, PASSWORD_DEFAULT), $id]);
        } else {
            if (strlen($pw) < 6) return 'Kata sandi minimal 6 karakter.';
            q("INSERT INTO pengguna (nama, password, peran) VALUES (?, ?, 'guru')", [$nama, password_hash($pw, PASSWORD_DEFAULT)]);
        }
    }
    return '';
}

function hapus_master(string $tab, int $id, int $kid): void
{
    if ($tab === 'siswa') {
        q("DELETE FROM nilai WHERE siswa_id IN (SELECT id FROM siswa WHERE id = ? AND kelas_id = ?)", [$id, $kid]);
        q("DELETE FROM non_akademik WHERE siswa_id IN (SELECT id FROM siswa WHERE id = ? AND kelas_id = ?)", [$id, $kid]);
        q("DELETE FROM siswa WHERE id = ? AND kelas_id = ?", [$id, $kid]);
    } elseif ($tab === 'mapel') {
        q("DELETE FROM nilai WHERE mapel_id IN (SELECT id FROM mapel WHERE id = ? AND kelas_id = ?)", [$id, $kid]);
        q("DELETE FROM mapel WHERE id = ? AND kelas_id = ?", [$id, $kid]);
    } else {
        q("UPDATE mapel SET guru_id = NULL WHERE guru_id = ? AND kelas_id = ?", [$id, $kid]);
        q("DELETE FROM pengguna WHERE id = ? AND peran = 'guru'", [$id]);
    }
}

function impor_csv(string $tab, string $path, int $kid): string
{
    $baris = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$baris) return 'Berkas kosong.';
    $baris[0] = preg_replace('/^\xEF\xBB\xBF/', '', $baris[0]);
    $sep = substr_count($baris[0], ';') > substr_count($baris[0], ',') ? ';' : ',';
    $ok = 0; $lewat = 0;
    foreach ($baris as $i => $ln) {
        $c = array_map('trim', str_getcsv($ln, $sep));
        if ($i === 0 && preg_match('/^(nis|nama|mapel)$/i', $c[0] ?? '')) continue;
        if ($tab === 'siswa') $p = ['nis' => $c[0] ?? '', 'nama' => $c[1] ?? '', 'status' => 'Aktif'];
        elseif ($tab === 'mapel') {
            $g = row("SELECT id FROM pengguna WHERE nama = ? AND peran = 'guru'", [$c[2] ?? '']);
            $p = ['nama' => $c[0] ?? '', 'kode' => $c[1] ?? '', 'guru_id' => $g['id'] ?? 0];
        } else $p = ['nama' => $c[0] ?? '', 'password' => $c[1] ?? ''];
        // duplikat dilewati: untuk mapel cek nama yang sama di kelas ini
        if ($tab === 'mapel' && row("SELECT id FROM mapel WHERE nama = ? AND kelas_id = ?", [$p['nama'], $kid])) { $lewat++; continue; }
        simpan_master($tab, $p, $kid) === '' ? $ok++ : $lewat++;
    }
    return "$ok baris ditambahkan, $lewat baris dilewati (duplikat atau tidak valid).";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($terkunci) {
        flash('Data master tidak dapat diubah setelah nilai akhir dikunci.', 'err');
    } elseif ($aksi === 'simpan') {
        $e = simpan_master($tab, $_POST, $kid);
        $e === '' ? flash('Data berhasil disimpan.') : flash($e, 'err');
    } elseif ($aksi === 'hapus') {
        hapus_master($tab, (int)($_POST['id'] ?? 0), $kid);
        flash('Data berhasil dihapus.');
    } elseif ($aksi === 'impor') {
        if (!isset($_FILES['berkas']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK) flash('Pilih berkas CSV terlebih dahulu.', 'err');
        else flash(impor_csv($tab, $_FILES['berkas']['tmp_name'], $kid));
    }
    redirect('wali_master.php?tab=' . $tab);
}

/* ---------- data tampilan ---------- */
$gurus = rows("SELECT * FROM pengguna WHERE peran = 'guru' ORDER BY nama");
if ($tab === 'siswa') {
    $items = rows("SELECT * FROM siswa WHERE kelas_id = ? ORDER BY nis", [$kid]);
} elseif ($tab === 'mapel') {
    $items = rows("SELECT m.*, p.nama AS guru FROM mapel m LEFT JOIN pengguna p ON p.id = m.guru_id WHERE m.kelas_id = ? ORDER BY m.id", [$kid]);
} else {
    $items = $gurus;
    foreach ($items as &$g) {
        $g['mapel'] = implode(' · ', array_column(rows("SELECT nama FROM mapel WHERE guru_id = ? AND kelas_id = ? ORDER BY id", [$g['id'], $kid]), 'nama'));
    }
    unset($g);
}
$judul = ['siswa' => 'Siswa ' . strtolower($kelas['nama']), 'mapel' => 'Mata pelajaran ' . strtolower($kelas['nama']), 'guru' => 'Akun Guru Mapel'][$tab];
$sub = [
    'siswa' => count($items) . ' siswa terdaftar · Semester ' . $kelas['semester'],
    'mapel' => count($items) . ' mapel · Guru sesuai penugasan',
    'guru' => count($items) . ' akun aktif · Akses sesuai mapel',
][$tab];
$kolom_csv = ['siswa' => 'nis, nama (kolom kelas boleh disertakan, diabaikan)', 'mapel' => 'nama, kode, nama guru', 'guru' => 'nama, kata sandi'][$tab];

layout_mulai('Data Master', 'Kelas / Data Master', 'wali_master.php');
?>
<h1 class="judul-hal">Data Master</h1>
<p class="sub-hal">Kelola siswa, mata pelajaran, dan akun guru.</p>
<?php if ($terkunci): ?><div class="status status-kuning" style="margin-top:16px"><strong>Data master terkunci</strong>Nilai akhir sudah dikunci, sehingga data tidak dapat diubah.</div><?php endif; ?>

<div class="tab">
    <a href="?tab=siswa" class="<?= $tab === 'siswa' ? 'aktif' : '' ?>">Siswa</a>
    <a href="?tab=mapel" class="<?= $tab === 'mapel' ? 'aktif' : '' ?>">Mapel</a>
    <a href="?tab=guru" class="<?= $tab === 'guru' ? 'aktif' : '' ?>">Guru Mapel</a>
</div>

<div class="kartu kartu-master">
    <div class="kepala-master">
        <div><h3><?= h($judul) ?></h3><p class="kecil"><?= h($sub) ?></p></div>
        <?php if (!$terkunci): ?>
        <div class="aksi-master">
            <button class="btn btn-putih" data-buka="modal-impor">Impor CSV</button>
            <button class="btn btn-primer" data-tambah>+ <?= $tab === 'siswa' ? 'Tambah siswa' : 'Tambah' ?></button>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($tab === 'siswa'): ?>
    <div class="tabel-bungkus"><table class="tabel">
        <thead><tr><th>NIS</th><th>Nama siswa</th><th>Kelas</th><th>Status</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($items as $s): ?>
        <tr><td class="nis"><?= h($s['nis']) ?></td><td><strong><?= h($s['nama']) ?></strong></td><td class="kecil"><?= h($kelas['nama']) ?></td>
            <td><span class="<?= $s['status'] === 'Aktif' ? 'hijau-teks' : 'abu-teks' ?>"><?= h($s['status']) ?></span></td>
            <td class="c"><?php if (!$terkunci): ?><button class="btn btn-kecil" data-ubah='<?= h(json_encode(['id' => $s['id'], 'nis' => $s['nis'], 'nama' => $s['nama'], 'status' => $s['status']])) ?>'>Ubah</button><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php else: ?>
        <?php foreach ($items as $it): ?>
        <div class="baris-master"><div><strong><?= h($it['nama']) ?></strong>
            <span class="kecil"><?= $tab === 'mapel' ? h($it['guru'] ?? 'Belum ada guru') : h($it['mapel'] !== '' ? $it['mapel'] : 'Belum mengampu mapel') ?></span></div>
            <?php if (!$terkunci): ?><button class="btn btn-kecil" data-ubah='<?= h(json_encode($tab === 'mapel'
                ? ['id' => $it['id'], 'nama' => $it['nama'], 'kode' => $it['kode'], 'guru_id' => $it['guru_id'] ?? '']
                : ['id' => $it['id'], 'nama' => $it['nama']])) ?>'>Ubah</button><?php endif; ?></div>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (!$items): ?><p class="kecil" style="padding:16px 0">Belum ada data.</p><?php endif; ?>
</div>

<?php if (!$terkunci): ?>
<div class="modal" id="modal-master"><div class="modal-isi">
    <form method="post" id="form-master">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan"><input type="hidden" name="tab" value="<?= h($tab) ?>"><input type="hidden" name="id" value="">
        <div class="modal-kepala"><h3 id="judul-master">Kelola data</h3><button type="button" class="modal-x" data-tutup aria-label="Tutup">×</button></div>
        <p class="ket">Data kelas <?= h($no = preg_replace('/\D/', '', $kelas['nama'])) ?>.</p>
        <?php if ($tab === 'siswa'): ?>
            <div class="field" style="margin-bottom:12px"><label>NIS</label><input class="input" name="nis" required></div>
            <div class="field" style="margin-bottom:12px"><label>Nama siswa</label><input class="input" name="nama" required></div>
            <div class="field" style="margin-bottom:18px"><label>Status</label><select class="input" name="status"><option>Aktif</option><option>Nonaktif</option></select></div>
        <?php elseif ($tab === 'mapel'): ?>
            <div class="field" style="margin-bottom:12px"><label>Nama mata pelajaran</label><input class="input" name="nama" required></div>
            <div class="field" style="margin-bottom:12px"><label>Singkatan (kolom rekap)</label><input class="input" name="kode" maxlength="10" placeholder="Contoh: MTK"></div>
            <div class="field" style="margin-bottom:18px"><label>Guru pengampu</label>
                <select class="input" name="guru_id"><option value="">— Belum ada —</option>
                <?php foreach ($gurus as $g): ?><option value="<?= (int)$g['id'] ?>"><?= h($g['nama']) ?></option><?php endforeach; ?></select></div>
        <?php else: ?>
            <div class="field" style="margin-bottom:12px"><label>Nama lengkap guru</label><input class="input" name="nama" required></div>
            <div class="field" style="margin-bottom:18px"><label>Kata sandi</label><input class="input" type="password" name="password" placeholder="Kosongkan jika tidak diubah" autocomplete="new-password"></div>
        <?php endif; ?>
        <button class="btn btn-primer btn-blok" type="submit">Simpan data</button>
        <button type="button" class="btn-hapus" id="hapus-master" style="display:none">Hapus data ini</button>
    </form>
</div></div>

<div class="modal" id="modal-impor"><div class="modal-isi">
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="impor"><input type="hidden" name="tab" value="<?= h($tab) ?>">
        <div class="modal-kepala"><h3>Impor data CSV</h3><button type="button" class="modal-x" data-tutup aria-label="Tutup">×</button></div>
        <p class="ket">Gunakan kolom: <?= h($kolom_csv) ?>. Baris duplikat tidak ditambahkan.</p>
        <div class="berkas"><input type="file" name="berkas" accept=".csv,text/csv" required style="width:100%;font-size:12px"></div>
        <button class="btn btn-primer btn-blok" type="submit">Impor berkas CSV</button>
    </form>
</div></div>
<?php endif; ?>
<?php layout_selesai(); ?>
