<?php
require_once '../config/auth.php'; require_login('siswa'); $judul = 'Jadwal Pelajaran';
$rs = mysqli_stmt_get_result(stmt("SELECT hari,jam,mata_pelajaran FROM jadwal WHERE id_kelas=? ORDER BY FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'),jam", [user_aktif()['id_kelas']]));
require 'layout_top.php'; ?>
<div class="panel"><div class="table-wrap"><table><tr><th>Hari</th><th>Jam</th><th>Mata pelajaran</th></tr>
<?php $n = 0; while ($r = mysqli_fetch_assoc($rs)): $n++; ?><tr><td><?= e($r['hari']) ?></td><td><?= e($r['jam']) ?></td><td><?= e($r['mata_pelajaran']) ?></td></tr><?php endwhile;
if (!$n) echo '<tr><td colspan="3">Jadwal kelas Anda belum tersedia.</td></tr>'; ?></table></div></div>
<?php require 'layout_bottom.php';
