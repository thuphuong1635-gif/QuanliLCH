<?php
session_start();
require_once "config.php";

/* ===== KIỂM TRA ĐĂNG NHẬP ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    // header("Location: login.php");
}

/* ===== XỬ LÝ TÌM KIẾM ===== */
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$chi_hoi_list = [];

try {
    // Câu lệnh SQL: Lấy thông tin chi hội và ĐẾM số người dùng
    $sql = "SELECT ch.id_chi_hoi, ch.ten_chi_hoi, COUNT(nd.id_nguoi_dung) as so_hoi_vien 
            FROM ChiHoi ch 
            LEFT JOIN NguoiDung nd ON ch.id_chi_hoi = nd.id_chi_hoi";

    if ($keyword) {
        $sql .= " WHERE ch.ten_chi_hoi LIKE :keyword";
    }

    $sql .= " GROUP BY ch.id_chi_hoi, ch.ten_chi_hoi ORDER BY ch.id_chi_hoi ASC";

    $stmt = $conn->prepare($sql);
    if ($keyword) {
        $stmt->bindValue(':keyword', "%$keyword%");
    }
    $stmt->execute();
    $chi_hoi_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Lỗi truy vấn: " . $e->getMessage();
}

/* ===== THỐNG KÊ ===== */
$tong_chi_hoi = count($chi_hoi_list);
$tong_hoi_vien = 0;
foreach ($chi_hoi_list as $ch) {
    $tong_hoi_vien += $ch['so_hoi_vien'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quản lý Chi hội | BCH</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root { --primary: #4f46e5; --bg-body: #f8fafc; --bg-card: #ffffff; --text-main: #1e293b; --text-muted: #64748b; --border: #e2e8f0; --shadow-sm: 0 1px 2px rgba(0,0,0,0.05); }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
    body { display:flex; background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    .main { margin-left: 90px; flex: 1; padding: 40px; }
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .page-title h2 { font-size: 28px; font-weight: 800; color: #0f172a; }
    .search-box input { width: 320px; padding: 12px 20px 12px 40px; border-radius: 99px; border: 1px solid #cbd5e1; outline:none; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 24px; margin-bottom: 40px; }
    .stat-card { background: white; padding: 24px; border-radius: 16px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 20px; border: 1px solid var(--border); }
    .stat-icon { width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
    
    /* Grid Card mới */
    .grid-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px; }
    .chihoi-card { 
        background: white; border-radius: 16px; padding: 24px; 
        box-shadow: var(--shadow-sm); border: 1px solid var(--border); 
        transition: 0.3s; display: flex; flex-direction: column; justify-content: space-between; 
    }
    .chihoi-card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px rgba(0,0,0,0.1); border-color: #c7d2fe; }
    
    /* Top card chỉ còn ID nằm bên phải */
    .card-top { display: flex; justify-content: flex-end; margin-bottom: 10px; }
    
    .btn-detail { width: 100%; padding: 10px; border-radius: 10px; background: #f8fafc; color: var(--primary); text-align: center; text-decoration: none; border: 1px solid #e2e8f0; font-weight: 600; display:block; transition: 0.2s;}
    .btn-detail:hover { background: var(--primary); color: white; border-color: var(--primary); }
    
    /* Thêm style cho phần info */
    .info-row { display: flex; align-items: center; gap: 15px; color: #64748b; font-size: 13px; margin-top: 8px; }
</style>
</head>
<body>
<?php include "taskbarbch.php"; ?>
<div class="main">
    <div class="page-header">
        <div class="page-title">
            <h2>Quản lý Chi hội</h2>
            <p>Danh sách các chi hội trực thuộc.</p>
        </div>
        <form class="search-box">
            <input type="text" name="q" placeholder="Tìm kiếm chi hội..." value="<?= htmlspecialchars($keyword) ?>">
        </form>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background:#eff6ff; color:#2563eb"><i class="fa-solid fa-layer-group"></i></div>
            <div><h3 style="font-size:24px; font-weight:700"><?= $tong_chi_hoi ?></h3><span style="color:#64748b; font-size:13px">Tổng Chi hội</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#ecfdf5; color:#059669"><i class="fa-solid fa-users"></i></div>
            <div><h3 style="font-size:24px; font-weight:700"><?= $tong_hoi_vien ?></h3><span style="color:#64748b; font-size:13px">Tổng Hội viên</span></div>
        </div>
    </div>

    <div class="grid-container">
        <?php foreach ($chi_hoi_list as $ch): ?>
            <div class="chihoi-card">
                <div class="card-top">
                    <span style="background:#f1f5f9; padding:4px 10px; border-radius:6px; font-size:12px; color:#64748b; font-weight:700">
                        ID: <?= $ch['id_chi_hoi'] ?>
                    </span>
                </div>

                <div style="margin-bottom:25px">
                    <div style="font-weight:800; font-size:18px; margin-bottom:10px; color:#1e293b; line-height:1.4;">
                        <?= htmlspecialchars($ch['ten_chi_hoi']) ?>
                    </div>
                    
                    <div class="info-row">
                        <span><i class="fa-solid fa-user-group" style="margin-right:5px"></i> <strong><?= $ch['so_hoi_vien'] ?></strong> hội viên</span>
                        <span>|</span>
                        <span><i class="fa-regular fa-calendar" style="margin-right:5px"></i> 2024-2025</span>
                    </div>
                </div>

                <a href="chitiet_chihoi_bch.php?id=<?= $ch['id_chi_hoi'] ?>" class="btn-detail">
                    Xem danh sách
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>