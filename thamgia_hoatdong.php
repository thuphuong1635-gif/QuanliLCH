<?php
session_start();
require_once "config.php";

// --- 1. KIỂM TRA ĐĂNG NHẬP ---
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];
$message = "";

// --- 2. XỬ LÝ ACTION (ĐĂNG KÝ / HỦY / ĐÁNH GIÁ) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_hoat_dong = $_POST['id_hoat_dong'] ?? null;
    $action = $_POST['action'] ?? '';

    // === XỬ LÝ ĐÁNH GIÁ (Lưu vào bảng DanhGia) ===
    if ($action === 'submit_review') {
        $so_sao = intval($_POST['rating'] ?? 0);
        $nhan_xet = trim($_POST['review_content'] ?? '');

        if ($so_sao < 1 || $so_sao > 5) {
            $message = "Vui lòng chọn số sao đánh giá!";
        } else {
            // Kiểm tra xem đã đánh giá chưa để INSERT hoặc UPDATE
            $checkReview = $conn->prepare("SELECT id_danh_gia FROM DanhGia WHERE id_nguoi_dung=? AND id_hoat_dong=?");
            $checkReview->execute([$id_nguoi_dung, $id_hoat_dong]);

            if ($checkReview->rowCount() > 0) {
                // Đã đánh giá -> Cập nhật lại
                $stmtReview = $conn->prepare("UPDATE DanhGia SET so_sao=?, nhan_xet=?, ngay_danh_gia=NOW() WHERE id_nguoi_dung=? AND id_hoat_dong=?");
            } else {
                // Chưa đánh giá -> Thêm mới
                $stmtReview = $conn->prepare("INSERT INTO DanhGia (so_sao, nhan_xet, id_nguoi_dung, id_hoat_dong, ngay_danh_gia) VALUES (?, ?, ?, ?, NOW())");
            }

            if ($stmtReview->execute([$so_sao, $nhan_xet, $id_nguoi_dung, $id_hoat_dong])) {
                $message = "Cảm ơn bạn đã gửi đánh giá!";
            } else {
                $message = "Lỗi khi gửi đánh giá.";
            }
        }
    }
    // === XỬ LÝ ĐĂNG KÝ / HỦY (Logic giữ nguyên) ===
    elseif ($id_hoat_dong) {
        $sqlInfo = "SELECT hd.thoi_gian_ket_thuc, hd.so_luong, (SELECT COUNT(*) FROM ThamGiaHoatDong WHERE id_hoat_dong = hd.id_hoat_dong) as da_dang_ky FROM HoatDong hd WHERE hd.id_hoat_dong = ?";
        $stmtCheck = $conn->prepare($sqlInfo);
        $stmtCheck->execute([$id_hoat_dong]);
        $hd = $stmtCheck->fetch();
        
        $is_expired = false;
        $is_full = false;

        if ($hd) {
            if (isset($hd['thoi_gian_ket_thuc'])) $is_expired = (strtotime($hd['thoi_gian_ket_thuc']) < time());
            $max_slots = $hd['so_luong'];
            if ($max_slots > 0 && $hd['da_dang_ky'] >= $max_slots) $is_full = true;
        }

        if ($action === 'register') {
            if ($is_expired) $message = "Hoạt động đã kết thúc!";
            elseif ($is_full) $message = "Hoạt động đã đủ số lượng!";
            else {
                $check = $conn->prepare("SELECT * FROM ThamGiaHoatDong WHERE id_nguoi_dung=? AND id_hoat_dong=?");
                $check->execute([$id_nguoi_dung, $id_hoat_dong]);
                if ($check->rowCount() == 0) {
                    $stmt = $conn->prepare("INSERT INTO ThamGiaHoatDong (id_nguoi_dung, id_hoat_dong, trang_thai) VALUES (?, ?, 'Da_Dang_Ky')");
                    if ($stmt->execute([$id_nguoi_dung, $id_hoat_dong])) $message = "Đăng ký thành công!";
                }
            }
        } elseif ($action === 'cancel') {
            if($is_expired) {
                $message = "Không thể hủy hoạt động đã diễn ra.";
            } else {
                // Xóa cả đánh giá nếu có (tùy logic, ở đây tôi chỉ xóa tham gia)
                $stmt = $conn->prepare("DELETE FROM ThamGiaHoatDong WHERE id_nguoi_dung = ? AND id_hoat_dong = ?");
                if ($stmt->execute([$id_nguoi_dung, $id_hoat_dong])) $message = "Đã hủy đăng ký.";
            }
        }
    }
}

