<?php
// config.php
$host = 'localhost';
$dbname = 'QuanLiLienChihoi'; // Tên CSDL chính xác
$username = 'root'; // Mặc định của XAMPP/WAMP
$password = '';     // Mặc định thường để trống

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Thiết lập chế độ lỗi để dễ debug
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Kết nối thất bại: " . $e->getMessage());
}
?>