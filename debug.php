<?php
// debug.php - Hapus file ini setelah selesai!

// Tampilkan semua error
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Memulai Diagnosa...</h1>";

// 1. Cek Koneksi Database
echo "<h2>1. Cek Koneksi Database:</h2>";
try {
    require_once 'config.php';
    echo "<p style='color:green; font-weight:bold;'>Koneksi Database BERHASIL.</p>";
} catch (Exception $e) {
    die("<p style='color:red; font-weight:bold;'>Koneksi Database GAGAL: " . $e->getMessage() . "</p>");
}

// 2. Cek Tabel User
echo "<h2>2. Cek Struktur Tabel:</h2>";
try {
    $stmt = $pdo->query("DESCRIBE users");
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('id', $cols) && in_array('username', $cols)) {
        echo "<p style='color:green;'>Tabel 'users' OK (Kolom: " . implode(', ', $cols) . ")</p>";
    } else {
        echo "<p style='color:red;'>Tabel 'users' tidak lengkap.</p>";
    }
} catch (Exception $e) {
    die("<p style='color:red;'>Error Query Tabel: " . $e->getMessage() . "</p>");
}

// 3. Test Insert Sederhana
echo "<h2>3. Test Insert Data:</h2>";
try {
    $testUser = "test_" . time();
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute([$testUser, $testUser . "@mail.com", "test"]);
    $lastId = $pdo->lastInsertId();
    echo "<p style='color:green;'>Insert BERHASIL. ID baru: $lastId</p>";
    
    // Hapus test data
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$lastId]);
    echo "<p style='color:green;'>Data test berhasil dihapus.</p>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>Insert GAGAL: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2 style='color:green'>SEMUA TEST BERHASIL! Jika tidak ada error merah di atas, berarti database Anda sudah benar.</h2>";
echo "<p>Jika test di atas berhasil, kemungkinan error ada di <b>spasi</b> atau karakter tersembunyi di file api.php.</p>";
?>