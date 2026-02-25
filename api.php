<?php
// api.php - VERSI LENGKAP FINAL
// Fitur: Auth, Chat, Story, Delete, Story Viewers

// ===================== KONFIGURASI & SETUP =====================

// Tampilkan error saat development (hapus atau ubah ke 0 untuk production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Mulai buffer
ob_start();

// Fungsi Response JSON
function send_json($success, $message = '', $data = null) {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Fungsi untuk membaca JSON body (untuk metode POST JSON)
function getJsonInput() {
    return json_decode(file_get_contents('php://input'), true);
}

// ===================== KONEKSI DATABASE =====================

try {
    // Konfigurasi Database
    $host = 'localhost';
    $db   = '3ar_chat'; // Ganti jika nama DB berbeda
    $user = 'root';     // Ganti jika user DB berbeda
    $pass = '';         // Ganti jika password DB ada

    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Konstanta Upload
    define('UPLOAD_DIR', __DIR__ . '/upload/');
    define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB
    define('ALLOWED_IMAGES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    define('ALLOWED_VIDEOS', ['mp4', 'webm', 'mov', 'avi']);
    define('ALLOWED_DOCS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar']);

    // Buat folder upload jika belum ada
    if (!file_exists(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 755, true);
        mkdir(UPLOAD_DIR . 'avatars', 755, true);
        mkdir(UPLOAD_DIR . 'images', 755, true);
        mkdir(UPLOAD_DIR . 'videos', 755, true);
        mkdir(UPLOAD_DIR . 'documents', 755, true);
        mkdir(UPLOAD_DIR . 'voices', 755, true);
        mkdir(UPLOAD_DIR . 'stories', 755, true);
    }

} catch (PDOException $e) {
    send_json(false, 'Koneksi Database Gagal: ' . $e->getMessage());
}

// Session Start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper Sanitize
function esc($val) {
    return htmlspecialchars(strip_tags(trim($val)));
}

// Helper Generate Token
function generateToken() {
    return bin2hex(random_bytes(32));
}

// ===================== LOGIC APLIKASI =====================

 $action = $_GET['action'] ?? '';

// ===================== AUTH SECTION =====================

if ($action === 'register') {
    $username = esc($_POST['username'] ?? '');
    $email = esc($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$email || !$password) send_json(false, 'Field kosong');
    if (strlen($password) < 6) send_json(false, 'Password minimal 6 karakter');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) send_json(false, 'Email tidak valid');

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) send_json(false, 'Username/Email sudah ada');

    $avatarPath = null;
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ALLOWED_IMAGES)) {
            if (!is_dir(UPLOAD_DIR . 'avatars')) mkdir(UPLOAD_DIR . 'avatars', 755, true);
            $avatarPath = 'avatars/' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'], UPLOAD_DIR . $avatarPath);
        }
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, avatar) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$username, $email, $hash, $avatarPath])) {
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['username'] = $username;
        send_json(true, 'Register sukses', ['id'=>$_SESSION['user_id'], 'username'=>$username, 'avatar'=>$avatarPath]);
    }
    send_json(false, 'Gagal register');
}

if ($action === 'login') {
    $input = getJsonInput();
    $login = esc($input['login'] ?? '');
    $password = $input['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['token'] = generateToken();
        
        $pdo->prepare("UPDATE users SET status='online' WHERE id=?")->execute([$user['id']]);
        
        unset($user['password']);
        $user['token'] = $_SESSION['token'];
        send_json(true, 'Login sukses', $user);
    }
    send_json(false, 'Login gagal');
}

if ($action === 'logout') {
    if (isset($_SESSION['user_id'])) {
        $pdo->prepare("UPDATE users SET status='offline' WHERE id=?")->execute([$_SESSION['user_id']]);
    }
    session_destroy();
    send_json(true, 'Logout sukses');
}

