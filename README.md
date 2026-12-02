# Sistem Presensi & Pengajuan Izin/Sakit Siswa (Opsi C)

Capstone Project PAS — Pemrograman Web XI PPLG.
Stack: HTML5, CSS3, JavaScript Native (AJAX fetch), PHP Native (MySQLi), MySQL/MariaDB.

## Struktur Folder
```
presensi_izin/
├── database/database.sql   <- DATABASE TERPISAH dari kode (import ke MySQL)
├── config/                 <- database.php, auth.php (middleware), helpers.php
├── assets/css, assets/js   <- style.css, app.js
├── views/                  <- halaman (+ layout/header & footer)
├── actions/                <- proses POST (CRUD, approval, presensi, upload)
├── uploads/izin/           <- foto bukti izin/sakit
├── index.php  login.php  logout.php
```

## Cara Menjalankan (XAMPP / Laragon)
1. Salin folder `presensi_izin` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka phpMyAdmin > **Import** > pilih `database/database.sql` > Go.
   (file ini otomatis membuat database `db_presensi_izin` + data sampel)
3. Cek `config/database.php` (host, user, password, nama DB).
4. Jika nama folder berbeda, ubah `BASE_URL` di `config/helpers.php`.
5. Buka `http://localhost/presensi_izin/`.

## Akun Contoh (password semua: `password`)
| Role | Username |
|---|---|
| Admin / Kurikulum | `admin` |
| Wali Kelas (XI PPLG 1) | `wali1` |
| Wali Kelas (XI PPLG 2) | `wali2` |
| Siswa | `siswa1` … `siswa8` |

## Fitur per Role
- **Admin/Kurikulum**: CRUD Pengguna, Siswa, Tahun Ajaran, Kelas, Jadwal; persetujuan izin (piket); rekap semua kelas.
- **Wali Kelas**: input presensi harian kelasnya, setujui/tolak izin, rekap + cetak.
- **Siswa**: ajukan izin/sakit + upload foto bukti, pantau status, lihat jadwal & rekap pribadi.

## Pemenuhan Spesifikasi Jobsheet
| Spesifikasi | Implementasi |
|---|---|
| Struktur modular | `config/ assets/ views/ actions/` |
| Multi-role + session + middleware | `config/auth.php` → `require_login(['role'])` |
| `password_hash` / `password_verify` | `login.php`, `actions/user.php`, `actions/siswa.php` |
| Validasi server-side + error handling | semua `actions/*.php` (prepared statement, try/catch, CSRF) |
| 4–5 tabel + FK | 7 tabel: users, tahun_ajaran, kelas, siswa, jadwal, izin, presensi |
| JOIN, GROUP BY, WHERE | `views/rekap.php`, `views/kelas.php`, `views/dashboard.php` |
| Integritas transaksi | `actions/izin_approval.php`: izin disetujui → presensi Senin–Jumat terisi otomatis (transaction) |
| Workflow izin + upload foto | `views/izin_saya.php`, `actions/izin.php` (validasi MIME, ukuran 2 MB, nama acak) |
| Approval | `views/izin_approval.php` |
| Presensi & rekap % | `views/presensi.php`, `views/rekap.php` |
| Pagination | semua halaman master data |
| Validasi JS native, Live Search, Modal, Kalkulasi otomatis | `assets/js/app.js` |
| Responsif | `assets/css/style.css` (sidebar mobile, tabel scroll) |
| Laporan + filter tanggal + cetak | `views/rekap.php` (Print CSS → Cetak / Simpan PDF) |

## Pengujian Blackbox (sesuai lembar jobsheet)
1. Login password salah → alert "Username atau password salah."
2. Klik Simpan pada form kosong → JS menahan submit & fokus ke kolom kosong.
3. Ajukan izin pada tanggal yang sudah ada pengajuan aktif → ditolak dengan notifikasi.
4. Buka `/views/users.php` tanpa login → redirect ke `login.php`.
5. Login sebagai siswa lalu buka `/views/users.php` → diblokir & dialihkan ke dashboard.
