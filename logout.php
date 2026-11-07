<?php
require_once __DIR__ . '/includes/init.php';

logout_user();
session_start();
set_flash('info', 'Anda telah berhasil keluar.');
redirect('login.php');
