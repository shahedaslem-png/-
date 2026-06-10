<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة المكتبة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>🔐 تسجيل الدخول</h2>
            <h3 style="text-align: center; color: #764ba2; margin-bottom: 20px;">نظام إدارة المكتبة</h3>
            
            <?php
            require_once 'config.php';
            
            $message = '';
            
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $username = sanitize($_POST['username']);
                $password = $_POST['password'];
                $user_type = $_POST['user_type'];
                
                if (empty($username) || empty($password)) {
                    $message = showMessage('الرجاء إدخال اسم المستخدم وكلمة المرور', 'danger');
                } else {
                    if ($user_type == 'admin') {
                        // التحقق من المشرف
                        $stmt = $db->prepare("SELECT * FROM administrators WHERE username = ?");
                        $stmt->execute([$username]);
                        $admin = $stmt->fetch();
                        
                        if ($admin && verifyPassword($password, $admin['password'])) {
                            $_SESSION['admin_id'] = $admin['admin_id'];
                            $_SESSION['admin_name'] = $admin['full_name'];
                            $_SESSION['user_type'] = 'admin';
                            redirect('admin_dashboard.php');
                        } else {
                            $message = showMessage('اسم المستخدم أو كلمة المرور غير صحيحة', 'danger');
                        }
                    } else {
                        // التحقق من المستخدم
                        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
                        $stmt->execute([$username]);
                        $user = $stmt->fetch();
                        
                        if ($user && verifyPassword($password, $user['password'])) {
                            $_SESSION['user_id'] = $user['user_id'];
                            $_SESSION['user_name'] = $user['full_name'];
                            $_SESSION['user_type'] = 'user';
                            redirect('user_dashboard.php');
                        } else {
                            $message = showMessage('اسم المستخدم أو كلمة المرور غير صحيحة', 'danger');
                        }
                    }
                }
            }
            
            echo $message;
            ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="user_type">نوع المستخدم:</label>
                    <select name="user_type" id="user_type" required>
                        <option value="user">طالب</option>
                        <option value="admin">مشرف</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="username">اسم المستخدم:</label>
                    <input type="text" name="username" id="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">كلمة المرور:</label>
                    <input type="password" name="password" id="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
            </form>
            
            <div class="login-links">
                <p>ليس لديك حساب؟ <a href="register.php">سجل الآن</a></p>
            </div>
            
            <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <p style="color: #666; font-size: 14px; text-align: center; margin-bottom: 10px;"><strong>بيانات تجريبية للاختبار:</strong></p>
                <p style="color: #666; font-size: 13px;">👨‍💼 مشرف: admin / admin123</p>
                <p style="color: #666; font-size: 13px;">👨‍🎓 طالب: student1 / user123</p>
            </div>
        </div>
    </div>
</body>
</html>
