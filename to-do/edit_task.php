<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /todo/login.php");
    exit();
}

$id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM Tasks WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$task = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE Tasks SET title=?, description=?, due_date=?, status=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssssii", $title, $description, $due_date, $status, $id, $user_id);
    $stmt->execute();

    header("Location: /todo/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تعديل مهمة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>تعديل المهمة</h2>
    <form method="POST">
        <input type="text" name="title" value="<?= htmlspecialchars($task['title']) ?>" required>
        <textarea name="description"><?= htmlspecialchars($task['description']) ?></textarea>
        <input type="date" name="due_date" value="<?= $task['due_date'] ?>" required>
        <select name="status">
            <option value="pending" <?= $task['status']=='pending'?'selected':'' ?>>قيد التنفيذ</option>
            <option value="completed" <?= $task['status']=='completed'?'selected':'' ?>>مكتملة</option>
        </select>
        <button type="submit">حفظ التعديلات</button>
    </form>
</div>
</body>
</html>