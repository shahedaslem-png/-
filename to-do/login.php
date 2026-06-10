<?php
session_start();
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmt = $conn->prepare("SELECT * FROM Users WHERE username=?");
    $stmt->bind_param("s", $_POST['username']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header("Location: /todo/dashboard.php");
        exit;
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تسجيل الدخول - نظام المهام</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>📋 تسجيل الدخول</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="👤 اسم المستخدم" required>
        <input type="password" name="password" placeholder="🔒 كلمة المرور" required>
        <button type="submit">🚪 دخول</button>
    </form>
    <p>ليس لديك حساب؟ <a href="/todo/register.php">✨ إنشاء حساب جديد</a></p>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
</div>
</body>
</html>