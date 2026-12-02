<?php
require_once 'config/auth.php';
if (user_aktif()) { header('Location: ' . home_by_role(user_aktif()['role'])); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? ''); $password = $_POST['password'] ?? '';
  if ($username === '' || $password === '') {
    $error = 'Username dan password wajib diisi.';
  } else {
    $st = mysqli_prepare($conn, "SELECT id_user,nama,password,role,id_kelas,status FROM users WHERE username=? LIMIT 1");
    mysqli_stmt_bind_param($st, 's', $username); mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if ($r && $r['status'] == 1 && password_verify($password, $r['password'])) {
      session_regenerate_id(true);
      $_SESSION['user'] = ['id' => $r['id_user'], 'nama' => $r['nama'], 'role' => $r['role'], 'id_kelas' => $r['id_kelas']];
      mysqli_query($conn, "UPDATE users SET last_login=NOW() WHERE id_user=" . (int)$r['id_user']);
      header('Location: ' . home_by_role($r['role'])); exit;
    }
    $error = 'Username atau password salah.';
  }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk - SMKN 1 Depok</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="bg-sekolah auth-page">
<form class="auth-card" method="post" data-validate novalidate>
  <h1>SMKN 1 Depok</h1><p class="sub">Sistem Presensi & Pengajuan Izin/Sakit</p>
  <?php if (isset($_GET['daftar'])): ?><div class="alert ok">Akun berhasil dibuat. Silakan masuk.</div><?php endif; ?>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <div class="alert err" id="js-error" hidden></div>
  <label>Username<input type="text" name="username" required value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn" type="submit">Masuk</button>
  <p class="alt">Belum punya akun? <a href="register.php">Daftar sebagai siswa</a></p>
</form>
<script src="assets/js/validasi.js"></script></body></html>
