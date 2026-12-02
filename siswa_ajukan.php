<?php
require_once '../config/auth.php'; require_login('siswa'); $judul = 'Ajukan Izin/Sakit'; $id = (int)user_aktif()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $jenis = $_POST['jenis'] ?? ''; $m = $_POST['tgl_mulai'] ?? ''; $s = $_POST['tgl_selesai'] ?? ''; $al = trim($_POST['alasan'] ?? ''); $f = $_FILES['bukti'] ?? null; $err = '';
  $valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);
  if (!in_array($jenis, ['Izin', 'Sakit']) || !$valid($m) || !$valid($s) || $al === '') $err = 'Semua kolom wajib diisi dengan benar.';
  elseif ($s < $m) $err = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
  elseif ((strtotime($s) - strtotime($m)) / 86400 > 14) $err = 'Rentang izin maksimal 14 hari.';
  elseif (!$f || $f['error'] !== 0) $err = 'Bukti (foto/PDF) wajib diunggah.';
  elseif ($f['size'] > 2097152) $err = 'Ukuran bukti maksimal 2 MB.';
  else {
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][mime_content_type($f['tmp_name'])] ?? null;
    if (!$ext) $err = 'Bukti harus berupa JPG, PNG, atau PDF.';
    else {
      $nama = bin2hex(random_bytes(8)) . '.' . $ext;
      if (!move_uploaded_file($f['tmp_name'], '../uploads/' . $nama)) $err = 'Gagal mengunggah bukti.';
      else { stmt("INSERT INTO pengajuan_izin (id_user,tgl_mulai,tgl_selesai,jenis,alasan,bukti_file) VALUES (?,?,?,?,?,?)", [$id, $m, $s, $jenis, $al, $nama]); flash('Pengajuan terkirim, menunggu persetujuan wali kelas.'); }
    }
  }
  if ($err) flash($err, 'err'); header('Location: siswa_ajukan.php'); exit;
}
$rs = mysqli_stmt_get_result(stmt("SELECT * FROM pengajuan_izin WHERE id_user=? ORDER BY id_pengajuan DESC", [$id]));
require 'layout_top.php'; echo flash(); ?>
<div class="panel"><form method="post" enctype="multipart/form-data" data-validate novalidate class="grid-form"><div class="alert err" id="js-error" hidden style="grid-column:1/-1"></div>
<label>Jenis<select name="jenis" required><option value="">- Pilih -</option><option>Izin</option><option>Sakit</option></select></label>
<label>Tanggal mulai<input type="date" name="tgl_mulai" required></label><label>Tanggal selesai<input type="date" name="tgl_selesai" required></label>
<label>Alasan<input name="alasan" required></label><label>Bukti (JPG/PNG/PDF, maks 2 MB)<input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></label>
<div class="row-actions"><button class="btn btn-sm">Kirim pengajuan</button></div></form></div>
<div class="panel"><h3>Pengajuan saya</h3><div class="table-wrap"><table><tr><th>Tanggal</th><th>Jenis</th><th>Alasan</th><th>Bukti</th><th>Status</th></tr>
<?php $n = 0; while ($r = mysqli_fetch_assoc($rs)): $n++; ?><tr><td><?= e($r['tgl_mulai']) ?> s/d <?= e($r['tgl_selesai']) ?></td><td><?= e($r['jenis']) ?></td><td><?= e($r['alasan']) ?></td>
<td><a target="_blank" href="../uploads/<?= e($r['bukti_file']) ?>">Lihat</a></td><td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td></tr><?php endwhile;
if (!$n) echo '<tr><td colspan="5">Belum ada pengajuan.</td></tr>'; ?></table></div></div>
<?php require 'layout_bottom.php';
