<?php
session_start();
require_once "config.php";

/* 1. KIỂM TRA QUYỀN TRUY CẬP */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

// Kiểm tra quyền QTV
$id_nguoi_dung = $_SESSION['id_nguoi_dung'];
$stmt = $conn->prepare("SELECT vai_tro FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$id_nguoi_dung]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['vai_tro'] !== 'QTV') {
    die("Bạn không có quyền truy cập trang này.");
}

/* 2. LẤY DỮ LIỆU ĐÁNH GIÁ TỪ DATABASE */
// Join bảng DanhGia với NguoiDung (để lấy tên) và HoatDong (để biết đánh giá cái gì)
$sql = "
    SELECT 
        dg.*,
        nd.ho_ten,
        nd.vai_tro,
        hd.ten_hoat_dong
    FROM DanhGia dg
    LEFT JOIN NguoiDung nd ON dg.id_nguoi_dung = nd.id_nguoi_dung
    LEFT JOIN HoatDong hd ON dg.id_hoat_dong = hd.id_hoat_dong
    ORDER BY dg.ngay_danh_gia DESC
";
$stmt = $conn->prepare($sql);
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* 3. TÍNH TOÁN THỐNG KÊ NHANH */
$total_reviews = count($reviews);
$total_stars = 0;
$avg_rating = 0;

if ($total_reviews > 0) {
    foreach ($reviews as $r) {
        $total_stars += $r['so_sao'];
    }
    $avg_rating = round($total_stars / $total_reviews, 1);
}

// Hàm hiển thị ngôi sao
function renderStars($num) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $num) {
            $html .= '<i class="fa-solid fa-star star-filled"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star star-empty"></i>';
        }
    }
    return $html;
}

