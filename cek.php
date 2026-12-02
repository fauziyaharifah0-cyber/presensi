<?php
require_once __DIR__ . '/config/auth.php';

echo 'PHP ' . PHP_VERSION . '<br>';
echo 'Database aktif: ' . $conn->query('SELECT DATABASE() d')->fetch_assoc()['d'] . '<br>';
echo 'Jumlah user: ' . $conn->query('SELECT COUNT(*) c FROM users')->fetch_assoc()['c'] . '<br>';

$u = $conn->query("SELECT password FROM users WHERE username='admin'")->fetch_assoc();
if (!$u) {
    echo 'User admin TIDAK ADA<br>';
} else {
    echo 'Panjang hash: ' . strlen($u['password']) . '<br>';
    echo 'Cocok dengan "password": ' . (password_verify('password', $u['password']) ? 'YA' : 'TIDAK') . '<br>';
}

if (isset($_GET['reset'])) {
    $h = $conn->real_escape_string(password_hash('password', PASSWORD_DEFAULT));
    $conn->query("UPDATE users SET password = '$h'");
    echo 'Reset selesai, baris diubah: ' . $conn->affected_rows . '<br>';
}