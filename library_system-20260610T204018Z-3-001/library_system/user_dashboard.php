<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمستخدم
if (!isUser()) {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];

// إحصائيات المستخدم
$total_borrowed_stmt = $db->prepare("SELECT COUNT(*) as total FROM borrowings WHERE user_id = ?");
$total_borrowed_stmt->execute([$user_id]);
$total_borrowed = $total_borrowed_stmt->fetch()['total'];

$active_borrowings_stmt = $db->prepare("SELECT COUNT(*) as total FROM borrowings WHERE user_id = ? AND status = 'borrowed'");
$active_borrowings_stmt->execute([$user_id]);
$active_borrowings = $active_borrowings_stmt->fetch()['total'];

$returned_books_stmt = $db->prepare("SELECT COUNT(*) as total FROM borrowings WHERE user_id = ? AND status = 'returned'");
$returned_books_stmt->execute([$user_id]);
$returned_books = $returned_books_stmt->fetch()['total'];

// جلب إجمالي عدد الكتب
$total_books_stmt = $db->query("SELECT COUNT(*) as total FROM books");
$total_books = $total_books_stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الطالب - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📚 نظام إدارة المكتبة</h1>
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
        
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <h3><?php echo $total_books; ?></h3>
                <p>📖 إجمالي الكتب المتاحة</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $active_borrowings; ?></h3>
                <p>📤 الكتب المستعارة حالياً</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $returned_books; ?></h3>
                <p>✅ الكتب المرتجعة</p>
            </div>
            
            <div class="stat-card">
                <h3><?php echo $total_borrowed; ?></h3>
                <p>📊 إجمالي الاستعارات</p>
            </div>
        </div>
        
        <!-- Current Borrowings -->
        <div class="card">
            <h2>📋 استعاراتك الحالية</h2>
            
            <?php
            $stmt = $db->prepare("
                SELECT b.*, bk.title as book_title, bk.author
                FROM borrowings b
                JOIN books bk ON b.book_id = bk.book_id
                WHERE b.user_id = ? AND b.status = 'borrowed'
                ORDER BY b.borrow_date DESC
            ");
            $stmt->execute([$user_id]);
            $borrowings = $stmt->fetchAll();
            
            if (count($borrowings) > 0) {
                echo '<div class="table-container">';
                echo '<table>';
                echo '<thead>';
                echo '<tr>';
                echo '<th>#</th>';
                echo '<th>عنوان الكتاب</th>';
                echo '<th>المؤلف</th>';
                echo '<th>تاريخ الاستعارة</th>';
                echo '<th>تاريخ الاستحقاق</th>';
                echo '<th>الحالة</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                
                foreach ($borrowings as $index => $borrowing) {
                    $is_overdue = strtotime($borrowing['due_date']) < time();
                    $status_text = $is_overdue ? 'متأخر' : 'نشط';
                    $status_class = $is_overdue ? 'danger' : 'warning';
                    
                    echo '<tr>';
                    echo '<td>' . ($index + 1) . '</td>';
                    echo '<td>' . htmlspecialchars($borrowing['book_title']) . '</td>';
                    echo '<td>' . htmlspecialchars($borrowing['author']) . '</td>';
                    echo '<td>' . $borrowing['borrow_date'] . '</td>';
                    echo '<td>' . $borrowing['due_date'] . '</td>';
                    echo '<td><span class="alert alert-' . $status_class . '">' . $status_text . '</span></td>';
                    echo '</tr>';
                }
                
                echo '</tbody>';
                echo '</table>';
                echo '</div>';
            } else {
                echo '<p>ليس لديك أي استعارات نشطة حالياً</p>';
                echo '<a href="browse_books.php" class="btn btn-primary">تصفح الكتب</a>';
            }
            ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <h2>⚡ إجراءات سريعة</h2>
            <div class="action-buttons">
                <a href="browse_books.php" class="btn btn-primary">📖 تصفح الكتب</a>
                <a href="my_borrowings.php" class="btn btn-info">📋 عرض جميع استعاراتي</a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
