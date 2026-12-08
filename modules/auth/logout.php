<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
logout_user($pdo);
session_start();
set_flash('info', 'Anda telah keluar dari akun.');
redirect('modules/auth/login.php');

