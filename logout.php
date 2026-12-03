<?php
require_once __DIR__ . '/proses/koneksi.php';

session_unset();
session_destroy();

header('Location: login.php');
exit;
?>