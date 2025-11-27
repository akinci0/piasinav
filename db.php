<?php
// DOSYA: db.php (Sınav Sistemi İçin PDO Bağlantısı)
$host = '127.0.0.1';
$dbname = 'pia_yazilim'; 
$username = 'root';
$password = 'root'; 
$port = 8889; // MAMP Portu

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Veritabanı hatası: " . $e->getMessage());
}
?>