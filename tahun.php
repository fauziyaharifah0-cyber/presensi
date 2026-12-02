<?php
require_once '../config/auth.php'; require_once '../config/crud.php'; require_login('admin'); $judul = 'Kelas & Jadwal';
require 'layout_top.php';
crud(['table'=>'tahun_ajaran','pk'=>'id_tahun','title'=>'Tahun Ajaran','tabs'=>['kelas.php'=>'Kelas','jadwal.php'=>'Jadwal Pelajaran','tahun.php'=>'Tahun Ajaran'],
 'fields'=>[['name'=>'tahun','label'=>'Tahun (2026/2027)','type'=>'text','req'=>1],['name'=>'semester','label'=>'Semester','type'=>'select','opt'=>['Ganjil'=>'Ganjil','Genap'=>'Genap'],'req'=>1],['name'=>'status','label'=>'Status','type'=>'select','opt'=>['1'=>'Aktif','0'=>'Nonaktif'],'req'=>1]],
 'sql'=>"SELECT id_tahun,tahun,semester,IF(status=1,'Aktif','Nonaktif') st FROM tahun_ajaran",
 'search'=>['tahun'],'cols'=>['tahun'=>'Tahun','semester'=>'Semester','st'=>'Status']]);
require 'layout_bottom.php';