// Hàm lấy màu avatar ngẫu nhiên theo tên
function getAvatarColor($name) {
    $colors = ['#f56565', '#ed8936', '#48bb78', '#38b2ac', '#4299e1', '#667eea', '#9f7aea', '#ed64a6'];
    $index = strlen($name) % count($colors);
    return $colors[$index];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản Lý Đánh Giá & Phản Hồi</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    :root {
        --primary: #2563eb;
        --bg-body: #f1f5f9;
        --card-bg: #ffffff;
        --text-main: #1e293b;
        --text-sub: #64748b;
        --star-color: #f59e0b; /* Màu vàng cam cho sao */
    }

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
    body { display: flex; background: var(--bg-body); min-height: 100vh; }

    /* Layout chính */
    .main-content {
        margin-left: 90px;
        flex: 1;
        padding: 30px 40px;
        height: 100vh;
        overflow-y: auto;
    }

    .header-section { margin-bottom: 30px; }
    .header-section h2 { font-size: 24px; font-weight: 700; color: var(--text-main); margin-bottom: 5px; }
    .header-section p { color: var(--text-sub); font-size: 14px; }

    /* Phần thống kê tổng quan (Top Summary) */
    .summary-box {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
    }
    .summary-card {
        background: white;
        padding: 20px 30px;
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        gap: 15px;
        flex: 1;
        max-width: 300px;
    }
    .sum-icon {
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 24px;
        color: white;
    }
    .sum-icon.blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
    .sum-icon.gold { background: linear-gradient(135deg, #f59e0b, #d97706); }
    
    .sum-info h3 { font-size: 28px; font-weight: 800; color: var(--text-main); line-height: 1; }
    .sum-info span { font-size: 13px; color: var(--text-sub); }

    /* Lưới Card đánh giá */
    .reviews-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 25px;
    }

    .review-card {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s, box-shadow 0.2s;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
    }

    .review-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08);
    }

    /* Header của Card: Avatar + Tên + Ngày */
    .card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }
    .user-info { display: flex; gap: 12px; align-items: center; }
    .avatar {
        width: 45px; height: 45px;
        border-radius: 50%;
        color: white;
        font-weight: 600;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
    }
    .user-meta h4 { font-size: 15px; font-weight: 600; color: var(--text-main); }
    .user-meta span { font-size: 12px; color: var(--text-sub); background: #f1f5f9; padding: 2px 8px; border-radius: 4px; }

    .review-date {
        font-size: 12px;
        color: #94a3b8;
        display: flex; align-items: center; gap: 5px;
    }

    /* Phần sao đánh giá */
    .rating-stars {
        color: var(--star-color);
        font-size: 14px;
        margin-bottom: 12px;
    }
    .star-empty { color: #cbd5e1; }

    /* Nội dung comment */
    .review-content {
        background: #f8fafc;
        padding: 15px;
        border-radius: 12px;
        font-size: 14px;
        color: #334155;
        line-height: 1.5;
        flex: 1; /* Đẩy footer xuống đáy */
        margin-bottom: 15px;
        position: relative;
    }
    
    .quote-icon {
        position: absolute;
        top: 5px; right: 10px;
        font-size: 20px;
        color: #e2e8f0;
    }

    /* Footer của card: Tên hoạt động */
    .activity-tag {
        font-size: 12px;
        color: var(--primary);
        font-weight: 600;
        display: flex; align-items: center; gap: 6px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .main-content { padding: 20px; }
        .summary-box { flex-direction: column; }
    }
</style>
</head>
<body>

    <?php include "taskbarqtv.php"; ?>

    <div class="main-content">
        
        <div class="header-section">
            <h2><i class="fa-solid fa-comments"></i> Phản Hồi Từ Người Dùng</h2>
            <p>Xem xét tất cả đánh giá về các hoạt động và sự kiện của hệ thống</p>
        </div>

        <div class="summary-box">
            <div class="summary-card">
                <div class="sum-icon blue"><i class="fa-solid fa-message"></i></div>
                <div class="sum-info">
                    <h3><?= $total_reviews ?></h3>
                    <span>Tổng lượt đánh giá</span>
                </div>
            </div>
            <div class="summary-card">
                <div class="sum-icon gold"><i class="fa-solid fa-star"></i></div>
                <div class="sum-info">
                    <h3><?= $avg_rating ?>/5</h3>
                    <span>Điểm trung bình</span>
                </div>
            </div>
        </div>

        <div class="reviews-grid">
            <?php if ($total_reviews > 0): ?>
                <?php foreach ($reviews as $row): ?>
                    <?php 
                        $avatarChar = mb_substr($row['ho_ten'], 0, 1);
                        $bgColor = getAvatarColor($row['ho_ten']);
                    ?>
                    <div class="review-card">
                        
                        <div class="card-top">
                            <div class="user-info">
                                <div class="avatar" style="background: <?= $bgColor ?>">
                                    <?= $avatarChar ?>
                                </div>
                                <div class="user-meta">
                                    <h4><?= htmlspecialchars($row['ho_ten']) ?></h4>
                                    <span><?= htmlspecialchars($row['vai_tro']) ?></span>
                                </div>
                            </div>
                            <div class="review-date">
                                <i class="fa-regular fa-clock"></i>
                                <?= date("d/m/Y", strtotime($row['ngay_danh_gia'])) ?>
                            </div>
                        </div>

                        <div class="rating-stars">
                            <?= renderStars($row['so_sao']) ?>
                        </div>

                        <div class="review-content">
                            <i class="fa-solid fa-quote-right quote-icon"></i>
                            <?php if (!empty($row['nhan_xet'])): ?>
                                <?= nl2br(htmlspecialchars($row['nhan_xet'])) ?>
                            <?php else: ?>
                                <em style="color:#94a3b8">Không có nhận xét chi tiết.</em>
                            <?php endif; ?>
                        </div>

                        <div class="activity-tag">
                            <i class="fa-solid fa-calendar-check"></i>
                            HĐ: <?= htmlspecialchars($row['ten_hoat_dong']) ?>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #64748b;">
                    <i class="fa-solid fa-inbox" style="font-size: 40px; margin-bottom: 10px;"></i>
                    <p>Chưa có đánh giá nào trong hệ thống.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>