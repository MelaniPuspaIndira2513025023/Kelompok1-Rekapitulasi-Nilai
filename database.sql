CREATE TABLE pengguna (
    id INT NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    peran VARCHAR(20) NOT NULL,            
    PRIMARY KEY (id),
    UNIQUE KEY uq_pengguna (nama, peran)
);

CREATE TABLE kelas (
    id INT NOT NULL AUTO_INCREMENT,
    nama VARCHAR(50) NOT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    semester VARCHAR(20) NOT NULL,
    walikelas_id INT NULL,
    terkunci TINYINT NOT NULL DEFAULT 0,
    bobot_harian INT NOT NULL DEFAULT 40,
    bobot_uts INT NOT NULL DEFAULT 30,
    bobot_uas INT NOT NULL DEFAULT 30,
    PRIMARY KEY (id)
);

CREATE TABLE siswa (
    id INT NOT NULL AUTO_INCREMENT,
    nis VARCHAR(20) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    kelas_id INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Aktif',
    PRIMARY KEY (id),
    UNIQUE KEY uq_nis (nis)
);

CREATE TABLE mapel (
    id INT NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    kode VARCHAR(20) NOT NULL,
    kelas_id INT NOT NULL,
    guru_id INT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE nilai (
    id INT NOT NULL AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    mapel_id INT NOT NULL,
    harian INT NULL,
    uts INT NULL,
    uas INT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nilai (siswa_id, mapel_id)
);

CREATE TABLE non_akademik (
    siswa_id INT NOT NULL,
    kedisiplinan VARCHAR(30) NULL,
    kerapian VARCHAR(30) NULL,
    akhlak VARCHAR(30) NULL,
    sakit INT NOT NULL DEFAULT 0,
    izin INT NOT NULL DEFAULT 0,
    alpa INT NOT NULL DEFAULT 0,
    PRIMARY KEY (siswa_id)
);

CREATE TABLE deskripsi_capaian (
    id INT NOT NULL AUTO_INCREMENT,
    kelas_id INT NOT NULL,
    nilai_min INT NOT NULL,
    nilai_maks INT NOT NULL,
    label VARCHAR(50) NOT NULL,
    teks VARCHAR(255) NOT NULL,
    PRIMARY KEY (id)
);

INSERT INTO pengguna (id, nama, password, peran) VALUES
(1, 'Ibu Rahma', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'walikelas'),
(2, 'Pak Budi', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'guru'),
(3, 'Bu Sari', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'guru'),
(4, 'Pak Ahmad', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'guru'),
(5, 'Pak Andi', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'guru'),
(6, 'Bu Dewi', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'guru'),
(7, 'Bu Lina', '$2y$10$9DX4UD6AGqqDWtHVtAJyEeg6cJArKC.z8gqqn25w9urcthN5QvEVe', 'guru');

INSERT INTO kelas (id, nama, tahun_ajaran, semester, walikelas_id) VALUES (1, 'Kelas 5', '2025/2026', 'Ganjil', 1);

INSERT INTO siswa (id, nis, nama, kelas_id, status) VALUES
(1, '005001', 'Ahmad Fauzan', 1, 'Aktif'),
(2, '005002', 'Aisyah Putri', 1, 'Aktif'),
(3, '005003', 'Bima Pratama', 1, 'Aktif'),
(4, '005004', 'Citra Lestari', 1, 'Aktif'),
(5, '005005', 'Daffa Ramadhan', 1, 'Aktif');

INSERT INTO mapel (id, nama, kode, kelas_id, guru_id) VALUES
(1, 'Matematika', 'MTK', 1, 2),
(2, 'Ilmu Pengetahuan Alam', 'IPA', 1, 2),
(3, 'Bahasa Indonesia', 'B.IND', 1, 3),
(4, 'Pendidikan Pancasila', 'PP', 1, 3),
(5, 'Pendidikan Agama', 'AGAMA', 1, 4),
(6, 'PJOK', 'PJOK', 1, 5),
(7, 'Seni Budaya', 'SENI', 1, 6),
(8, 'Bahasa Inggris', 'B.ING', 1, 7);

INSERT INTO nilai (siswa_id, mapel_id, harian, uts, uas) VALUES
(1, 1, 88, 85, 90),
(1, 2, 88, 88, 88),
(1, 3, 86, 86, 86),
(1, 4, 90, 90, 90),
(1, 5, 90, 90, 90),
(1, 6, 85, 85, 85),
(1, 7, 88, 88, 88),
(1, 8, 89, 89, 89),
(2, 1, 92, 90, 94),
(2, 2, 92, 92, 92),
(2, 3, 90, 90, 90),
(2, 4, 94, 94, 94),
(2, 5, 92, 92, 92),
(2, 6, 90, 90, 90),
(2, 7, 92, 92, 92),
(2, 8, 94, 94, 94),
(3, 1, 80, 82, 84),
(3, 2, 82, 82, 82),
(3, 3, 80, 80, 80),
(3, 4, 84, 84, 84),
(3, 5, 82, 82, 82),
(3, 6, 85, 85, 85),
(3, 7, 80, 80, 80),
(3, 8, 81, 81, 81),
(4, 1, 86, 88, 90),
(4, 2, 87, 87, 87),
(4, 3, 89, 89, 89),
(4, 4, 88, 88, 88),
(4, 5, 86, 86, 86),
(4, 6, 90, 90, 90),
(4, 7, 88, 88, 88),
(4, 8, 88, 88, 88),
(5, 1, 78, 80, NULL),
(5, 2, 80, 80, 80),
(5, 3, 78, 78, 78),
(5, 4, 82, 82, 82),
(5, 5, 80, 80, 80),
(5, 6, 78, 78, 78),
(5, 7, 82, 82, 82),
(5, 8, 80, 80, 80);

INSERT INTO non_akademik (siswa_id, kedisiplinan, kerapian, akhlak, sakit, izin, alpa) VALUES
(1, 'Baik', 'Baik', 'Baik', 1, 0, 0),
(2, 'Sangat Baik', 'Sangat Baik', 'Sangat Baik', 0, 0, 0),
(3, 'Baik', 'Cukup', 'Baik', 0, 1, 0),
(4, 'Sangat Baik', 'Baik', 'Sangat Baik', 0, 0, 0),
(5, 'Baik', 'Baik', 'Baik', 2, 0, 0);

INSERT INTO deskripsi_capaian (kelas_id, nilai_min, nilai_maks, label, teks) VALUES
(1, 90, 100, 'Sangat Baik', 'Sangat baik dalam menguasai kompetensi.'),
(1, 80, 89, 'Baik', 'Baik dalam memahami kompetensi.'),
(1, 70, 79, 'Cukup', 'Cukup dalam memahami kompetensi.'),
(1, 0, 69, 'Perlu Bimbingan', 'Perlu bimbingan pada kompetensi dasar.');