// --- 3. LẤY DỮ LIỆU HIỂN THỊ ---
$search = $_GET['q'] ?? '';
$searchParam = "%$search%";

// A. ĐÃ ĐĂNG KÝ (JOIN VỚI BẢNG DANHGIA ĐỂ LẤY SAO)
$sqlRegistered = "
    SELECT hd.*, 
           dg.so_sao, 
           dg.nhan_xet,
           (SELECT COUNT(*) FROM ThamGiaHoatDong WHERE id_hoat_dong = hd.id_hoat_dong) as da_dang_ky
    FROM HoatDong hd
    JOIN ThamGiaHoatDong tg ON hd.id_hoat_dong = tg.id_hoat_dong
    LEFT JOIN DanhGia dg ON hd.id_hoat_dong = dg.id_hoat_dong AND dg.id_nguoi_dung = tg.id_nguoi_dung
    WHERE tg.id_nguoi_dung = ? 
    ORDER BY hd.thoi_gian_bat_dau DESC
";
$stmtReg = $conn->prepare($sqlRegistered);
$stmtReg->execute([$id_nguoi_dung]); 
$registeredList = $stmtReg->fetchAll(PDO::FETCH_ASSOC);

// B. DANH SÁCH KHÁC (Giữ nguyên)
$sqlAvailable = "
    SELECT hd.*,
    (SELECT COUNT(*) FROM ThamGiaHoatDong WHERE id_hoat_dong = hd.id_hoat_dong) as da_dang_ky
    FROM HoatDong hd
    WHERE hd.id_hoat_dong NOT IN (SELECT id_hoat_dong FROM ThamGiaHoatDong WHERE id_nguoi_dung = ?)
    AND hd.ten_hoat_dong LIKE ?
    ORDER BY hd.thoi_gian_bat_dau DESC
";
$stmtAvail = $conn->prepare($sqlAvailable);
$stmtAvail->execute([$id_nguoi_dung, $searchParam]); 
$availableList = $stmtAvail->fetchAll(PDO::FETCH_ASSOC);

