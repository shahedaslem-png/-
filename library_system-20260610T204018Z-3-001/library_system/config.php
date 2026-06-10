<?php
// ملف الاتصال بقاعدة البيانات
class Database {
    private $host = "localhost";
    private $db_name = "library_system";
    private $username = "root";  // غير هذا حسب إعدادات السيرفر
    private $password = "";      // غير هذا حسب إعدادات السيرفر
    private $conn;
    
    // الاتصال بقاعدة البيانات
    public function connect() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            echo "خطأ في الاتصال: " . $e->getMessage();
        }
        
        return $this->conn;
    }
}

// بدء الجلسة
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// إنشاء اتصال عام
$database = new Database();
$db = $database->connect();

// دالة للتحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
}

// دالة للتحقق من نوع المستخدم
function isAdmin() {
    return isset($_SESSION['admin_id']);
}

// دالة للتحقق من نوع المستخدم
function isUser() {
    return isset($_SESSION['user_id']);
}

// دالة لتأمين المدخلات
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// دالة لتشفير كلمة المرور
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// دالة للتحقق من كلمة المرور
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// دالة لإعادة التوجيه
function redirect($url) {
    header("Location: $url");
    exit();
}

// دالة لعرض الرسائل
function showMessage($message, $type = 'success') {
    return '<div class="alert alert-' . $type . '">' . $message . '</div>';
}
?>
