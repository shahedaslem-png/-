<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمستخدم
if (!isUser()) {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];
$message = '';

// استعارة كتاب
if (isset($_GET['borrow'])) {
    $book_id = $_GET['borrow'];
    
    // التحقق من توفر الكتاب
    $stmt = $db->prepare("SELECT * FROM books WHERE book_id = ? AND available_quantity > 0");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();
    
    if ($book) {
        // التحقق من عدم وجود استعارة نشطة لنفس الكتاب
        $stmt = $db->prepare("SELECT * FROM borrowings WHERE user_id = ? AND book_id = ? AND status = 'borrowed'");
        $stmt->execute([$user_id, $book_id]);
        
        if ($stmt->rowCount() > 0) {
            $message = showMessage('لديك استعارة نشطة لهذا الكتاب بالفعل', 'warning');
        } else {
            // إضافة استعارة جديدة
            $borrow_date = date('Y-m-d');
            $due_date = date('Y-m-d', strtotime('+14 days')); // 14 يوم
            
            $stmt = $db->prepare("INSERT INTO borrowings (user_id, book_id, borrow_date, due_date, status) VALUES (?, ?, ?, ?, 'borrowed')");
            if ($stmt->execute([$user_id, $book_id, $borrow_date, $due_date])) {
                // تقليل الكمية المتاحة
                $stmt = $db->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE book_id = ?");
                $stmt->execute([$book_id]);
                
                $message = showMessage('تمت استعارة الكتاب بنجاح! تاريخ الإرجاع: ' . $due_date, 'success');
            } else {
                $message = showMessage('حدث خطأ أثناء استعارة الكتاب', 'danger');
            }
        }
    } else {
        $message = showMessage('الكتاب غير متوفر حالياً', 'danger');
    }
}

// البحث عن كتب
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';

$query = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR author LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
}

$query .= " ORDER BY title";

$stmt = $db->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll();

// جلب جميع التصنيفات
$categories_stmt = $db->query("SELECT DISTINCT category FROM books ORDER BY category");
$categories = $categories_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تصفح الكتب - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📚 تصفح الكتب</h1>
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
        
        <?php echo $message; ?>
        
        <!-- Search and Filter -->
        <div class="card">
            <h2>🔍 البحث والتصفية</h2>
            <form method="GET" action="">
                <div class="form-group">
                    <label for="search">البحث بالعنوان أو المؤلف:</label>
                    <input type="text" name="search" id="search" placeholder="ابحث عن كتاب..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group">
                    <label for="category">التصنيف:</label>
                    <select name="category" id="category">
                        <option value="">جميع التصنيفات</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category == $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-info">بحث</button>
                <?php if (!empty($search) || !empty($category)): ?>
                    <a href="browse_books.php" class="btn btn-secondary">إلغاء التصفية</a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Books List -->
        <div class="card">
            <h2>📖 قائمة الكتب</h2>
            
            <?php if (count($books) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>العنوان</th>
                                <th>المؤلف</th>
                                <th>التصنيف</th>
                                <th>سنة النشر</th>
                                <th>الكمية المتاحة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $index => $book): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td><?php echo htmlspecialchars($book['category']); ?></td>
                                    <td><?php echo $book['publication_year']; ?></td>
                                    <td>
                                        <?php if ($book['available_quantity'] > 0): ?>
                                            <span class="alert alert-success"><?php echo $book['available_quantity']; ?></span>
                                        <?php else: ?>
                                            <span class="alert alert-danger">غير متوفر</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($book['available_quantity'] > 0): ?>
                                            <?php
                                            // التحقق من وجود استعارة نشطة
                                            $check_stmt = $db->prepare("SELECT * FROM borrowings WHERE user_id = ? AND book_id = ? AND status = 'borrowed'");
                                            $check_stmt->execute([$user_id, $book['book_id']]);
                                            
                                            if ($check_stmt->rowCount() > 0): ?>
                                                <span class="alert alert-warning">مستعار</span>
                                            <?php else: ?>
                                                <a href="browse_books.php?borrow=<?php echo $book['book_id']; ?>" class="btn btn-primary" onclick="return confirm('هل تريد استعارة هذا الكتاب؟')">📤 استعارة</a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled>غير متوفر</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لا توجد كتب متاحة حالياً</p>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