// --- HELPER FUNCTIONS ---
function formatTime($dateStr) { return date("H:i", strtotime($dateStr)); }
function getDay($dateStr) { return date("d", strtotime($dateStr)); }
function getMonth($dateStr) { return "T" . date("m", strtotime($dateStr)); }
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Danh sách Hoạt động</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    /* ... GIỮ NGUYÊN CSS CŨ CỦA BẠN ... */
    * { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', sans-serif; }
    body { background-color: #f1f5f9; color: #1e293b; }
    .main-content { margin-left: 90px; padding: 40px; min-height: 100vh; }
    
    /* ... (Copy lại đoạn CSS cũ) ... */
    .header-area { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
    .page-h1 { font-size: 28px; font-weight: 800; color: #0f172a; }
    .search-wrapper { position: relative; width: 320px; }
    .search-wrapper input { width: 100%; padding: 12px 20px 12px 45px; border-radius: 99px; border: 1px solid #cbd5e1; background: white; outline: none; transition: 0.3s; }
    .search-wrapper input:focus { border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37,99,235,0.1); }
    .search-wrapper i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    
    .notify-box { background: #dcfce7; color: #166534; padding: 15px 20px; border-radius: 10px; margin-bottom: 30px; display: flex; align-items: center; gap: 10px; font-weight: 500; border-left: 5px solid #22c55e; }
    
    .section-title { font-size: 18px; font-weight: 700; color: #334155; margin: 40px 0 20px 0; display: flex; align-items: center; gap: 10px; }
    .section-title::before { content:''; display:block; width:6px; height:24px; background:#2563eb; border-radius:3px; }

    .cards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }
    .card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; display: flex; flex-direction: column; transition: transform 0.2s, box-shadow 0.2s; }
    .card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
    
    .card-top { padding: 20px; display: flex; gap: 15px; }
    .date-box { background: #f1f5f9; color: #334155; padding: 8px 12px; border-radius: 12px; text-align: center; font-weight: 700; display: flex; flex-direction: column; min-width: 60px; }
    .date-box .d { font-size: 20px; line-height: 1; }
    .date-box .m { font-size: 12px; text-transform: uppercase; color: #64748b; }

    .card-meta { flex: 1; }
    .c-title { font-size: 16px; font-weight: 700; line-height: 1.4; margin-bottom: 5px; color: #0f172a; }
    .c-time { font-size: 13px; color: #64748b; display: flex; align-items: center; gap: 5px; margin-bottom: 8px; }
    .slot-info { font-size: 13px; color: #475569; font-weight: 600; display: flex; align-items: center; gap: 6px; }
    .progress-bg { width: 100%; height: 6px; background: #e2e8f0; border-radius: 10px; margin-top: 5px; overflow: hidden; }
    .progress-bar { height: 100%; border-radius: 10px; transition: width 0.5s; }
    
    .card-body { padding: 0 20px 20px 20px; color: #475569; font-size: 14px; flex: 1; }
    .desc-truncate { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    
    .card-actions { padding: 15px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .btn { padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; transition: 0.2s; }
    .btn-detail { background: transparent; color: #475569; }
    .btn-detail:hover { background: #e2e8f0; color: #0f172a; }
    .btn-reg { background: #2563eb; color: white; box-shadow: 0 2px 5px rgba(37,99,235,0.3); }
    .btn-reg:hover { background: #1d4ed8; }
    .btn-cancel { background: #fee2e2; color: #ef4444; }
    .btn-cancel:hover { background: #fecaca; }
    .btn-disabled { background: #cbd5e1; color: #64748b; cursor: not-allowed; box-shadow: none; }

    /* CSS CHO MODAL VÀ ĐÁNH GIÁ */
    .detail-modal { display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; justify-content: center; align-items: center; }
    .detail-modal.show { display: flex; }
    .detail-content { background: white; width: 450px; padding: 30px; border-radius: 24px; text-align: left; box-shadow: 0 20px 50px rgba(0,0,0,0.2); transform: scale(0.9); transition: transform 0.3s; position: relative; }
    .detail-modal.show .detail-content { transform: scale(1); }
    .close-detail { position: absolute; top: 20px; right: 20px; font-size: 24px; cursor: pointer; color: #94a3b8; }
    .close-detail:hover { color: #ef4444; }
    .m-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; background: #f8fafc; padding: 15px; border-radius: 12px; margin: 15px 0; }
    .m-item b { display: block; font-size: 12px; color: #64748b; text-transform: uppercase; }
    .m-desc { max-height: 200px; overflow-y: auto; line-height: 1.6; color: #334155; }

    .btn-review { background: #f59e0b; color: white; }
    .btn-review:hover { background: #d97706; }
    .rated-badge { display: inline-flex; align-items: center; gap: 4px; color: #f59e0b; font-weight: 700; font-size: 13px; background: #fffbeb; padding: 5px 10px; border-radius: 8px; }
    
    .star-rating { display: flex; flex-direction: row-reverse; justify-content: center; gap: 5px; margin: 10px 0 20px 0; }
    .star-rating input { display: none; }
    .star-rating label { font-size: 30px; color: #cbd5e1; cursor: pointer; transition: color 0.2s; }
    .star-rating input:checked ~ label { color: #f59e0b; }
    .star-rating label:hover, .star-rating label:hover ~ label { color: #fbbf24; }
    
    .review-textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 12px; outline: none; resize: none; font-size: 14px; min-height: 100px; margin-bottom: 20px; }
    .review-textarea:focus { border-color: #f59e0b; }
</style>
</head>
<body>

<?php include "taskbarhv.php"; ?>

<div class="main-content">
    <div class="header-area">
        <h1 class="page-h1">Quản lý hoạt động</h1>
        <form class="search-wrapper">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm kiếm hoạt động...">
        </form>
    </div>

    <?php if ($message): ?>
        <div class="notify-box"><i class="fa-solid fa-check-circle"></i> <?= $message ?></div>
    <?php endif; ?>

    <div class="section-title">Hoạt động bạn đã tham gia</div>
    <div class="cards-grid">
        <?php if (count($registeredList) > 0): ?>
            <?php foreach ($registeredList as $row): 
                $isPassed = false;
                if(isset($row['thoi_gian_ket_thuc'])) $isPassed = strtotime($row['thoi_gian_ket_thuc']) < time();
                
                $da_dang_ky = $row['da_dang_ky'] ?? 0;
                $max_slots = $row['so_luong'] ?? 0;
                $percent = ($max_slots > 0) ? ($da_dang_ky / $max_slots) * 100 : 0;
                if($percent > 100) $percent = 100;

                // Kiểm tra xem đã đánh giá chưa (Dựa vào cột so_sao từ bảng DanhGia)
                $hasRated = !empty($row['so_sao']);
            ?>
            <div class="card" style="border-left: 5px solid <?= $isPassed ? '#64748b' : '#22c55e' ?>;">
                <div class="card-top">
                    <div class="date-box" style="background:#dcfce7; color:#166534">
                        <span class="d"><?= getDay($row['thoi_gian_bat_dau']) ?></span>
                        <span class="m"><?= getMonth($row['thoi_gian_bat_dau']) ?></span>
                    </div>
                    <div class="card-meta">
                        <div class="c-title"><?= htmlspecialchars($row['ten_hoat_dong']) ?></div>
                        <div class="c-time">
                            <i class="fa-regular fa-clock"></i> 
                            <?= formatTime($row['thoi_gian_bat_dau']) ?> - <?= isset($row['thoi_gian_ket_thuc']) ? formatTime($row['thoi_gian_ket_thuc']) : '??' ?>
                            <?php if($isPassed): ?>
                                <span style="color:#64748b; font-weight:bold; margin-left:5px;">(Đã kết thúc)</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="slot-info">
                            <i class="fa-solid fa-user-group"></i> 
                            <span>Đã đăng ký: <?= $da_dang_ky ?>/<?= $max_slots ?></span>
                        </div>
                        <div class="progress-bg">
                            <div class="progress-bar" style="width: <?= $percent ?>%; background: #22c55e;"></div>
                        </div>
                    </div>
                </div>
                <div class="card-body"><div class="desc-truncate"><?= htmlspecialchars($row['mo_ta']) ?></div></div>
                
                <div class="card-actions">
                    <button class="btn btn-detail" onclick='openDetail(<?= json_encode($row) ?>)'><i class="fa-regular fa-eye"></i> Chi tiết</button>
                    
                    <?php if ($isPassed): ?>
                        <?php if ($hasRated): ?>
                            <div class="rated-badge">
                                <i class="fa-solid fa-star"></i> Bạn đã chấm <?= $row['so_sao'] ?>/5
                            </div>
                        <?php else: ?>
                            <button class="btn btn-review" onclick='openReviewModal(<?= $row['id_hoat_dong'] ?>, "<?= htmlspecialchars($row['ten_hoat_dong']) ?>")'>
                                <i class="fa-regular fa-star"></i> Đánh giá
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <form method="POST" onsubmit="return confirm('Xác nhận hủy đăng ký?');">
                            <input type="hidden" name="id_hoat_dong" value="<?= $row['id_hoat_dong'] ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button class="btn btn-cancel"><i class="fa-solid fa-xmark"></i> Hủy</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#64748b; font-style:italic;">Bạn chưa đăng ký hoạt động nào.</p>
        <?php endif; ?>
    </div>

    <div class="section-title">Danh sách hoạt động khác</div>
    <div class="cards-grid">
        <?php if (count($availableList) > 0): ?>
            <?php foreach ($availableList as $row): 
                $isPassed = false;
                if(isset($row['thoi_gian_ket_thuc'])) $isPassed = strtotime($row['thoi_gian_ket_thuc']) < time();
                $da_dang_ky = $row['da_dang_ky'] ?? 0;
                $max_slots = $row['so_luong'] ?? 0;
                $isFull = ($max_slots > 0 && $da_dang_ky >= $max_slots);
                $percent = ($max_slots > 0) ? ($da_dang_ky / $max_slots) * 100 : 100;
                if($percent > 100) $percent = 100;
                $barColor = $isFull ? '#ef4444' : '#2563eb';
            ?>
            <div class="card" style="<?= ($isPassed || $isFull) ? 'opacity:0.7;' : '' ?>">
                <div class="card-top">
                    <div class="date-box">
                        <span class="d"><?= getDay($row['thoi_gian_bat_dau']) ?></span>
                        <span class="m"><?= getMonth($row['thoi_gian_bat_dau']) ?></span>
                    </div>
                    <div class="card-meta">
                        <div class="c-title"><?= htmlspecialchars($row['ten_hoat_dong']) ?></div>
                        <div class="c-time">
                            <i class="fa-regular fa-clock"></i> 
                            <?= formatTime($row['thoi_gian_bat_dau']) ?> - <?= isset($row['thoi_gian_ket_thuc']) ? formatTime($row['thoi_gian_ket_thuc']) : '??' ?>
                        </div>
                        <div class="slot-info">
                            <i class="fa-solid fa-user-group"></i> 
                            <span><?= $isFull ? 'Đã đủ số lượng' : "Còn " . ($max_slots - $da_dang_ky) . " suất" ?></span>
                        </div>
                        <div class="progress-bg"><div class="progress-bar" style="width: <?= $percent ?>%; background: <?= $barColor ?>;"></div></div>
                    </div>
                </div>
                <div class="card-body"><div class="desc-truncate"><?= htmlspecialchars($row['mo_ta']) ?></div></div>
                <div class="card-actions">
                    <button class="btn btn-detail" onclick='openDetail(<?= json_encode($row) ?>)'><i class="fa-regular fa-eye"></i> Xem thêm</button>
                    <?php if ($isPassed): ?>
                        <button class="btn btn-disabled" disabled>Đã đóng</button>
                    <?php elseif ($isFull): ?>
                        <button class="btn btn-disabled" disabled style="background:#ef4444; color:white; opacity:0.6">Đã đầy</button>
                    <?php else: ?>
                        <form method="POST" onsubmit="return confirm('Đăng ký tham gia hoạt động?');">
                            <input type="hidden" name="id_hoat_dong" value="<?= $row['id_hoat_dong'] ?>">
                            <input type="hidden" name="action" value="register">
                            <button class="btn btn-reg"><i class="fa-solid fa-pen-nib"></i> Đăng ký</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#64748b; font-style:italic;">Không tìm thấy hoạt động mới nào.</p>
        <?php endif; ?>
    </div>
</div>

<div id="detailModal" class="detail-modal">
    <div class="detail-content">
        <span class="close-detail" onclick="closeDetailModal()">&times;</span>
        <h3 id="dTitle" style="color:#0f172a; margin-bottom:15px; font-size:20px;">Title</h3>
        <div class="m-info-grid">
            <div class="m-item"><b>Bắt đầu</b><span id="dStart">--</span></div>
            <div class="m-item"><b>Kết thúc</b><span id="dEnd">--</span></div>
            <div class="m-item"><b>Số lượng</b><span id="dSlots" style="color:#2563eb; font-weight:700;">--</span></div>
        </div>
        <div class="m-desc" id="dDesc">Description</div>
    </div>
</div>

<div id="reviewModal" class="detail-modal">
    <div class="detail-content" style="text-align: center;">
        <span class="close-detail" onclick="closeReviewModal()">&times;</span>
        <h3 style="color:#0f172a; font-size:20px;">Đánh giá hoạt động</h3>
        <p id="rTitle" style="color:#64748b; margin-bottom:20px; font-size:14px;"></p>

        <form method="POST">
            <input type="hidden" name="action" value="submit_review">
            <input type="hidden" name="id_hoat_dong" id="rId">
            
            <div class="star-rating">
                <input type="radio" id="star5" name="rating" value="5"><label for="star5" title="5 sao">&#9733;</label>
                <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="4 sao">&#9733;</label>
                <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="3 sao">&#9733;</label>
                <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="2 sao">&#9733;</label>
                <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="1 sao">&#9733;</label>
            </div>

            <textarea name="review_content" class="review-textarea" placeholder="Nhập cảm nhận của bạn về hoạt động này..."></textarea>
            <button type="submit" class="btn btn-reg" style="width:100%; justify-content:center;">Gửi đánh giá</button>
        </form>
    </div>
</div>

<script>
function closeDetailModal() { document.getElementById('detailModal').classList.remove('show'); }
function openDetail(data) {
    document.getElementById('dTitle').innerText = data.ten_hoat_dong;
    document.getElementById('dDesc').innerText = data.mo_ta;
    const dStart = new Date(data.thoi_gian_bat_dau);
    document.getElementById('dStart').innerText = dStart.toLocaleTimeString('vi-VN', {hour:'2-digit', minute:'2-digit'}) + " " + dStart.toLocaleDateString('vi-VN');
    if(data.thoi_gian_ket_thuc) {
        const dEnd = new Date(data.thoi_gian_ket_thuc);
        document.getElementById('dEnd').innerText = dEnd.toLocaleTimeString('vi-VN', {hour:'2-digit', minute:'2-digit'}) + " " + dEnd.toLocaleDateString('vi-VN');
    } else { document.getElementById('dEnd').innerText = "Chưa xác định"; }
    let slots = (data.da_dang_ky || 0) + "/" + (data.so_luong || 0);
    document.getElementById('dSlots').innerText = slots + " người";
    document.getElementById('detailModal').classList.add('show');
}

function openReviewModal(id, title) {
    document.getElementById('rId').value = id;
    document.getElementById('rTitle').innerText = title;
    document.getElementById('reviewModal').classList.add('show');
}
function closeReviewModal() {
    document.getElementById('reviewModal').classList.remove('show');
}

window.addEventListener('click', function(e) {
    if(e.target.id === 'detailModal') closeDetailModal();
    if(e.target.id === 'reviewModal') closeReviewModal();
});
</script>

</body>
</html>