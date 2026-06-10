<?php
require_once 'config.php';

// تسجيل الخروج
session_destroy();
redirect('index.php');
?>
