<?php
require_once __DIR__ . '/../config/auth.php';
$user = require_login(['siswa']);
$pageTitle = 'Pengajuan Izin/Sakit';

$siswa = db_one($conn, 'SELECT id FROM siswa WHERE user_id = ?', 'i', [$user['id']]);
$rows = $siswa ? db_all($conn, 'SELECT * FROM izin WHERE siswa_id = ? ORDER BY created_at DESC', 'i', [$siswa['id']]) : [];
include __DIR__ . '/layout/header.php';
?>
<?php if (!$siswa): ?>
  <div class="alert error">Akun Anda belum terhubung dengan data siswa. Hubungi admin.</div>
<?php else: ?>
<div class="card">
  <div class="card-head">
    <h2>Riwayat Pengajuan</h2>
    <button class="btn primary" type="button" data-modal-open="m-izin">+ Ajukan Baru</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(tgl_short($r['tanggal_mulai'])) ?><?= $r['tanggal_mulai'] !== $r['tanggal_selesai'] ? '<br><small class="hint">s/d ' . e(tgl_short($r['tanggal_selesai'])) . '</small>' : '' ?></td>
        <td><?= e(ucfirst($r['jenis'])) ?></td>
        <td><?= badge($r['status']) ?><?php if ($r['catatan_approval']): ?><div class="hint"><?= e($r['catatan_approval']) ?></div><?php endif; ?></td>
        <td>
          <?php if ($r['bukti_foto']): ?><a class="btn sm" target="_blank" rel="noopener" href="<?= url('uploads/izin/' . rawurlencode($r['bukti_foto'])) ?>">Bukti</a><?php endif; ?>
          <?php if ($r['status'] === 'menunggu'): ?>
            <form class="inline" method="post" action="<?= url('actions/izin.php') ?>">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn sm danger" data-confirm="Batalkan pengajuan ini?">Batalkan</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="4" class="empty">Belum ada pengajuan.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="modal" id="m-izin"><div class="modal-box">
  <h3>Ajukan Izin / Sakit</h3>
  <form method="post" action="<?= url('actions/izin.php') ?>" enctype="multipart/form-data" data-validate data-calc-duration novalidate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="ajukan">
    <div class="form-row"><label>Jenis</label>
      <select name="jenis" required><option value="sakit">Sakit</option><option value="izin">Izin</option></select></div>
    <div class="form-grid">
      <div class="form-row"><label>Tanggal Mulai</label><input type="date" name="tanggal_mulai" required value="<?= date('Y-m-d') ?>"></div>
      <div class="form-row"><label>Tanggal Selesai</label><input type="date" name="tanggal_selesai" required data-after="tanggal_mulai" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <p class="hint">Lama: <b data-duration>1 hari kerja</b> (Senin–Jumat)</p>
    <div class="form-row"><label>Alasan</label><textarea name="alasan" rows="3" required minlength="5" maxlength="500" placeholder="Jelaskan alasan Anda"></textarea></div>
    <div class="form-row"><label>Foto Bukti (surat dokter / surat izin)</label>
      <input type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required data-preview="prev">
      <div class="hint">JPG / PNG / WEBP, maksimal 2 MB.</div>
      <img id="prev" class="preview" alt="Pratinjau bukti">
    </div>
    <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn primary" type="submit">Kirim Pengajuan</button></div>
  </form>
</div></div>
<?php endif; ?>
<?php include __DIR__ . '/layout/footer.php'; ?>
