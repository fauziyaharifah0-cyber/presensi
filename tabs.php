<?php /** Tab navigasi untuk grup menu "Kelas & Jadwal" (khusus admin). */
$tabs = ['kelas.php' => 'Kelas', 'jadwal.php' => 'Jadwal Pelajaran', 'tahun_ajaran.php' => 'Tahun Ajaran'];
$curTab = basename($_SERVER['SCRIPT_NAME']); ?>
<div class="tabs no-print">
  <?php foreach ($tabs as $f => $l): ?><a href="<?= url('views/' . $f) ?>" class="<?= $curTab === $f ? 'active' : '' ?>"><?= e($l) ?></a><?php endforeach; ?>
</div>
