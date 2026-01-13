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

/* ===== KIỂM TRA QUYỀN BCH (THEO ROLE) ===== */
if ($user['vai_tro'] !== 'BCH') {
    header("Location: login.php");
    exit();
}

/* ===== HIỂN THỊ CHỨC VỤ ===== */
function hienThiChucVu($chuc_vu) {
    switch ($chuc_vu) {
        case 'UVBCH': return 'Ủy viên BCH Liên Chi hội';
        default: return 'Ban Chấp Hành';
    }
}

$chuc_vu_hien_thi = hienThiChucVu($user['chuc_vu']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Dashboard Ban Chấp Hành</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
body{display:flex;background:#f8fafc;color:#0f172a}

/* MAIN */
.main{margin-left:90px; flex:1;padding:30px 40px}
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

<!-- TASKBAR BCH -->
<?php include "taskbarbch.php"; ?>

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

    <div class="section-title">Chức năng Ban Chấp Hành</div>

    <div class="cards">
        <a href="quanly_chihoi_bch.php" class="card">
            <i class="fa-solid fa-sitemap"></i>
            <h4>Quản lý Chi hội</h4>
            <p>Danh sách chi hội – phân công – nhân sự</p>
        </a>

        <a href="quanly_vankien.php" class="card">
            <i class="fa-solid fa-folder-open"></i>
            <h4>Quản lý văn kiện</h4>
            <p>Lưu trữ – ban hành – tra cứu văn bản</p>
        </a>

        <a href="quanly_hoatdong.php" class="card">
            <i class="fa-solid fa-calendar-days"></i>
            <h4>Quản lý hoạt động</h4>
            <p>Tạo – duyệt – thống kê hoạt động</p>
        </a>

        <a href="quanly_taichinh.php" class="card">
            <i class="fa-solid fa-wallet"></i>
            <h4>Quản lý tài chính</h4>
            <p>Thu – chi – quyết toán</p>
        </a>

        <a href="thongbao_bch.php" class="card">
            <i class="fa-solid fa-bullhorn"></i>
            <h4>Thông báo</h4>
            <p>Gửi thông báo tới Chi hội & hội viên</p>
        </a>

        <a href="thongke_hoatdong.php" class="card">
            <i class="fa-solid fa-chart-column"></i>
            <h4>Thống kê hoạt động</h4>
            <p>Báo cáo – biểu đồ</p>
        </a>

        <a href="hotro_hoivien.php" class="card">
            <i class="fa-solid fa-headset"></i>
            <h4>Hỗ trợ hội viên</h4>
            <p>Xử lý yêu cầu – phản hồi</p>
        </a>
    </div>
</div>

</body>
</html>