if ($action === 'check-auth') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'No auth');
    $stmt = $pdo->prepare("SELECT id, username, email, avatar, bio, status FROM users WHERE id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    send_json(true, 'Auth valid', $user);
}

// ===================== USER SECTION =====================

if ($action === 'search-users') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $q = esc($_GET['q'] ?? '');
    if (strlen($q) < 2) send_json(true, '', []);

    $stmt = $pdo->prepare("SELECT id, username, avatar, status FROM users WHERE (username LIKE ? OR email LIKE ?) AND id != ? LIMIT 20");
    $stmt->execute(["%$q%", "%$q%", $_SESSION['user_id']]);
    send_json(true, '', $stmt->fetchAll());
}

if ($action === 'get-user') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $id = intval($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT id, username, avatar, bio, status FROM users WHERE id=?");
    $stmt->execute([$id]);
    send_json(true, '', $stmt->fetch());
}

if ($action === 'update-profile') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $username = esc($_POST['username'] ?? '');
    $bio = esc($_POST['bio'] ?? '');
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $_SESSION['user_id']]);
    if($stmt->fetch()) send_json(false, 'Username sudah dipakai');

    $avatarPath = null;
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ALLOWED_IMAGES)) {
            if (!is_dir(UPLOAD_DIR . 'avatars')) mkdir(UPLOAD_DIR . 'avatars', 755, true);
            $avatarPath = 'avatars/' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'], UPLOAD_DIR . $avatarPath);
        }
    }

    $sql = "UPDATE users SET username=?, bio=?";
    $params = [$username, $bio];
    if ($avatarPath) { $sql .= ", avatar=?"; $params[] = $avatarPath; }
    $sql .= " WHERE id=?"; $params[] = $_SESSION['user_id'];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    send_json(true, 'Profil diupdate');
}

// ===================== CHAT SECTION =====================

if ($action === 'get-contacts') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $uid = $_SESSION['user_id'];
    $sql = "SELECT u.id, u.username, u.avatar, u.status, u.last_seen, c.last_message_at,
            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = $uid AND is_read = 0 AND deleted_for_receiver = 0) as unread_count,
            (SELECT content FROM messages WHERE (sender_id = $uid AND receiver_id = u.id AND deleted_for_sender = 0) OR (sender_id = u.id AND receiver_id = $uid AND deleted_for_receiver = 0) ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT message_type FROM messages WHERE (sender_id = $uid AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = $uid) ORDER BY created_at DESC LIMIT 1) as last_message_type
            FROM contacts c JOIN users u ON c.contact_id = u.id WHERE c.user_id = $uid ORDER BY c.last_message_at DESC";
    $stmt = $pdo->query($sql);
    send_json(true, '', $stmt->fetchAll());
}

if ($action === 'get-messages') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $uid = $_SESSION['user_id'];
    $cid = intval($_GET['contact_id'] ?? 0);
    $lastId = intval($_GET['last_id'] ?? 0);
    
    $pdo->prepare("INSERT IGNORE INTO contacts (user_id, contact_id) VALUES (?, ?), (?, ?)")->execute([$uid, $cid, $cid, $uid]);

    // Query dengan filter Soft Delete
    $sql = "SELECT m.*, u.username as sender_name FROM messages m JOIN users u ON m.sender_id = u.id 
            WHERE ((sender_id = $uid AND receiver_id = $cid) OR (sender_id = $cid AND receiver_id = $uid))
            AND ( 
                (sender_id = $uid AND deleted_for_sender = 0) 
                OR 
                (receiver_id = $uid AND deleted_for_sender = 0 AND deleted_for_receiver = 0) 
            )";
    if ($lastId > 0) $sql .= " AND m.id > $lastId";
    $sql .= " ORDER BY m.created_at ASC LIMIT 100";
    
    $stmt = $pdo->query($sql);
    $messages = $stmt->fetchAll();
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$cid, $uid]);
    send_json(true, '', $messages);
}

