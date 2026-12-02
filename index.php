<?php
require_once 'config/auth.php';
header('Location: ' . (user_aktif() ? home_by_role(user_aktif()['role']) : 'login.php'));
