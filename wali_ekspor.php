<?php
require_once __DIR__ . '/fungsi.php';
$u = wajib(PERAN_WALI);
$kelas = kelas_pengguna($u);
if (!$kelas || (int)$kelas['terkunci'] !== 1) { flash('Kunci nilai akhir terlebih dahulu sebelum mengekspor.', 'err'); redirect('wali_rekap.php'); }

$rk = rekap($kelas);
$format = ($_GET['format'] ?? 'csv') === 'xls' ? 'xls' : 'csv';
$nama_berkas = 'rekap_' . preg_replace('/[^a-z0-9]+/i', '_', strtolower($kelas['nama'])) . '_' . str_replace('/', '-', $kelas['tahun_ajaran']);

$kepala = array_merge(['Peringkat', 'NIS', 'Nama'], array_map(fn($m) => $m['nama'], $rk['mapel']), ['Rata-rata']);
$data = [];
$urut = $rk['baris'];
usort($urut, fn($a, $b) => ($a['rank'] ?? 999) <=> ($b['rank'] ?? 999));
foreach ($urut as $br) {
    $data[] = array_merge([$br['rank'], $br['siswa']['nis'], $br['siswa']['nama']], array_map(fn($m) => $br['nilai'][$m['id']], $rk['mapel']), [$br['rata']]);
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nama_berkas . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, $kepala);
    foreach ($data as $d) fputcsv($out, $d);
    fclose($out);
    exit;
}

// Excel: tabel HTML yang dibuka langsung oleh Excel/LibreOffice (rekap + non-akademik)
$non = [];
foreach (rows("SELECT n.* FROM non_akademik n JOIN siswa s ON s.id = n.siswa_id WHERE s.kelas_id = ?", [$kelas['id']]) as $r) $non[$r['siswa_id']] = $r;
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_berkas . '.xls"');
echo "\xEF\xBB\xBF";
?>
<html><head><meta charset="utf-8"></head><body>
<h3>Rekap Nilai Akhir <?= h($kelas['nama']) ?> · Semester <?= h($kelas['semester']) ?> <?= h($kelas['tahun_ajaran']) ?></h3>
<p>Bobot: Harian <?= $rk['bobot']['harian'] ?>% · UTS <?= $rk['bobot']['uts'] ?>% · UAS <?= $rk['bobot']['uas'] ?>%</p>
<table border="1">
<tr><?php foreach ($kepala as $k): ?><th><?= h($k) ?></th><?php endforeach; ?></tr>
<?php foreach ($data as $d): ?><tr><?php foreach ($d as $i => $c): ?><td<?= $i === 1 ? ' style="mso-number-format:\'@\'"' : '' ?>><?= h($c) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</table>
<h3>Nilai Non-Akademik</h3>
<table border="1">
<tr><th>NIS</th><th>Nama</th><th>Kedisiplinan</th><th>Kerapian</th><th>Akhlak</th><th>Sakit</th><th>Izin</th><th>Alpa</th></tr>
<?php foreach ($rk['baris'] as $br): $n = $non[$br['siswa']['id']] ?? []; ?>
<tr><td style="mso-number-format:'@'"><?= h($br['siswa']['nis']) ?></td><td><?= h($br['siswa']['nama']) ?></td><td><?= h($n['kedisiplinan'] ?? '') ?></td><td><?= h($n['kerapian'] ?? '') ?></td><td><?= h($n['akhlak'] ?? '') ?></td><td><?= h($n['sakit'] ?? 0) ?></td><td><?= h($n['izin'] ?? 0) ?></td><td><?= h($n['alpa'] ?? 0) ?></td></tr>
<?php endforeach; ?>
</table>
</body></html>
