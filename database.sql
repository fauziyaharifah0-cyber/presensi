-- Database Opsi C: Sistem Presensi & Pengajuan Izin/Sakit Siswa
DROP DATABASE IF EXISTS db_presensiizin2;
CREATE DATABASE db_presensiizin2 CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_presensiizin2;

CREATE TABLE tahun_ajaran (
  id_tahun INT(11) AUTO_INCREMENT PRIMARY KEY,
  tahun VARCHAR(9) NOT NULL,
  semester ENUM('Ganjil','Genap') NOT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE kelas (
  id_kelas INT(11) AUTO_INCREMENT PRIMARY KEY,
  nama_kelas VARCHAR(30) NOT NULL,
  wali_kelas INT(11) NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id_user INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_kelas INT(11) NULL,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','wali_kelas','siswa') NOT NULL DEFAULT 'siswa',
  status TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

ALTER TABLE kelas ADD CONSTRAINT fk_kelas_wali
  FOREIGN KEY (wali_kelas) REFERENCES users(id_user) ON DELETE SET NULL ON UPDATE CASCADE;

CREATE TABLE jadwal (
  id_jadwal INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_kelas INT(11) NOT NULL,
  id_tahun INT(11) NOT NULL,
  hari VARCHAR(10) NOT NULL,
  mata_pelajaran VARCHAR(100) NOT NULL,
  jam VARCHAR(20) NOT NULL,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (id_tahun) REFERENCES tahun_ajaran(id_tahun) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE presensi (
  id_presensi INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_user INT(11) NOT NULL,
  id_jadwal INT(11) NOT NULL,
  tanggal DATE NOT NULL,
  status ENUM('Hadir','Izin','Sakit','Alfa') NOT NULL,
  keterangan TEXT NULL,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (id_jadwal) REFERENCES jadwal(id_jadwal) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengajuan_izin (
  id_pengajuan INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_user INT(11) NOT NULL,
  id_verifikator INT(11) NULL,
  tgl_mulai DATE NOT NULL,
  tgl_selesai DATE NOT NULL,
  jenis ENUM('Izin','Sakit') NOT NULL,
  alasan VARCHAR(255) NULL,
  bukti_file VARCHAR(255) NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (id_verifikator) REFERENCES users(id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ===== DATA SAMPEL =====
-- Login: admin/admin123 | wali1/wali123 | siswa1,siswa2/siswa123
INSERT INTO tahun_ajaran VALUES (1,'2026/2027','Ganjil',1);
INSERT INTO kelas (id_kelas,nama_kelas) VALUES (1,'XI PPLG 1'),(2,'XI PPLG 2');
INSERT INTO users (id_user,id_kelas,nama,username,password,role) VALUES
(1,NULL,'Admin Kurikulum','admin','$2y$10$SPsrlt1xSHs/VY5OM3qGnumkb3C4xjKl6R/YNKvoAvGDPS223u.u.','admin'),
(2,NULL,'Siska Rahmadani, M.Kom.','wali1','$2y$10$apF1JsU7tjDPsiAi1BJugeUiwxmz/9/ZRKlbRsall/0Eks3xFoP/W','wali_kelas'),
(3,1,'Fauziyah Arifah','siswa1','$2y$10$tZOrSXzPn7o78Wwwttojo.g/m.CT4V2vnT5Ik2wkizy.dM8RTQ0kO','siswa'),
(4,1,'Andi Prasetyo','siswa2','$2y$10$tZOrSXzPn7o78Wwwttojo.g/m.CT4V2vnT5Ik2wkizy.dM8RTQ0kO','siswa');
UPDATE kelas SET wali_kelas=2 WHERE id_kelas=1;
INSERT INTO jadwal (id_kelas,id_tahun,hari,mata_pelajaran,jam) VALUES
(1,1,'Senin','Pemrograman Web','07:00-09:30'),
(1,1,'Selasa','Basis Data','07:00-09:30'),
(1,1,'Rabu','Pemrograman Berorientasi Objek','09:45-12:15');
INSERT INTO presensi (id_user,id_jadwal,tanggal,status,keterangan) VALUES
(3,1,CURDATE(),'Hadir',NULL),(4,1,CURDATE(),'Sakit','Demam'),
(3,2,DATE_SUB(CURDATE(),INTERVAL 1 DAY),'Hadir',NULL),(4,2,DATE_SUB(CURDATE(),INTERVAL 1 DAY),'Alfa',NULL);
INSERT INTO pengajuan_izin (id_user,tgl_mulai,tgl_selesai,jenis,alasan,status) VALUES
(4,CURDATE(),CURDATE(),'Sakit','Demam, istirahat di rumah','Menunggu');
