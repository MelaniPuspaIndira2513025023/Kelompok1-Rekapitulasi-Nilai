# SmartRecap - Sistem Pengisian dan Rekapitulasi Nilai untuk Persiapan Rapor Sekolah

Aplikasi web untuk membantu **guru mata pelajaran** mengisi nilai dan **wali kelas** merekap, memvalidasi, meranking, serta mengunci nilai akhir sebelum rapor disusun. Dibuat untuk Ujian Akhir Semester (UAS) mata kuliah **Administrasi Digital**

## Pengguna Sistem

| **Wali Kelas** | Dasbor kelas, nilai non-akademik, rekap dan peringkat, kunci nilai akhir, ekspor, data master (siswa, mapel, guru), pengaturan bobot |
| **Guru Mata Pelajaran** | Dasbor mapel dan input nilai akademik **hanya untuk mapel yang ditugaskan kepadanya** |

## Fitur

**Umum**
- Registrasi akun, login, dan logout berbasis sesi dengan pembatasan hak akses per peran
- Tata letak responsif (desktop dan HP), navigasi sidebar

**Guru Mata Pelajaran**
- Dasbor: jumlah mapel, persentase kelengkapan nilai, dan status penilaian
- Input nilai Harian, UTS, UAS per siswa dengan tombol +/− atau ketik langsung
- Nilai akhir dan deskripsi capaian terhitung otomatis; pencarian siswa dan filter "Belum Lengkap"

**Wali Kelas**
- Dasbor kelas: kelengkapan nilai per mata pelajaran
- Nilai non-akademik: kedisiplinan, kerapian, akhlak, dan kehadiran (sakit, izin, alpa)
- Rekap dan peringkat: nilai akhir per mapel, rata-rata, dan peringkat (muncul setelah semua nilai lengkap)
- Kunci nilai akhir (hanya baca) dan ekspor **CSV** serta **Excel**
- **Data master (CRUD):** tambah, tampil, ubah, hapus data siswa, mata pelajaran, dan akun guru; impor data dari CSV
- Pengaturan bobot nilai (Harian/UTS/UAS) dan tampilan aturan deskripsi capaian

## Teknologi

| Bahasa sisi server | PHP 8 (PDO) |
| Basis data | MySQL / MariaDB |
| Antarmuka | HTML5, CSS3, JavaScript |
| Sistem grid | Bootstrap 5.3.3 (modul grid saja) |
| Font | Inter (Google Fonts) |
| Desain | Wireframe Figma "SmartRecap" |

## Petunjuk Penggunaan

**Sebagai wali kelas**
1. Daftar sebagai Wali Kelas (isi nama kelas, tahun ajaran, semester), lalu masuk.
2. Di **Data Master**, tambahkan siswa (manual atau impor CSV), mata pelajaran, dan akun guru; tetapkan guru pengampu pada tiap mapel.
3. Di **Pengaturan**, pilih pembobotan nilai (Harian, UTS, UAS).
4. Pantau kelengkapan di **Dasbor**, isi **Nilai Non-Akademik** setiap siswa.
5. Setelah semua nilai lengkap, buka **Rekap dan Peringkat**, periksa hasilnya, lalu klik **Kunci Nilai Akhir**.
6. Ekspor rekap dalam format CSV atau Excel.

**Sebagai guru mata pelajaran**
1. Daftar sebagai Guru, lalu minta wali kelas menetapkan mapel Anda.
2. Masuk, buka **Input Nilai Akademik**, pilih mapel.
3. Klik baris siswa, isi nilai Harian, UTS, UAS (0-100), lalu **Simpan nilai**.