if ($action === 'send-message') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $receiver = intval($_POST['receiver_id'] ?? 0);
    $type = esc($_POST['message_type'] ?? 'text');
    $content = esc($_POST['content'] ?? '');
    
    $filePath = null; $fileName = null; $fileSize = null; $duration = null;

    if ($type !== 'text' && !empty($_FILES['file']['name'])) {
        $file = $_FILES['file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = [];
        $subdir = '';
        
        if ($type == 'image') { $allowed = ALLOWED_IMAGES; $subdir = 'images'; }
        if ($type == 'video') { $allowed = ALLOWED_VIDEOS; $subdir = 'videos'; }
        if ($type == 'document') { $allowed = ALLOWED_DOCS; $subdir = 'documents'; }
        if ($type == 'voice') { $allowed = ['webm', 'ogg', 'mp3']; $subdir = 'voices'; $duration = intval($_POST['duration'] ?? 0); }

        if (in_array($ext, $allowed)) {
            if (!is_dir(UPLOAD_DIR . $subdir)) mkdir(UPLOAD_DIR . $subdir, 755, true);
            $filePath = $subdir . '/' . uniqid() . '.' . $ext;
            $fileName = esc($file['name']);
            $fileSize = $file['size'];
            move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filePath);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_type, content, file_path, file_name, file_size, duration) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $receiver, $type, $content, $filePath, $fileName, $fileSize, $duration]);
    
    $pdo->prepare("INSERT INTO contacts (user_id, contact_id, last_message_at) VALUES (?, ?, NOW()), (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_message_at = NOW()")->execute([$_SESSION['user_id'], $receiver, $receiver, $_SESSION['user_id']]);

    $id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id=?");
    $stmt->execute([$id]);
    send_json(true, 'Terkirim', $stmt->fetch());
}

// ===================== DELETE SECTION (WHATSAPP STYLE) =====================

if ($action === 'delete-message') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $input = getJsonInput();
    $id = intval($input['message_id'] ?? 0);
    
    if ($id === 0) send_json(false, 'ID Pesan tidak valid');
    
    // Cari pesan
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
    $stmt->execute([$id]);
    $msg = $stmt->fetch();
    
    if ($msg) {
        // Jika pengirim hapus -> tandai deleted_for_sender
        if ($msg['sender_id'] == $_SESSION['user_id']) {
            $pdo->prepare("UPDATE messages SET deleted_for_sender = 1 WHERE id = ?")->execute([$id]);
            send_json(true, 'Pesan dihapus untuk Anda');
        }
        // Jika penerima hapus -> tandai deleted_for_receiver
        elseif ($msg['receiver_id'] == $_SESSION['user_id']) {
            $pdo->prepare("UPDATE messages SET deleted_for_receiver = 1 WHERE id = ?")->execute([$id]);
            send_json(true, 'Pesan dihapus untuk Anda');
        }
    }
    send_json(false, 'Pesan tidak ditemukan');
}

if ($action === 'delete-chat') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $input = getJsonInput();
    $contactId = intval($input['contact_id'] ?? 0);
    $uid = $_SESSION['user_id'];
    
    if (!$contactId) send_json(false, 'ID Kontak tidak valid');

    // Soft Delete: Tandai semua pesan terkait
    // Pesan yang saya kirim -> deleted_for_sender = 1
    $pdo->prepare("UPDATE messages SET deleted_for_sender = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$uid, $contactId]);
    // Pesan yang saya terima -> deleted_for_receiver = 1
    $pdo->prepare("UPDATE messages SET deleted_for_receiver = 1 WHERE receiver_id = ? AND sender_id = ?")->execute([$uid, $contactId]);
        
    // Hapus dari daftar kontak
    $stmt = $pdo->prepare("DELETE FROM contacts WHERE user_id = ? AND contact_id = ?");
    $stmt->execute([$uid, $contactId]);
    
    send_json(true, 'Riwayat chat dihapus');
}

// ===================== STORY SECTION =====================

