<?php
require_once __DIR__ . '/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function user_aktif() { return $_SESSION['user'] ?? null; }
function scalar($sql) { global $conn; $r = mysqli_query($conn, $sql); return $r ? (int)mysqli_fetch_row($r)[0] : 0; }
function home_by_role($role) {
  $m = ['admin' => 'views/dashboard_admin.php', 'wali_kelas' => 'views/dashboard_wali.php', 'siswa' => 'views/dashboard_siswa.php'];
  return $m[$role] ?? 'login.php';
}
// Session guard: dipanggil di awal setiap halaman internal (folder views/)
function require_login($roles) {
  if (!user_aktif()) { header('Location: ../login.php'); exit; }
  if (!in_array(user_aktif()['role'], (array)$roles)) { header('Location: ../' . home_by_role(user_aktif()['role'])); exit; }
}

function kelas_wali() { return scalar("SELECT id_kelas FROM kelas WHERE wali_kelas=" . (int)user_aktif()['id'] . " LIMIT 1"); }
function hari_ini() { return ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][date('N')]; }
function flash($m = null, $t = 'ok') {
  if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return; }
  if (!isset($_SESSION['flash'])) return '';
  [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']);
  return '<div class="alert ' . $t . '">' . e($m) . '</div>';
}
function opsi($sql) { global $conn; $o = []; $q = mysqli_query($conn, $sql); while ($r = mysqli_fetch_row($q)) $o[$r[0]] = $r[1]; return $o; }
function stmt($sql, $params = []) {
  global $conn; $st = mysqli_prepare($conn, $sql);
  if ($params) mysqli_stmt_bind_param($st, str_repeat('s', count($params)), ...$params);
  mysqli_stmt_execute($st); return $st;
}
// Izin/sakit yang disetujui otomatis menjadi presensi pada jadwal kelas di rentang tanggal tsb
function terapkan_presensi($p) {
  global $conn; $hari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  for ($d = strtotime($p['tgl_mulai']); $d <= strtotime($p['tgl_selesai']); $d += 86400) {
    $n = date('N', $d); if (!isset($hari[$n])) continue; $tgl = date('Y-m-d', $d);
    $js = mysqli_query($conn, "SELECT id_jadwal FROM jadwal WHERE id_kelas=" . (int)$p['id_kelas'] . " AND hari='" . $hari[$n] . "'");
    while ($j = mysqli_fetch_row($js)) {
      stmt("DELETE FROM presensi WHERE id_user=? AND id_jadwal=? AND tanggal=?", [$p['id_user'], $j[0], $tgl]);
      stmt("INSERT INTO presensi (id_user,id_jadwal,tanggal,status,keterangan) VALUES (?,?,?,?,?)", [$p['id_user'], $j[0], $tgl, $p['jenis'], 'Pengajuan #' . $p['id_pengajuan']]);
    }
  }
}
