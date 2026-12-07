(function () {
  // ---- modal umum ----
  function buka(id) { var m = document.getElementById(id); if (m) m.classList.add('buka'); }
  function tutup(m) { m.classList.remove('buka'); }
  window.bukaModal = buka;
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-buka]');
    if (o) { e.preventDefault(); buka(o.getAttribute('data-buka')); return; }
    if (e.target.closest('[data-tutup]')) { tutup(e.target.closest('.modal')); return; }
    if (e.target.classList.contains('modal')) tutup(e.target);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal.buka').forEach(tutup);
  });

  // ---- stepper (+ / -) ----
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-step]');
    if (!b) return;
    var inp = b.parentNode.querySelector('input');
    var maks = inp.max === '' ? 100 : parseInt(inp.max, 10);
    var v = inp.value === '' ? 0 : parseInt(inp.value, 10);
    v = Math.min(maks, Math.max(0, v + parseInt(b.getAttribute('data-step'), 10)));
    inp.value = v;
    inp.dispatchEvent(new Event('input', { bubbles: true }));
  });

  // ---- filter & pencarian tabel nilai ----
  var cari = document.getElementById('cari-siswa');
  var baris = document.querySelectorAll('#tabel-nilai tbody tr');
  var filter = 'semua';
  function terapkan() {
    var k = cari ? cari.value.toLowerCase() : '';
    baris.forEach(function (tr) {
      var cocok = tr.getAttribute('data-cari').indexOf(k) !== -1;
      if (filter === 'belum' && tr.getAttribute('data-lengkap') === '1') cocok = false;
      tr.style.display = cocok ? '' : 'none';
    });
  }
  if (cari) cari.addEventListener('input', terapkan);
  document.querySelectorAll('[data-filter]').forEach(function (c) {
    c.addEventListener('click', function () {
      filter = c.getAttribute('data-filter');
      document.querySelectorAll('[data-filter]').forEach(function (x) { x.classList.toggle('aktif', x === c); });
      terapkan();
    });
  });

  // ---- modal edit nilai ----
  var form = document.getElementById('form-nilai');
  if (form && window.BOBOT) {
    var inpH = form.elements.harian, inpU = form.elements.uts, inpS = form.elements.uas;
    function hitung() {
      var h = inpH.value, u = inpU.value, s = inpS.value;
      var el = document.getElementById('nilai-akhir'), de = document.getElementById('deskripsi-otomatis');
      if (h === '' || u === '' || s === '') {
        el.textContent = '—';
        var kurang = h === '' ? 'Harian' : (u === '' ? 'UTS' : 'UAS');
        de.textContent = 'Lengkapi nilai ' + kurang + ' terlebih dahulu.';
        return;
      }
      var a = (h * BOBOT.harian + u * BOBOT.uts + s * BOBOT.uas) / 100;
      el.textContent = a.toFixed(1).replace('.', ',');
      var n = Math.round(a), teks = '';
      RENTANG.forEach(function (r) { if (n >= r.min && n <= r.maks) teks = r.teks; });
      de.textContent = teks;
    }
    [inpH, inpU, inpS].forEach(function (i) { i.addEventListener('input', hitung); });
    document.querySelectorAll('#tabel-nilai tbody tr.klik').forEach(function (tr) {
      tr.addEventListener('click', function () {
        form.elements.siswa_id.value = tr.dataset.id;
        document.getElementById('modal-nama').textContent = tr.dataset.nama;
        document.getElementById('modal-sub').textContent = window.NAMA_MAPEL + ' · NIS ' + tr.dataset.nis;
        inpH.value = tr.dataset.h; inpU.value = tr.dataset.u; inpS.value = tr.dataset.s;
        hitung();
        buka('modal-nilai');
      });
    });
  }

  // ---- data master: isi modal "Ubah" ----
  document.querySelectorAll('[data-ubah]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = JSON.parse(b.getAttribute('data-ubah')), f = document.getElementById('form-master');
      f.reset();
      Object.keys(d).forEach(function (k) { if (f.elements[k]) f.elements[k].value = d[k]; });
      document.getElementById('judul-master').textContent = 'Ubah data';
      document.getElementById('hapus-master').style.display = '';
      buka('modal-master');
    });
  });
  document.querySelectorAll('[data-tambah]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = document.getElementById('form-master'); f.reset(); f.elements.id.value = '';
      document.getElementById('judul-master').textContent = 'Tambah data';
      document.getElementById('hapus-master').style.display = 'none';
      buka('modal-master');
    });
  });
  var hapus = document.getElementById('hapus-master');
  if (hapus) hapus.addEventListener('click', function () {
    if (confirm('Yakin hapus data ini? Nilai yang terkait ikut terhapus.')) {
      var f = document.getElementById('form-master'); f.elements.aksi.value = 'hapus'; f.submit();
    }
  });

  // ---- pengaturan bobot ----
  document.querySelectorAll('[data-bobot]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-bobot').split(',');
      ['harian', 'uts', 'uas'].forEach(function (k, i) {
        document.getElementById('in-' + k).value = v[i];
        document.getElementById('tampil-' + k).textContent = v[i] + '%';
      });
      b.closest('.modal').classList.remove('buka');
    });
  });
})();
