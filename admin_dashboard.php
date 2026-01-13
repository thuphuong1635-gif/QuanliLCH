<?php
session_start();
require_once "config.php";

/* ===== KIỂM TRA ĐĂNG NHẬP ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];

/* ===== LẤY THÔNG TIN NGƯỜI DÙNG ===== */
$stmt = $conn->prepare("
    SELECT 
        nd.ho_ten,
        nd.vai_tro,
        nd.chuc_vu,
        ch.ten_chi_hoi
    FROM NguoiDung nd
    LEFT JOIN ChiHoi ch ON nd.id_chi_hoi = ch.id_chi_hoi
    WHERE nd.id_nguoi_dung = ?
");
$stmt->execute([$id_nguoi_dung]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Không tìm thấy người dùng");
}

/* ===== KIỂM TRA QUYỀN QTV (THEO ROLE) ===== */
if ($user['vai_tro'] !== 'QTV') {
    header("Location: login.php");
    exit();
}

/* ===== HIỂN THỊ CHỨC VỤ ===== */
function hienThiChucVu($chuc_vu) {
    switch ($chuc_vu) {
        case 'QT': return 'Quản trị viên';
        default: return 'Quản trị viên hệ thống';
    }
}

$chuc_vu_hien_thi = hienThiChucVu($user['chuc_vu']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Dashboard Quản trị viên</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
body{display:flex;background:#f8fafc;color:#0f172a}

/* MAIN */
.main{margin-left: 90px; flex:1;padding:30px 40px}
.topbar{margin-bottom:30px}
.user-box{
    background:white;
    padding:16px 22px;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,.05);
}
.user-box h3{font-size:18px}
.user-box p{font-size:13px;color:#64748b}

/* CONTENT */
.section-title{font-size:22px;margin-bottom:20px}
.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:25px;
}
.card{
    background:white;
    border-radius:20px;
    padding:30px;
    text-decoration:none;
    color:#0f172a;
    transition:.4s;
    box-shadow:0 12px 30px rgba(0,0,0,.06);
    position:relative;
}
.card:hover{
    transform:translateY(-10px);
    box-shadow:0 20px 40px rgba(0,0,0,.12);
}
.card i{
    font-size:42px;
    margin-bottom:18px;
    color:#2563eb;
}
.card h4{margin-bottom:8px;font-size:18px}
.card p{font-size:14px;color:#475569}
</style>
</head>

<body>

<!-- TASKBAR QTV -->
<?php include "taskbarqtv.php"; ?>

<div class="main">
    <div class="topbar">
        <div class="user-box">
            <h3><?= htmlspecialchars($user['ho_ten']) ?></h3>
            <p>
                <?= htmlspecialchars($chuc_vu_hien_thi) ?><br>
                <span style="font-size:12px;">
                    <?= htmlspecialchars($user['ten_chi_hoi']) ?>
                </span>
            </p>
        </div>
    </div>

    <div class="section-title">Chức năng Quản trị viên</div>

    <div class="cards">
        <a href="qtv_quanly_chihoi.php" class="card">
            <i class="fa-solid fa-sitemap"></i>
            <h4>Quản lý Chi hội</h4>
            <p>Danh sách chi hội – phân công – nhân sự</p>
        </a>


        <a href="qtv_quanly_bch.php" class="card">
            <i class="fa-solid fa-people-group"></i>
            <h4>Quản lý Ban Chấp hành</h4>
            <p>Danh sách BCH – phân quyền – quản lý nhiệm vụ</p>
        </a>

        <a href="qtv_thongke.php" class="card">
            <i class="fa-solid fa-chart-column"></i>
            <h4>Thống kê</h4>
            <p>Báo cáo – biểu đồ về chi hội và hội viên</p>
        </a>

        <a href="qtv_xem_danhgia.php" class="card">
            <i class="fa-solid fa-star"></i>
            <h4>Xem đánh giá</h4>
            <p>Đánh giá hệ thống và phản hồi</p>
        </a>
    </div>
</div>

</body>
</html>
