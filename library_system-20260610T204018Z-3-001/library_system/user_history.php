<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمشرف
if (!isAdmin()) {
    redirect('index.php');
}

// جلب معلومات المستخدم
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('manage_users.php');
}

// جلب سجل الاستعارات
$stmt = $db->prepare("
    SELECT b.*, bk.title as book_title, bk.author
    FROM borrowings b
    JOIN books bk ON b.book_id = bk.book_id
    WHERE b.user_id = ?
    ORDER BY b.borrow_date DESC
");
$stmt->execute([$user_id]);
$borrowings = $stmt->fetchAll();

// إحصائيات المستخدم
$total_borrowed = count($borrowings);
$active_borrowings = 0;
$returned_books = 0;
$overdue_books = 0;

foreach ($borrowings as $borrowing) {
    if ($borrowing['status'] == 'borrowed') {
        $active_borrowings++;
        if (strtotime($borrowing['due_date']) < time()) {
            $overdue_books++;
        }
    } else {
        $returned_books++;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل المستخدم - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📋 سجل المستخدم</h1>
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
        
        <!-- User Information -->
        <div class="card">
            <h2>👤 معلومات المستخدم</h2>
            <table style="width: auto;">
                <tr>
                    <td><strong>الاسم:</strong></td>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                </tr>
                <tr>
                    <td><strong>اسم المستخدم:</strong></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                </tr>
                <tr>
                    <td><strong>البريد الإلكتروني:</strong></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                </tr>
                <tr>
                    <td><strong>رقم الهاتف:</strong></td>
                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                </tr>
                <tr>
                    <td><strong>تاريخ التسجيل:</strong></td>
                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3><?php echo $total_borrowed; ?></h3>
                <p>📊 إجمالي الاستعارات</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $active_borrowings; ?></h3>
                <p>📤 الاستعارات النشطة</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $returned_books; ?></h3>
                <p>✅ الكتب المرتجعة</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $overdue_books; ?></h3>
                <p>⚠️ الكتب المتأخرة</p>
            </div>
        </div>
        
        <!-- Borrowing History -->
        <div class="card">
            <h2>📚 سجل الاستعارات</h2>
            
            <?php if (count($borrowings) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>عنوان الكتاب</th>
                                <th>المؤلف</th>
                                <th>تاريخ الاستعارة</th>
                                <th>تاريخ الاستحقاق</th>
                                <th>تاريخ الإرجاع</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrowings as $index => $borrowing): ?>
                                <?php
                                $status_text = $borrowing['status'] == 'borrowed' ? 'مستعار' : 'مرتجع';
                                $status_class = $borrowing['status'] == 'borrowed' ? 'warning' : 'success';
                                
                                // التحقق من التأخير
                                if ($borrowing['status'] == 'borrowed' && strtotime($borrowing['due_date']) < time()) {
                                    $status_text = 'متأخر';
                                    $status_class = 'danger';
                                }
                                ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($borrowing['book_title']); ?></td>
                                    <td><?php echo htmlspecialchars($borrowing['author']); ?></td>
                                    <td><?php echo $borrowing['borrow_date']; ?></td>
                                    <td><?php echo $borrowing['due_date']; ?></td>
                                    <td><?php echo $borrowing['return_date'] ? $borrowing['return_date'] : '-'; ?></td>
                                    <td><span class="alert alert-<?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لا يوجد سجل استعارات لهذا المستخدم</p>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 20px;">
            <a href="manage_users.php" class="btn btn-secondary">← العودة لقائمة المستخدمين</a>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
