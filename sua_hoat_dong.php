<?php
session_start();
require_once "config.php";

// Check quyền
if (!isset($_SESSION['id_nguoi_dung'])) { header("Location: login.php"); exit(); }

// Lấy ID hoạt động
if (!isset($_GET['id'])) { die("Không tìm thấy hoạt động"); }
$id_hoat_dong = $_GET['id'];

// Xử lý cập nhật
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten = $_POST['ten_hoat_dong'];
    $dia_diem = $_POST['dia_diem'];
    $so_luong = $_POST['so_luong'];
    $tg_to_chuc = $_POST['thoi_gian_to_chuc'];
    $tg_mo = $_POST['thoi_gian_mo_dang_ky'];
    $tg_dong = $_POST['thoi_gian_dong_dang_ky'];
    $mo_ta = $_POST['mo_ta'];

    $sql = "UPDATE HoatDong SET ten_hoat_dong=?, dia_diem=?, so_luong=?, thoi_gian_to_chuc=?, thoi_gian_mo_dang_ky=?, thoi_gian_dong_dang_ky=?, mo_ta=? WHERE id_hoat_dong=?";
    $stmt = $conn->prepare($sql);
    if ($stmt->execute([$ten, $dia_diem, $so_luong, $tg_to_chuc, $tg_mo, $tg_dong, $mo_ta, $id_hoat_dong])) {
        $msg = "<div class='alert success'>Cập nhật thành công!</div>";
    } else {
        $msg = "<div class='alert error'>Lỗi cập nhật.</div>";
    }
}

// Lấy dữ liệu cũ
$stmt = $conn->prepare("SELECT * FROM HoatDong WHERE id_hoat_dong = ?");
$stmt->execute([$id_hoat_dong]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Sửa Hoạt Động</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    /* CSS Chung (Giống file trước) */
    :root { --primary: #2563eb; --bg: #f8fafc; }
    body { background: var(--bg); display: flex; margin: 0; font-family: 'Segoe UI', sans-serif; }
    .main { margin-left: 90px; padding: 30px; flex: 1; }
    .card { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); max-width: 800px; margin: auto; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
    .form-group input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
    .btn-save { background: var(--primary); color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 16px; width: 100%; }
    .btn-back { display: inline-block; margin-bottom: 20px; text-decoration: none; color: #64748b; }
    .alert { padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; }
    .success { background: #d1fae5; color: #065f46; }
    .error { background: #fee2e2; color: #991b1b; }
</style>
</head>
<body>
<?php include "taskbarbch.php"; ?>
<div class="main">
    <a href="quanly_hoatdong.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Quay lại danh sách</a>
    
    <div class="card">
        <h2 style="margin-top:0">Chỉnh sửa hoạt động</h2>
        <?= $msg ?>
        <form method="POST">
            <div class="form-group">
                <label>Tên hoạt động</label>
                <input type="text" name="ten_hoat_dong" value="<?= htmlspecialchars($row['ten_hoat_dong']) ?>" required>
            </div>
            <div class="form-group">
                <label>Địa điểm</label>
                <input type="text" name="dia_diem" value="<?= htmlspecialchars($row['dia_diem']) ?>" required>
            </div>
            <div class="form-group">
                <label>Số lượng</label>
                <input type="number" name="so_luong" value="<?= $row['so_luong'] ?>">
            </div>
            <div class="form-group">
                <label>Thời gian tổ chức</label>
                <input type="datetime-local" name="thoi_gian_to_chuc" value="<?= date('Y-m-d\TH:i', strtotime($row['thoi_gian_to_chuc'])) ?>">
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Mở đăng ký</label>
                    <input type="datetime-local" name="thoi_gian_mo_dang_ky" value="<?= date('Y-m-d\TH:i', strtotime($row['thoi_gian_mo_dang_ky'])) ?>">
                </div>
                <div class="form-group">
                    <label>Đóng đăng ký</label>
                    <input type="datetime-local" name="thoi_gian_dong_dang_ky" value="<?= date('Y-m-d\TH:i', strtotime($row['thoi_gian_dong_dang_ky'])) ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Mô tả</label>
                <textarea name="mo_ta" rows="4"><?= htmlspecialchars($row['mo_ta']) ?></textarea>
            </div>
            <button type="submit" class="btn-save">Lưu Thay Đổi</button>
        </form>
    </div>
</div>
</body>
</html>