<?php
require_once __DIR__ . '/../config/auth.php';
$user = require_login(['admin']);
$pageTitle = 'Pengguna (Admin & Wali Kelas)';

$q = trim($_GET['q'] ?? '');
$like = "%$q%";
$total = (int)db_one($conn, "SELECT COUNT(*) c FROM users WHERE role IN ('admin','wali_kelas') AND (nama LIKE ? OR username LIKE ?)", 'ss', [$like, $like])['c'];
[$page, $pages, $offset] = paginate_info($total);
$rows = db_all($conn, "SELECT id, nama, username, role, created_at FROM users
                       WHERE role IN ('admin','wali_kelas') AND (nama LIKE ? OR username LIKE ?)
                       ORDER BY role, nama LIMIT $offset, " . PER_PAGE, 'ss', [$like, $like]);
include __DIR__ . '/layout/header.php';
?>
<div class="card">
  <div class="card-head">
    <form class="toolbar" method="get" onsubmit="return false">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / username..." data-live-search>
    </form>
    <button class="btn primary" type="button" data-modal-open="m-user" data-title="Tambah Pengguna">+ Tambah Pengguna</button>
  </div>
  <div id="table-container">
    <div class="table-wrap"><table>
      <thead><tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $n => $r): ?>
        <tr>
          <td><?= $offset + $n + 1 ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['username']) ?></td>
          <td><?= e(role_label($r['role'])) ?></td>
          <td>
            <button class="btn sm" type="button" data-modal-open="m-user" data-title="Ubah Pengguna"
                    data-fill="<?= e(json_encode(['id' => $r['id'], 'nama' => $r['nama'], 'username' => $r['username'], 'role' => $r['role']])) ?>">Ubah</button>
            <?php if ((int)$r['id'] !== $user['id']): ?>
            <form class="inline" method="post" action="<?= url('actions/user.php') ?>">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn sm danger" data-confirm="Hapus pengguna <?= e($r['nama']) ?>?">Hapus</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="empty">Data tidak ditemukan.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= pagination_html($page, $pages) ?>
  </div>
</div>

<div class="modal" id="m-user"><div class="modal-box">
  <h3 data-modal-title>Tambah Pengguna</h3>
  <form method="post" action="<?= url('actions/user.php') ?>" data-validate novalidate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="">
    <div class="form-row"><label>Nama Lengkap</label><input type="text" name="nama" required maxlength="100"></div>
    <div class="form-row"><label>Username</label>
      <input type="text" name="username" required pattern="[A-Za-z0-9_.]{3,30}" data-pattern-msg="3-30 karakter: huruf, angka, titik, underscore.">
    </div>
    <div class="form-row"><label>Role</label>
      <select name="role" required><option value="wali_kelas">Wali Kelas</option><option value="admin">Admin / Kurikulum</option></select>
    </div>
    <div class="form-row"><label>Password</label>
      <input type="password" name="password" minlength="6" data-required-new autocomplete="new-password">
      <div class="hint">Saat mengubah data, kosongkan jika password tidak diganti.</div>
    </div>
    <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn primary">Simpan</button></div>
  </form>
</div></div>
<?php include __DIR__ . '/layout/footer.php'; ?>
