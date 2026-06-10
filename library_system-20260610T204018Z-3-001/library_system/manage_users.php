<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمشرف
if (!isAdmin()) {
    redirect('index.php');
}

$message = '';

// حذف مستخدم
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
    if ($stmt->execute([$user_id])) {
        $message = showMessage('تم حذف المستخدم بنجاح', 'success');
    } else {
        $message = showMessage('حدث خطأ أثناء حذف المستخدم', 'danger');
    }
}

// البحث عن مستخدمين
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
if (!empty($search)) {
    $stmt = $db->prepare("SELECT * FROM users WHERE full_name LIKE ? OR username LIKE ? OR email LIKE ? ORDER BY full_name");
    $search_term = "%$search%";
    $stmt->execute([$search_term, $search_term, $search_term]);
} else {
    $stmt = $db->query("SELECT * FROM users ORDER BY full_name");
}
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>👥 إدارة المستخدمين</h1>
            <div class="user-info">
                <span>مرحباً، <?php echo $_SESSION['admin_name']; ?></span>
                <a href="logout.php" class="btn btn-danger">تسجيل الخروج</a>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="nav">
            <ul>
                <li><a href="admin_dashboard.php">الرئيسية</a></li>
                <li><a href="manage_books.php">إدارة الكتب</a></li>
                <li><a href="manage_users.php">إدارة المستخدمين</a></li>
                <li><a href="manage_borrowings.php">إدارة الاستعارات</a></li>
            </ul>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Search Box -->
        <div class="card">
            <h2>🔍 البحث عن مستخدم</h2>
            <form method="GET" action="">
                <div class="form-group">
                    <input type="text" name="search" placeholder="ابحث بالاسم أو اسم المستخدم أو البريد..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <button type="submit" class="btn btn-info">بحث</button>
                <?php if (!empty($search)): ?>
                    <a href="manage_users.php" class="btn btn-secondary">إلغاء البحث</a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Users List -->
        <div class="card">
            <h2>👥 قائمة المستخدمين</h2>
            
            <?php if (count($users) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم المستخدم</th>
                                <th>الاسم الكامل</th>
                                <th>البريد الإلكتروني</th>
                                <th>رقم الهاتف</th>
                                <th>تاريخ التسجيل</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="user_history.php?user_id=<?php echo $user['user_id']; ?>" class="btn btn-info">📋 السجل</a>
                                            <a href="manage_users.php?delete=<?php echo $user['user_id']; ?>" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">🗑️ حذف</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لا يوجد مستخدمين في النظام</p>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
