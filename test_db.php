<?php
// test_db.php - Hapus file ini setelah selesai tes!

 $host = 'localhost';
 $db   = '3ar_chat';
 $user = 'root'; // Sesuaikan
 $pass = '';     // Sesuaikan

echo "<h1>Test Koneksi Database 3AR</h1>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    echo "<p style='color:green; font-weight:bold;'>STATUS: Koneksi Database BERHASIL!</p>";
    
    // Cek apakah tabel users ada
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if($stmt->rowCount() > 0) {
        echo "<p style='color:green;'>Tabel 'users' ditemukan.</p>";
    } else {
        echo "<p style='color:red; font-weight:bold;'>ERROR: Tabel 'users' tidak ada! Import file database.sql.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color:red; font-weight:bold;'>ERROR KONEKSI: " . $e->getMessage() . "</p>";
    echo "<p>Pastikan:
          <br>1. XAMPP/MySQL sudah menyala.
          <br>2. Database bernama '3ar_chat' sudah dibuat.
          <br>3. Username/Password di config.php sudah benar.</p>";
}
?>