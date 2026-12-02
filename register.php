<?php
require_once 'config/auth.php';
if (user_aktif()) { header('Location: ' . home_by_role(user_aktif()['role'])); exit; }
$error = ''; $v = ['nama' => '', 'username' => '', 'id_kelas' => ''];
$kelas = mysqli_query($conn, "SELECT id_kelas,nama_kelas FROM kelas ORDER BY nama_kelas");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
  $pw = $_POST['password'] ?? ''; $pw2 = $_POST['konfirmasi'] ?? '';
  if ($v['nama'] === '' || $v['username'] === '' || $v['id_kelas'] === '' || $pw === '') $error = 'Semua kolom wajib diisi.';
  elseif (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $v['username'])) $error = 'Username 4-50 karakter: huruf, angka, atau underscore.';
  elseif (strlen($pw) < 6) $error = 'Password minimal 6 karakter.';
  elseif ($pw !== $pw2) $error = 'Konfirmasi password tidak sama.';
  else {
    $idk = (int)$v['id_kelas'];
    $cek = mysqli_prepare($conn, "SELECT (SELECT COUNT(*) FROM users WHERE username=?) u, (SELECT COUNT(*) FROM kelas WHERE id_kelas=?) k");
    mysqli_stmt_bind_param($cek, 'si', $v['username'], $idk); mysqli_stmt_execute($cek);
    $c = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
    if ($c['u'] > 0) $error = 'Username sudah dipakai.';
    elseif ($c['k'] == 0) $error = 'Kelas tidak valid.';
    else {
      $hash = password_hash($pw, PASSWORD_DEFAULT);
      // Registrasi publik hanya untuk role siswa
      $st = mysqli_prepare($conn, "INSERT INTO users (id_kelas,nama,username,password,role) VALUES (?,?,?,?,'siswa')");
      mysqli_stmt_bind_param($st, 'isss', $idk, $v['nama'], $v['username'], $hash);
      if (mysqli_stmt_execute($st)) { header('Location: login.php?daftar=1'); exit; }
      $error = 'Pendaftaran gagal. Coba lagi.';
    }
  }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Daftar - SMKN 1 Depok</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="bg-sekolah auth-page">
<form class="auth-card" method="post" data-validate novalidate>
  <h1>Daftar Akun Siswa</h1><p class="sub">SMKN 1 Depok</p>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <div class="alert err" id="js-error" hidden></div>
  <label>Nama lengkap<input type="text" name="nama" required value="<?= e($v['nama']) ?>"></label>
  <label>Username<input type="text" name="username" required minlength="4" value="<?= e($v['username']) ?>"></label>
  <label>Kelas<select name="id_kelas" required><option value="">Pilih kelas</option>
    <?php while ($k = mysqli_fetch_assoc($kelas)): ?>
      <option value="<?= $k['id_kelas'] ?>" <?= $v['id_kelas'] == $k['id_kelas'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
    <?php endwhile; ?></select></label>
  <label>Password<input type="password" name="password" required minlength="6"></label>
  <label>Ulangi password<input type="password" name="konfirmasi" required></label>
  <button class="btn" type="submit">Daftar</button>
  <p class="alt">Sudah punya akun? <a href="login.php">Masuk</a></p>
</form>
<script src="assets/js/validasi.js"></script></body></html>
