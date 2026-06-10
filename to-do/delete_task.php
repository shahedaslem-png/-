<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /todo/login.php");
    exit();
}

$id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("DELETE FROM Tasks WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

header("Location: /todo/dashboard.php");
exit();
?>