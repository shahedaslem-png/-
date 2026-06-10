<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /todo/login.php");
    exit;
}
include "db.php";

$user_id = $_SESSION['user_id'];
$result = $conn->query("SELECT * FROM Tasks WHERE user_id=$user_id");
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>لوحة المهام - نظام المهام</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>📋 مهامي اليومية</h2>
    
    <div style="margin: 20px 0;">
        <a href="/todo/add_task.php" class="btn">➕ إضافة مهمة جديدة</a>
        <a href="/todo/logout.php" class="btn" style="background: linear-gradient(135deg, #dc3545, #b02a37);">🚪 تسجيل خروج</a>
    </div>

    <?php if ($result->num_rows == 0): ?>
        <p style="color: #888; margin: 40px;">✨ لا توجد مهام حالياً. أضف مهمتك الأولى!</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>العنوان</th>
                    <th>الوصف</th>
                    <th>تاريخ الاستحقاق</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($task = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($task['title']) ?></td>
                    <td><?= htmlspecialchars($task['description']) ?></td>
                    <td><?= $task['due_date'] ?></td>
                    <td>
                        <?php if ($task['status'] == 'pending'): ?>
                            <span style="color: #f39c12;">⏳ قيد التنفيذ</span>
                        <?php else: ?>
                            <span style="color: #27ae60;">✅ مكتملة</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="/todo/edit_task.php?id=<?= $task['id'] ?>" style="color: #667eea;">✏️ تعديل</a> |
                        <a href="/todo/delete_task.php?id=<?= $task['id'] ?>" style="color: #e74c3c;" onclick="return confirm('هل أنت متأكد من حذف هذه المهمة؟')">🗑️ حذف</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>