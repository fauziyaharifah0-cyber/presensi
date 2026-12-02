<?php
require_once '../config/auth.php'; require_once '../config/crud.php'; require_login('admin');
$role = $_GET['role'] ?? 'semua'; $judul = $role === 'siswa' ? 'Data Siswa' : 'Data Pengguna';
$f = [['name'=>'nama','label'=>'Nama lengkap','type'=>'text','req'=>1],['name'=>'username','label'=>'Username','type'=>'text','req'=>1],['name'=>'password','label'=>'Password','type'=>'password','req'=>1],
 ['name'=>'id_kelas','label'=>'Kelas','type'=>'select','opt'=>opsi("SELECT id_kelas,nama_kelas FROM kelas"),'null'=>1],
 ['name'=>'status','label'=>'Status','type'=>'select','opt'=>['1'=>'Aktif','0'=>'Nonaktif'],'req'=>1]];
$c = ['table'=>'users','pk'=>'id_user','title'=>$role === 'siswa' ? 'Siswa' : 'Pengguna','protect_self'=>1,'fields'=>$f,
 'sql'=>"SELECT u.id_user,u.nama,u.username,u.role,IF(u.status=1,'Aktif','Nonaktif') st,k.nama_kelas FROM users u LEFT JOIN kelas k ON k.id_kelas=u.id_kelas",
 'search'=>['u.nama','u.username'],'cols'=>['nama'=>'Nama','username'=>'Username','role'=>'Role','nama_kelas'=>'Kelas','st'=>'Status']];
if ($role === 'siswa') { $c['where'] = "u.role='siswa'"; $c['fixed'] = ['role'=>'siswa']; }
else array_splice($c['fields'], 3, 0, [['name'=>'role','label'=>'Role','type'=>'select','opt'=>['admin'=>'Admin/Kurikulum','wali_kelas'=>'Wali Kelas','siswa'=>'Siswa'],'req'=>1]]);
require 'layout_top.php'; crud($c); require 'layout_bottom.php';
