<?php
/**
 * ไฟล์การตั้งค่าและเชื่อมต่อฐานข้อมูล
 * ระบบรายงานน้ำท่วม จังหวัดสงขลา
 */

// ตั้งค่า Error Reporting สำหรับ Production
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

// เริ่ม Session อย่างปลอดภัย
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ตั้งค่าฐานข้อมูล
define('DB_HOST', 'localhost');
define('DB_NAME', 'flood_report_songkhla');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ตั้งค่าเว็บไซต์
define('SITE_URL', 'http://localhost/flood_report_system');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Google Maps API Key (กรุณาใช้ API Key ของคุณเอง)
define('GOOGLE_MAPS_API_KEY', 'AIzaSyAbg91Hu9hdsUAANibwcy0JJYKy4x8xHls');

/**
 * เชื่อมต่อฐานข้อมูลด้วย PDO
 */
function getDBConnection(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = sprintf(
                "mysql:host=%s;dbname=%s;charset=%s",
                DB_HOST,
                DB_NAME,
                DB_CHARSET
            );
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            die("ไม่สามารถเชื่อมต่อฐานข้อมูลได้");
        }
    }
    
    return $pdo;
}

/**
 * ป้องกัน XSS
 */
function h(?string $string): string {
    if ($string === null) return '';
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * สร้าง CSRF Token
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * ตรวจสอบ CSRF Token
 */
function verifyCSRFToken(?string $token): bool {
    return !empty($_SESSION['csrf_token']) 
        && !empty($token) 
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * ตรวจสอบว่าเป็น POST request
 */
function isPostRequest(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * ตรวจสอบว่าเป็น AJAX request
 */
function isAjaxRequest(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) 
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * ส่งข้อมูล JSON
 */
function sendJSON(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * ตรวจสอบและทำความสะอาดข้อมูล
 */
function sanitizeInput(?string $data): string {
    if ($data === null) return '';
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

/**
 * Validate เบอร์โทรศัพท์ไทย
 */
function validateThaiPhone(string $phone): bool {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return preg_match('/^0[0-9]{8,9}$/', $phone);
}

/**
 * Validate พิกัดละติจูด
 */
function validateLatitude(float $lat): bool {
    return $lat >= -90 && $lat <= 90;
}

/**
 * Validate พิกัดลองจิจูด
 */
function validateLongitude(float $lng): bool {
    return $lng >= -180 && $lng <= 180;
}

/**
 * สร้างรหัสรายงานแบบสุ่ม
 */
function generateReportCode(): string {
    return 'FR' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

/**
 * อัปโหลดรูปภาพอย่างปลอดภัย
 */
function uploadImage(array $file, string $prefix = 'img'): ?string {
    // ตรวจสอบข้อผิดพลาด
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    // ตรวจสอบขนาดไฟล์
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return null;
    }
    
    // ตรวจสอบประเภทไฟล์
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return null;
    }
    
    // สร้างชื่อไฟล์ใหม่
    $extension = match($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => null
    };
    
    if (!$extension) return null;
    
    $newFileName = $prefix . '_' . uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $uploadPath = UPLOAD_DIR . $newFileName;
    
    // สร้างโฟลเดอร์ถ้ายังไม่มี
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    
    // ย้ายไฟล์
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return $newFileName;
    }
    
    return null;
}

/**
 * ลบรูปภาพ
 */
function deleteImage(string $filename): bool {
    $filepath = UPLOAD_DIR . basename($filename);
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * ดึงข้อมูล IP Address
 */
function getClientIP(): string {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP', // Cloudflare
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_REAL_IP',
        'REMOTE_ADDR'
    ];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            // ถ้าเป็น comma-separated list ให้เอาตัวแรก
            if (strpos($ip, ',') !== false) {
                $ip = explode(',', $ip)[0];
            }
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return 'unknown';
}

/**
 * ดึง User Agent
 */
function getUserAgent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

/**
 * บันทึก Log
 */
function logActivity(string $message, string $level = 'INFO'): void {
    $logFile = __DIR__ . '/logs/activity.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = getClientIP();
    $logMessage = "[$timestamp] [$level] [$ip] $message" . PHP_EOL;
    
    error_log($logMessage, 3, $logFile);
}

/**
 * ตรวจสอบการเข้าสู่ระบบของ Admin
 */
function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

/**
 * ตรวจสอบสิทธิ์ Admin
 */
function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        if (isAjaxRequest()) {
            sendJSON(['success' => false, 'message' => 'Unauthorized'], 401);
        } else {
            header('Location: admin_login.php');
            exit;
        }
    }
}

/**
 * Logout Admin
 */
function adminLogout(): void {
    $_SESSION = [];
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

/**
 * คำนวณระยะทางระหว่างสองพิกัด (Haversine formula)
 */
function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $earthRadius = 6371; // km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

/**
 * แปลง Urgency Level เป็นภาษาไทย
 */
function getUrgencyLabel(string $level): string {
    return match($level) {
        'low' => 'ต่ำ',
        'medium' => 'ปานกลาง',
        'high' => 'สูง',
        'critical' => 'วิกฤต',
        default => 'ไม่ระบุ'
    };
}

/**
 * แปลง Status เป็นภาษาไทย
 */
function getStatusLabel(string $status): string {
    return match($status) {
        'pending' => 'รอตรวจสอบ',
        'verified' => 'ยืนยันแล้ว',
        'helping' => 'กำลังช่วยเหลือ',
        'completed' => 'เสร็จสิ้น',
        'cancelled' => 'ยกเลิก',
        default => 'ไม่ระบุ'
    };
}

/**
 * สร้างโฟลเดอร์ที่จำเป็น
 */
function createRequiredDirectories(): void {
    $dirs = [
        __DIR__ . '/uploads',
        __DIR__ . '/logs'
    ];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

// สร้างโฟลเดอร์ที่จำเป็น
createRequiredDirectories();