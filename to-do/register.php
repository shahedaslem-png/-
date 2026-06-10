<?php
session_start();
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO Users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $password);
    $stmt->execute();

    header("Location: /todo/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>إنشاء حساب - نظام المهام</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>📝 إنشاء حساب جديد</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="👤 اسم المستخدم" required>
        <input type="email" name="email" placeholder="📧 البريد الإلكتروني" required>
        <input type="password" name="password" placeholder="🔒 كلمة المرور" required>
        <button type="submit">✅ تسجيل</button>
    </form>
    <p>لديك حساب؟ <a href="/todo/login.php">🔑 تسجيل دخول</a></p>
</div>
</body>
</html>