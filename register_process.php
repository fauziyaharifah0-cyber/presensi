<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

function kembali(array $errors, array $old = []): void {
    $_SESSION['reg_errors'] = $errors;
    $_SESSION['reg_old']    = $old;
    header('Location: ../views/register.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../views/register.php');
    exit;
}

// Validasi CSRF
if (!isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    kembali(['Permintaan tidak valid. Silakan coba lagi.']);
}

$nama       = trim($_POST['nama'] ?? '');
$username   = trim($_POST['username'] ?? '');
$id_kelas   = (int)($_POST['id_kelas'] ?? 0);
$password   = $_POST['password'] ?? '';
$konfirmasi = $_POST['konfirmasi'] ?? '';
$old        = ['nama' => $nama, 'username' => $username, 'id_kelas' => $id_kelas];

// Validasi server-side
$errors = [];
if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
    $errors[] = 'Nama harus 3-100 karakter.';
}
if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $username)) {
    $errors[] = 'Username 4-50 karakter (huruf, angka, underscore).';
}
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    $errors[] = 'Password minimal 8 karakter dan mengandung huruf serta angka.';
}
if ($password !== $konfirmasi) {
    $errors[] = 'Konfirmasi password tidak sama.';
}

// Cek kelas valid
if ($id_kelas <= 0) {
    $errors[] = 'Kelas wajib dipilih.';
} else {
    $stmt = $conn->prepare('SELECT 1 FROM kelas WHERE id_kelas = ?');
    $stmt->bind_param('i', $id_kelas);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        $errors[] = 'Kelas tidak ditemukan.';
    }
    $stmt->close();
}

// Cek username belum dipakai
if (!$errors) {
    $stmt = $conn->prepare('SELECT 1 FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        $errors[] = 'Username sudah digunakan.';
    }
    $stmt->close();
}

if ($errors) {
    kembali($errors, $old);
}

// Role dipaksa 'siswa' dari server, bukan dari input pengguna
$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'siswa';

try {
    $stmt = $conn->prepare(
        'INSERT INTO users (id_kelas, nama, username, password, role) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('issss', $id_kelas, $nama, $username, $hash, $role);
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    kembali(['Terjadi kesalahan saat menyimpan data.'], $old);
}

unset($_SESSION['csrf']);
$_SESSION['flash_success'] = 'Registrasi berhasil. Silakan login.';
header('Location: ../views/login.php');
exit;