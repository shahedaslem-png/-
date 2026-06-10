<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /todo/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $user_id = $_SESSION['user_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO Tasks (user_id, title, description, due_date, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $title, $description, $due_date, $status);
    $stmt->execute();

    header("Location: /todo/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>إضافة مهمة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>إضافة مهمة جديدة</h2>
    <form method="POST">
        <input type="text" name="title" placeholder="عنوان المهمة" required>
        <textarea name="description" placeholder="وصف المهمة"></textarea>
        <input type="date" name="due_date" required>
        <select name="status">
            <option value="pending">قيد التنفيذ</option>
            <option value="completed">مكتملة</option>
        </select>
        <button type="submit">إضافة</button>
    </form>
</div>
</body>
</html>