<?php
session_start();
require_once "config.php";
if (!isset($_SESSION['id_nguoi_dung'])) { header("Location: login.php"); exit(); }

$id_hoat_dong = $_GET['id'] ?? 0;

// Lấy thông tin hoạt động
$hd = $conn->query("SELECT ten_hoat_dong FROM HoatDong WHERE id_hoat_dong = $id_hoat_dong")->fetch();

// Tính thống kê
$sql_stat = "SELECT COUNT(*) as tong, AVG(so_sao) as diem_tb FROM DanhGia WHERE id_hoat_dong = ?";
$stmt_stat = $conn->prepare($sql_stat);
$stmt_stat->execute([$id_hoat_dong]);
$stat = $stmt_stat->fetch();

// Lấy danh sách comment
$sql_dg = "SELECT dg.*, nd.ho_ten FROM DanhGia dg 
           JOIN NguoiDung nd ON dg.id_nguoi_dung = nd.id_nguoi_dung 
           WHERE dg.id_hoat_dong = ? ORDER BY dg.ngay_danh_gia DESC";
$stmt_dg = $conn->prepare($sql_dg);
$stmt_dg->execute([$id_hoat_dong]);
$reviews = $stmt_dg->fetchAll(PDO::FETCH_ASSOC);

// Hàm vẽ sao
function drawStars($num) {
    $html = '';
    for($i=1; $i<=5; $i++) {
        $color = $i <= $num ? '#f59e0b' : '#cbd5e1';
        $html .= "<i class='fa-solid fa-star' style='color:$color'></i>";
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đánh Giá Hoạt Động</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    body { background: #f8fafc; font-family: 'Segoe UI', sans-serif; display: flex; margin: 0; }
    .main { margin-left: 90px; padding: 30px; flex: 1; }
    .overview { display: flex; gap: 20px; margin-bottom: 30px; }
    .stat-box { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; padding: 30px; border-radius: 16px; flex: 1; text-align: center; }
    .stat-box h1 { margin: 0; font-size: 48px; }
    .review-list { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .review-item { padding: 15px; border-bottom: 1px solid #f1f5f9; display: flex; gap: 15px; }
    .avatar { width: 40px; height: 40px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #64748b; }
    .review-content h4 { margin: 0 0 5px 0; font-size: 15px; }
    .review-content p { margin: 5px 0 0; color: #475569; font-size: 14px; }
    .date { font-size: 12px; color: #94a3b8; }
</style>
</head>
<body>
<?php include "taskbarbch.php"; ?>
<div class="main">
    <a href="quanly_hoatdong.php" style="text-decoration:none; color:#64748b; display:block; margin-bottom:15px;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    
    <div class="overview">
        <div class="stat-box">
            <h1><?= number_format($stat['diem_tb'], 1) ?></h1>
            <div><?= drawStars(round($stat['diem_tb'])) ?></div>
            <p><?= $stat['tong'] ?> lượt đánh giá</p>
        </div>
        <div style="flex: 2; display: flex; align-items: center;">
            <h2 style="color: #1e293b;">Phản hồi cho hoạt động:<br><?= htmlspecialchars($hd['ten_hoat_dong']) ?></h2>
        </div>
    </div>

    <div class="review-list">
        <h3>Chi tiết đánh giá</h3>
        <?php if(count($reviews) == 0) echo "<p style='color:#94a3b8'>Chưa có đánh giá nào.</p>"; ?>
        
        <?php foreach ($reviews as $rv): ?>
        <div class="review-item">
            <div class="avatar"><?= substr($rv['ho_ten'], 0, 1) ?></div>
            <div class="review-content">
                <h4><?= htmlspecialchars($rv['ho_ten']) ?> <span class="date">- <?= date('d/m/Y', strtotime($rv['ngay_danh_gia'])) ?></span></h4>
                <div><?= drawStars($rv['so_sao']) ?></div>
                <p><?= nl2br(htmlspecialchars($rv['nhan_xet'])) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>