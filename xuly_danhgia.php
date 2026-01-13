<?php
session_start();
require_once "config.php";

header('Content-Type: application/json');

if (!isset($_SESSION['id_nguoi_dung'])) {
    echo json_encode(["status"=>"error","msg"=>"Chưa đăng nhập"]);
    exit;
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];
$so_sao = isset($_POST['so_sao']) ? (int)$_POST['so_sao'] : 0;
$nhan_xet = isset($_POST['nhan_xet']) ? trim($_POST['nhan_xet']) : '';

if ($so_sao < 1 || $so_sao > 5) {
    echo json_encode(["status"=>"error","msg"=>"Số sao không hợp lệ"]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO DanhGia (id_hoat_dong, id_nguoi_dung, so_sao, nhan_xet, ngay_danh_gia)
    VALUES (NULL, ?, ?, ?, NOW())
");

$stmt->execute([$id_nguoi_dung, $so_sao, $nhan_xet]);

echo json_encode(["status"=>"success"]);
