<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمشرف
if (!isAdmin()) {
    redirect('index.php');
}

$message = '';

// إرجاع كتاب
if (isset($_GET['return'])) {
    $borrowing_id = $_GET['return'];
    
    // جلب معلومات الاستعارة
    $stmt = $db->prepare("SELECT * FROM borrowings WHERE borrowing_id = ?");
    $stmt->execute([$borrowing_id]);
    $borrowing = $stmt->fetch();
    
    if ($borrowing) {
        // تحديث حالة الاستعارة
        $stmt = $db->prepare("UPDATE borrowings SET status = 'returned', return_date = CURDATE() WHERE borrowing_id = ?");
        $stmt->execute([$borrowing_id]);
        
        // زيادة الكمية المتاحة من الكتاب
        $stmt = $db->prepare("UPDATE books SET available_quantity = available_quantity + 1 WHERE book_id = ?");
        $stmt->execute([$borrowing['book_id']]);
        
        $message = showMessage('تم إرجاع الكتاب بنجاح', 'success');
    }
}

// جلب جميع الاستعارات
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

if ($filter == 'borrowed') {
    $stmt = $db->query("
        SELECT b.*, u.full_name as user_name, u.phone, bk.title as book_title, bk.author
        FROM borrowings b
        JOIN users u ON b.user_id = u.user_id
        JOIN books bk ON b.book_id = bk.book_id
        WHERE b.status = 'borrowed'
        ORDER BY b.borrow_date DESC
    ");
} elseif ($filter == 'returned') {
    $stmt = $db->query("
        SELECT b.*, u.full_name as user_name, u.phone, bk.title as book_title, bk.author
        FROM borrowings b
        JOIN users u ON b.user_id = u.user_id
        JOIN books bk ON b.book_id = bk.book_id
        WHERE b.status = 'returned'
        ORDER BY b.return_date DESC
    ");
} else {
    $stmt = $db->query("
        SELECT b.*, u.full_name as user_name, u.phone, bk.title as book_title, bk.author
        FROM borrowings b
        JOIN users u ON b.user_id = u.user_id
        JOIN books bk ON b.book_id = bk.book_id
        ORDER BY b.borrow_date DESC
    ");
}
$borrowings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الاستعارات - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📤 إدارة الاستعارات</h1>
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
        
        <!-- Filter Options -->
        <div class="card">
            <h2>🔍 تصفية الاستعارات</h2>
            <div class="action-buttons">
                <a href="manage_borrowings.php?filter=all" class="btn <?php echo $filter == 'all' ? 'btn-primary' : 'btn-secondary'; ?>">الكل</a>
                <a href="manage_borrowings.php?filter=borrowed" class="btn <?php echo $filter == 'borrowed' ? 'btn-warning' : 'btn-secondary'; ?>">المستعارة</a>
                <a href="manage_borrowings.php?filter=returned" class="btn <?php echo $filter == 'returned' ? 'btn-success' : 'btn-secondary'; ?>">المرتجعة</a>
            </div>
        </div>
        
        <!-- Borrowings List -->
        <div class="card">
            <h2>📋 قائمة الاستعارات</h2>
            
            <?php if (count($borrowings) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم المستخدم</th>
                                <th>رقم الهاتف</th>
                                <th>عنوان الكتاب</th>
                                <th>المؤلف</th>
                                <th>تاريخ الاستعارة</th>
                                <th>تاريخ الاستحقاق</th>
                                <th>تاريخ الإرجاع</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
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
                                    <td><?php echo htmlspecialchars($borrowing['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($borrowing['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($borrowing['book_title']); ?></td>
                                    <td><?php echo htmlspecialchars($borrowing['author']); ?></td>
                                    <td><?php echo $borrowing['borrow_date']; ?></td>
                                    <td><?php echo $borrowing['due_date']; ?></td>
                                    <td><?php echo $borrowing['return_date'] ? $borrowing['return_date'] : '-'; ?></td>
                                    <td><span class="alert alert-<?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td>
                                        <?php if ($borrowing['status'] == 'borrowed'): ?>
                                            <a href="manage_borrowings.php?return=<?php echo $borrowing['borrowing_id']; ?>" class="btn btn-success" onclick="return confirm('هل تم إرجاع الكتاب؟')">✅ إرجاع</a>
                                        <?php else: ?>
                                            <span class="alert alert-success">تم الإرجاع</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لا توجد عمليات استعارة</p>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