if ($action === 'get-stories') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $uid = $_SESSION['user_id'];
    $pdo->exec("DELETE FROM stories WHERE expires_at < NOW()");
    
    $sql = "SELECT s.*, u.username, u.avatar, s.user_id as user_id,
            (SELECT COUNT(*) FROM story_views WHERE story_id = s.id) as view_count,
            (SELECT COUNT(*) FROM story_views WHERE story_id = s.id AND viewer_id = $uid) as viewed
            FROM stories s JOIN users u ON s.user_id = u.id WHERE s.expires_at > NOW() ORDER BY s.created_at DESC";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();
    
    $group = [];
    foreach($rows as $r) {
        if(!isset($group[$r['user_id']])) $group[$r['user_id']] = ['user_id'=>$r['user_id'], 'username'=>$r['username'], 'avatar'=>$r['avatar'], 'stories'=>[]];
        $group[$r['user_id']]['stories'][] = $r;
    }
    
    $result = array_values($group);
    usort($result, function($a, $b) use ($uid) {
        return $a['user_id'] == $uid ? -1 : 1;
    });
    
    send_json(true, '', $result);
}

if ($action === 'create-story') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $type = esc($_POST['media_type'] ?? 'image');
    $caption = esc($_POST['caption'] ?? '');
    $bg = esc($_POST['background_color'] ?? '#1a1a2e');
    $tcolor = esc($_POST['text_color'] ?? '#ffffff');
    $mediaPath = null;

    if ($type == 'text') {
        if (!$caption) send_json(false, 'Caption kosong');
    } else {
        if (empty($_FILES['media']['name'])) send_json(false, 'Media kosong');
        $ext = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
        $allowed = $type == 'video' ? ALLOWED_VIDEOS : ALLOWED_IMAGES;
        if (!in_array($ext, $allowed)) send_json(false, 'Format tidak didukung');
        
        if (!is_dir(UPLOAD_DIR . 'stories')) mkdir(UPLOAD_DIR . 'stories', 755, true);
        $mediaPath = 'stories/' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['media']['tmp_name'], UPLOAD_DIR . $mediaPath);
    }

    $stmt = $pdo->prepare("INSERT INTO stories (user_id, media_type, media_path, caption, background_color, text_color) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $type, $mediaPath, $caption, $bg, $tcolor]);
    send_json(true, 'Story dibuat');
}

if ($action === 'view-story') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $input = getJsonInput();
    $sid = intval($input['story_id'] ?? 0);
    if(!$sid) $sid = intval($_POST['story_id'] ?? 0); // Fallback

    $pdo->prepare("INSERT IGNORE INTO story_views (story_id, viewer_id) VALUES (?, ?)")->execute([$sid, $_SESSION['user_id']]);
    send_json(true, 'Viewed');
}

// ===================== STORY VIEWERS SECTION (NEW) =====================

if ($action === 'get-story-viewers') {
    if (!isset($_SESSION['user_id'])) send_json(false, 'Unauthorized');
    $input = getJsonInput();
    $storyId = intval($input['story_id'] ?? 0);
    
    // Cek apakah story ini milik user yang sedang login
    $stmt = $pdo->prepare("SELECT user_id FROM stories WHERE id = ?");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch();
    
    if (!$story) send_json(false, 'Story tidak ditemukan');
    if ($story['user_id'] != $_SESSION['user_id']) send_json(false, 'Anda tidak berhak melihat penonton');

    // Ambil daftar penonton
    $sql = "SELECT u.id, u.username, u.avatar, sv.viewed_at 
            FROM story_views sv 
            JOIN users u ON sv.viewer_id = u.id 
            WHERE sv.story_id = ? 
            ORDER BY sv.viewed_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$storyId]);
    $viewers = $stmt->fetchAll();
    
    send_json(true, '', $viewers);
}

// Default Fallback
send_json(false, 'Action tidak dikenali: ' . $action);

?>