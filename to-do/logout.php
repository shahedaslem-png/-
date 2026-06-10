<?php
session_start();
session_destroy();
header("Location: /todo/login.php");
exit();
?>