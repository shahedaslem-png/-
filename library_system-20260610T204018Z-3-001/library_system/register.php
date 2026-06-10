<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل حساب جديد - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>📝 تسجيل حساب جديد</h2>
            
            <?php
            require_once 'config.php';
            
            $message = '';
            
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $username = sanitize($_POST['username']);
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                $full_name = sanitize($_POST['full_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                
                // التحقق من صحة المدخلات
                if (empty($username) || empty($password) || empty($full_name) || empty($email)) {
                    $message = showMessage('الرجاء ملء جميع الحقول المطلوبة', 'danger');
                } elseif ($password !== $confirm_password) {
                    $message = showMessage('كلمة المرور غير متطابقة', 'danger');
                } elseif (strlen($password) < 6) {
                    $message = showMessage('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'danger');
                } else {
                    // التحقق من وجود اسم المستخدم
                    $stmt = $db->prepare("SELECT user_id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    
                    if ($stmt->rowCount() > 0) {
                        $message = showMessage('اسم المستخدم موجود بالفعل', 'danger');
                    } else {
                        // إضافة المستخدم الجديد
                        $hashed_password = hashPassword($password);
                        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, phone) VALUES (?, ?, ?, ?, ?)");
                        
                        if ($stmt->execute([$username, $hashed_password, $full_name, $email, $phone])) {
                            $message = showMessage('تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول', 'success');
                            echo '<script>setTimeout(function(){ window.location.href = "index.php"; }, 2000);</script>';
                        } else {
                            $message = showMessage('حدث خطأ أثناء التسجيل', 'danger');
                        }
                    }
                }
            }
            
            echo $message;
            ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">اسم المستخدم: *</label>
                    <input type="text" name="username" id="username" required>
                </div>
                
                <div class="form-group">
                    <label for="full_name">الاسم الكامل: *</label>
                    <input type="text" name="full_name" id="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">البريد الإلكتروني: *</label>
                    <input type="email" name="email" id="email" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">رقم الهاتف:</label>
                    <input type="text" name="phone" id="phone">
                </div>
                
                <div class="form-group">
                    <label for="password">كلمة المرور: *</label>
                    <input type="password" name="password" id="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">تأكيد كلمة المرور: *</label>
                    <input type="password" name="confirm_password" id="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">تسجيل</button>
            </form>
            
            <div class="login-links">
                <p>لديك حساب بالفعل؟ <a href="index.php">تسجيل الدخول</a></p>
            </div>
        </div>
    </div>
</body>
</html>
