<?php
// config.php - Konfigurasi Database (FIXED JSON ERROR)

define('DB_HOST', 'localhost');
define('DB_NAME', '3ar_chat');
define('DB_USER', 'root'); // Default XAMPP = root
define('DB_PASS', '');     // Default XAMPP = kosong

// Koneksi Database
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    // Jika koneksi gagal, kirim error dalam format JSON agar bisa dibaca aplikasi
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi Database GAGAL: ' . $e->getMessage() . 
                     '. Pastikan: 1. MySQL/XAMPP sudah menyala. ' .
                     '2. Database "3ar_chat" sudah dibuat. ' .
                     '3. User/Password sudah benar.'
    ]);
    exit;
}

// Konfigurasi Upload
define('UPLOAD_DIR', __DIR__ . '/upload/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB
define('ALLOWED_IMAGES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_VIDEOS', ['mp4', 'webm', 'mov', 'avi']);
define('ALLOWED_DOCS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar']);

// Buat folder upload jika belum ada
if (!file_exists(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0777, true);
    @mkdir(UPLOAD_DIR . 'images/', 0777, true);
    @mkdir(UPLOAD_DIR . 'videos/', 0777, true);
    @mkdir(UPLOAD_DIR . 'documents/', 0777, true);
    @mkdir(UPLOAD_DIR . 'voices/', 0777, true);
    @mkdir(UPLOAD_DIR . 'stories/', 0777, true);
    @mkdir(UPLOAD_DIR . 'avatars/', 0777, true);
}

// Session Start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fungsi Helper
function generateToken() {
    return bin2hex(random_bytes(32));
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function jsonResponse($success, $message = '', $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    
    return date('d/m/Y', $time);
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}
?>