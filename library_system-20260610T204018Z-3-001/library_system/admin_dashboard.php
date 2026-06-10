<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمشرف
if (!isAdmin()) {
    redirect('index.php');
}

// إحصائيات النظام
$total_books_stmt = $db->query("SELECT COUNT(*) as total FROM books");
$total_books = $total_books_stmt->fetch()['total'];

$total_users_stmt = $db->query("SELECT COUNT(*) as total FROM users");
$total_users = $total_users_stmt->fetch()['total'];

$active_borrowings_stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE status = 'borrowed'");
$active_borrowings = $active_borrowings_stmt->fetch()['total'];

$returned_books_stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE status = 'returned'");
$returned_books = $returned_books_stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المشرف - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📚 نظام إدارة المكتبة</h1>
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
        
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <h3><?php echo $total_books; ?></h3>
                <p>📖 إجمالي الكتب</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $total_users; ?></h3>
                <p>👥 إجمالي المستخدمين</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $active_borrowings; ?></h3>
                <p>📤 الكتب المستعارة</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $returned_books; ?></h3>
                <p>✅ الكتب المرتجعة</p>
            </div>
        </div>
        
        <!-- Recent Borrowings -->
        <div class="card">
            <h2>📋 آخر عمليات الاستعارة</h2>
            
            <?php
            $stmt = $db->query("
                SELECT b.*, u.full_name as user_name, bk.title as book_title 
                FROM borrowings b
                JOIN users u ON b.user_id = u.user_id
                JOIN books bk ON b.book_id = bk.book_id
                ORDER BY b.borrow_date DESC
                LIMIT 10
            ");
            $borrowings = $stmt->fetchAll();
            
            if (count($borrowings) > 0) {
                echo '<div class="table-container">';
                echo '<table>';
                echo '<thead>';
                echo '<tr>';
                echo '<th>#</th>';
                echo '<th>اسم المستخدم</th>';
                echo '<th>عنوان الكتاب</th>';
                echo '<th>تاريخ الاستعارة</th>';
                echo '<th>تاريخ الاستحقاق</th>';
                echo '<th>الحالة</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                
                foreach ($borrowings as $index => $borrowing) {
                    $status_text = $borrowing['status'] == 'borrowed' ? 'مستعار' : 'مرتجع';
                    $status_class = $borrowing['status'] == 'borrowed' ? 'warning' : 'success';
                    
                    echo '<tr>';
                    echo '<td>' . ($index + 1) . '</td>';
                    echo '<td>' . htmlspecialchars($borrowing['user_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($borrowing['book_title']) . '</td>';
                    echo '<td>' . $borrowing['borrow_date'] . '</td>';
                    echo '<td>' . $borrowing['due_date'] . '</td>';
                    echo '<td><span class="alert alert-' . $status_class . '">' . $status_text . '</span></td>';
                    echo '</tr>';
                }
                
                echo '</tbody>';
                echo '</table>';
                echo '</div>';
            } else {
                echo '<p>لا توجد عمليات استعارة حالياً</p>';
            }
            ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
