<?php
require_once __DIR__ . '/../config/auth.php';
$user = require_login(['admin']);
require_post('views/users.php');
$P = 'views/users.php';
$aksi = $_POST['aksi'] ?? '';
$id   = (int)($_POST['id'] ?? 0);

if ($aksi === 'simpan') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? '';
    $pass = $_POST['password'] ?? '';

    if ($nama === '' || $username === '') back($P, 'error', 'Nama dan username wajib diisi.');
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) back($P, 'error', 'Format username tidak valid.');
    if (!in_array($role, ['admin', 'wali_kelas'], true)) back($P, 'error', 'Role tidak valid.');
    if ($id === 0 && strlen($pass) < 6) back($P, 'error', 'Password minimal 6 karakter.');
    if ($pass !== '' && strlen($pass) < 6) back($P, 'error', 'Password minimal 6 karakter.');
    if (db_one($conn, 'SELECT id FROM users WHERE username = ? AND id <> ?', 'si', [$username, $id])) {
        back($P, 'error', 'Username sudah dipakai.');
    }
    try {
        if ($id > 0) {
            if (!db_one($conn, "SELECT id FROM users WHERE id = ? AND role IN ('admin','wali_kelas')", 'i', [$id])) back($P, 'error', 'Data tidak ditemukan.');
            if ($pass !== '') {
                db_exec($conn, 'UPDATE users SET nama=?, username=?, role=?, password=? WHERE id=?', 'ssssi',
                        [$nama, $username, $role, password_hash($pass, PASSWORD_DEFAULT), $id])->close();
            } else {
                db_exec($conn, 'UPDATE users SET nama=?, username=?, role=? WHERE id=?', 'sssi', [$nama, $username, $role, $id])->close();
            }
            back($P, 'success', 'Pengguna berhasil diperbarui.');
        }
        db_exec($conn, 'INSERT INTO users (nama, username, password, role) VALUES (?,?,?,?)', 'ssss',
                [$nama, $username, password_hash($pass, PASSWORD_DEFAULT), $role])->close();
        back($P, 'success', 'Pengguna berhasil ditambahkan.');
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        back($P, 'error', 'Gagal menyimpan data.');
    }
}

if ($aksi === 'hapus') {
    if ($id === $user['id']) back($P, 'error', 'Anda tidak dapat menghapus akun sendiri.');
    try {
        db_exec($conn, "DELETE FROM users WHERE id = ? AND role IN ('admin','wali_kelas')", 'i', [$id])->close();
        back($P, 'success', 'Pengguna dihapus.');
    } catch (mysqli_sql_exception $e) {
        back($P, 'error', 'Pengguna tidak dapat dihapus karena masih menjadi wali kelas.');
    }
}
redirect($P);
