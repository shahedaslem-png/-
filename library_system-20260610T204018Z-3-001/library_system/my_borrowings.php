<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمستخدم
if (!isUser()) {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];

// تصفية حسب الحالة
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

if ($filter == 'borrowed') {
    $stmt = $db->prepare("
        SELECT b.*, bk.title as book_title, bk.author
        FROM borrowings b
        JOIN books bk ON b.book_id = bk.book_id
        WHERE b.user_id = ? AND b.status = 'borrowed'
        ORDER BY b.borrow_date DESC
    ");
} elseif ($filter == 'returned') {
    $stmt = $db->prepare("
        SELECT b.*, bk.title as book_title, bk.author
        FROM borrowings b
        JOIN books bk ON b.book_id = bk.book_id
        WHERE b.user_id = ? AND b.status = 'returned'
        ORDER BY b.return_date DESC
    ");
} else {
    $stmt = $db->prepare("
        SELECT b.*, bk.title as book_title, bk.author
        FROM borrowings b
        JOIN books bk ON b.book_id = bk.book_id
        WHERE b.user_id = ?
        ORDER BY b.borrow_date DESC
    ");
}

$stmt->execute([$user_id]);
$borrowings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعاراتي - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📋 استعاراتي</h1>
            <div class="user-info">
                <span>مرحباً، <?php echo $_SESSION['user_name']; ?></span>
                <a href="logout.php" class="btn btn-danger">تسجيل الخروج</a>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="nav">
            <ul>
                <li><a href="user_dashboard.php">الرئيسية</a></li>
                <li><a href="browse_books.php">تصفح الكتب</a></li>
                <li><a href="my_borrowings.php">استعاراتي</a></li>
            </ul>
        </div>
        
        <!-- Filter Options -->
        <div class="card">
            <h2>🔍 تصفية حسب الحالة</h2>
            <div class="action-buttons">
                <a href="my_borrowings.php?filter=all" class="btn <?php echo $filter == 'all' ? 'btn-primary' : 'btn-secondary'; ?>">الكل</a>
                <a href="my_borrowings.php?filter=borrowed" class="btn <?php echo $filter == 'borrowed' ? 'btn-warning' : 'btn-secondary'; ?>">المستعارة</a>
                <a href="my_borrowings.php?filter=returned" class="btn <?php echo $filter == 'returned' ? 'btn-success' : 'btn-secondary'; ?>">المرتجعة</a>
            </div>
        </div>
        
        <!-- Borrowings List -->
        <div class="card">
            <h2>📖 سجل الاستعارات</h2>
            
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
                                $is_overdue = false;
                                if ($borrowing['status'] == 'borrowed' && strtotime($borrowing['due_date']) < time()) {
                                    $is_overdue = true;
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
                
                <?php
                // عرض رسائل تحذيرية للكتب المتأخرة
                $overdue_stmt = $db->prepare("
                    SELECT COUNT(*) as total 
                    FROM borrowings 
                    WHERE user_id = ? AND status = 'borrowed' AND due_date < CURDATE()
                ");
                $overdue_stmt->execute([$user_id]);
                $overdue_count = $overdue_stmt->fetch()['total'];
                
                if ($overdue_count > 0): ?>
                    <div style="margin-top: 20px;">
                        <?php echo showMessage('لديك ' . $overdue_count . ' كتاب/كتب متأخرة. الرجاء إرجاعها في أقرب وقت!', 'danger'); ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <p>ليس لديك أي استعارات</p>
                <a href="browse_books.php" class="btn btn-primary">تصفح الكتب</a>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
