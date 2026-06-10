<?php
require_once 'config.php';

// التحقق من تسجيل الدخول كمشرف
if (!isAdmin()) {
    redirect('index.php');
}

$message = '';

// حذف كتاب
if (isset($_GET['delete'])) {
    $book_id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM books WHERE book_id = ?");
    if ($stmt->execute([$book_id])) {
        $message = showMessage('تم حذف الكتاب بنجاح', 'success');
    } else {
        $message = showMessage('حدث خطأ أثناء حذف الكتاب', 'danger');
    }
}

// إضافة كتاب جديد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_book'])) {
    $title = sanitize($_POST['title']);
    $author = sanitize($_POST['author']);
    $isbn = sanitize($_POST['isbn']);
    $category = sanitize($_POST['category']);
    $quantity = (int)$_POST['quantity'];
    $publication_year = (int)$_POST['publication_year'];
    
    if (!empty($title) && !empty($author) && $quantity > 0) {
        $stmt = $db->prepare("INSERT INTO books (title, author, isbn, category, quantity, available_quantity, publication_year) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $author, $isbn, $category, $quantity, $quantity, $publication_year])) {
            $message = showMessage('تم إضافة الكتاب بنجاح', 'success');
        } else {
            $message = showMessage('حدث خطأ أثناء إضافة الكتاب', 'danger');
        }
    } else {
        $message = showMessage('الرجاء ملء جميع الحقول المطلوبة', 'danger');
    }
}

// تحديث كتاب
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_book'])) {
    $book_id = (int)$_POST['book_id'];
    $title = sanitize($_POST['title']);
    $author = sanitize($_POST['author']);
    $isbn = sanitize($_POST['isbn']);
    $category = sanitize($_POST['category']);
    $quantity = (int)$_POST['quantity'];
    $publication_year = (int)$_POST['publication_year'];
    
    $stmt = $db->prepare("UPDATE books SET title = ?, author = ?, isbn = ?, category = ?, quantity = ?, publication_year = ? WHERE book_id = ?");
    if ($stmt->execute([$title, $author, $isbn, $category, $quantity, $publication_year, $book_id])) {
        $message = showMessage('تم تحديث بيانات الكتاب بنجاح', 'success');
    } else {
        $message = showMessage('حدث خطأ أثناء تحديث الكتاب', 'danger');
    }
}

// البحث عن كتب
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
if (!empty($search)) {
    $stmt = $db->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? ORDER BY title");
    $search_term = "%$search%";
    $stmt->execute([$search_term, $search_term, $search_term]);
} else {
    $stmt = $db->query("SELECT * FROM books ORDER BY title");
}
$books = $stmt->fetchAll();

// جلب كتاب للتحديث
$edit_book = null;
if (isset($_GET['edit'])) {
    $book_id = $_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM books WHERE book_id = ?");
    $stmt->execute([$book_id]);
    $edit_book = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الكتب - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📚 إدارة الكتب</h1>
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
        
        <!-- Add/Edit Book Form -->
        <div class="card">
            <h2><?php echo $edit_book ? '✏️ تعديل كتاب' : '➕ إضافة كتاب جديد'; ?></h2>
            <form method="POST" action="">
                <?php if ($edit_book): ?>
                    <input type="hidden" name="book_id" value="<?php echo $edit_book['book_id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="title">عنوان الكتاب: *</label>
                    <input type="text" name="title" id="title" value="<?php echo $edit_book ? htmlspecialchars($edit_book['title']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="author">المؤلف: *</label>
                    <input type="text" name="author" id="author" value="<?php echo $edit_book ? htmlspecialchars($edit_book['author']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="isbn">رقم ISBN:</label>
                    <input type="text" name="isbn" id="isbn" value="<?php echo $edit_book ? htmlspecialchars($edit_book['isbn']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="category">التصنيف:</label>
                    <select name="category" id="category">
                        <option value="تقنية" <?php echo ($edit_book && $edit_book['category'] == 'تقنية') ? 'selected' : ''; ?>>تقنية</option>
                        <option value="علوم" <?php echo ($edit_book && $edit_book['category'] == 'علوم') ? 'selected' : ''; ?>>علوم</option>
                        <option value="رياضيات" <?php echo ($edit_book && $edit_book['category'] == 'رياضيات') ? 'selected' : ''; ?>>رياضيات</option>
                        <option value="تاريخ" <?php echo ($edit_book && $edit_book['category'] == 'تاريخ') ? 'selected' : ''; ?>>تاريخ</option>
                        <option value="أدب" <?php echo ($edit_book && $edit_book['category'] == 'أدب') ? 'selected' : ''; ?>>أدب</option>
                        <option value="فلسفة" <?php echo ($edit_book && $edit_book['category'] == 'فلسفة') ? 'selected' : ''; ?>>فلسفة</option>
                        <option value="أخرى" <?php echo ($edit_book && $edit_book['category'] == 'أخرى') ? 'selected' : ''; ?>>أخرى</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantity">الكمية: *</label>
                    <input type="number" name="quantity" id="quantity" min="1" value="<?php echo $edit_book ? $edit_book['quantity'] : '1'; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="publication_year">سنة النشر:</label>
                    <input type="number" name="publication_year" id="publication_year" min="1900" max="2024" value="<?php echo $edit_book ? $edit_book['publication_year'] : '2024'; ?>">
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="<?php echo $edit_book ? 'update_book' : 'add_book'; ?>" class="btn btn-primary">
                        <?php echo $edit_book ? '💾 تحديث' : '➕ إضافة'; ?>
                    </button>
                    <?php if ($edit_book): ?>
                        <a href="manage_books.php" class="btn btn-secondary">إلغاء</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Search Box -->
        <div class="card">
            <h2>🔍 البحث عن كتاب</h2>
            <form method="GET" action="">
                <div class="form-group">
                    <input type="text" name="search" placeholder="ابحث بالعنوان أو المؤلف أو ISBN..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <button type="submit" class="btn btn-info">بحث</button>
                <?php if (!empty($search)): ?>
                    <a href="manage_books.php" class="btn btn-secondary">إلغاء البحث</a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Books List -->
        <div class="card">
            <h2>📚 قائمة الكتب</h2>
            
            <?php if (count($books) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>العنوان</th>
                                <th>المؤلف</th>
                                <th>ISBN</th>
                                <th>التصنيف</th>
                                <th>الكمية</th>
                                <th>المتاح</th>
                                <th>سنة النشر</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $index => $book): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                    <td><?php echo htmlspecialchars($book['category']); ?></td>
                                    <td><?php echo $book['quantity']; ?></td>
                                    <td><?php echo $book['available_quantity']; ?></td>
                                    <td><?php echo $book['publication_year']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="manage_books.php?edit=<?php echo $book['book_id']; ?>" class="btn btn-warning">✏️ تعديل</a>
                                            <a href="manage_books.php?delete=<?php echo $book['book_id']; ?>" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا الكتاب؟')">🗑️ حذف</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لا توجد كتب في النظام</p>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 نظام إدارة المكتبة - جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>
