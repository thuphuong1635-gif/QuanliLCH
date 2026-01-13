<?php
session_start();
require_once "config.php";

/* ===== 1. CHECK QUYỀN (BCH) ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}
// Check Role
$stmt = $conn->prepare("SELECT vai_tro FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$_SESSION['id_nguoi_dung']]);
$user_check = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user_check || $user_check['vai_tro'] !== 'BCH') {
    header("Location: login.php");
    exit();
}

/* ===== 2. XỬ LÝ DỮ LIỆU ===== */

// A. Lấy danh sách tất cả Chi hội và số liệu thành viên (Nam/Nữ)
// Sử dụng LEFT JOIN để chi hội chưa có người vẫn hiện ra
$sql_members = "
    SELECT 
        ch.id_chi_hoi,
        ch.ten_chi_hoi,
        COUNT(nd.id_nguoi_dung) as tong_thanh_vien,
        SUM(CASE WHEN nd.gioi_tinh = 'Nam' THEN 1 ELSE 0 END) as so_nam,
        SUM(CASE WHEN nd.gioi_tinh = 'Nu' THEN 1 ELSE 0 END) as so_nu
    FROM ChiHoi ch
    LEFT JOIN NguoiDung nd ON ch.id_chi_hoi = nd.id_chi_hoi
    GROUP BY ch.id_chi_hoi, ch.ten_chi_hoi
    ORDER BY ch.ten_chi_hoi ASC
";
$stmt = $conn->prepare($sql_members);
$stmt->execute();
$list_chihoi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// B. Lấy số lượng hoạt động đã tham gia cho từng Chi hội
// (Logic: Chỉ cần 1 thành viên tham gia -> Chi hội đó được tính là có tham gia hoạt động đó)
$sql_activities = "
    SELECT 
        nd.id_chi_hoi,
        COUNT(DISTINCT tg.id_hoat_dong) as so_hoat_dong
    FROM ThamGiaHoatDong tg
    JOIN NguoiDung nd ON tg.id_nguoi_dung = nd.id_nguoi_dung
    WHERE tg.trang_thai = 'Da_Tham_Gia'
    GROUP BY nd.id_chi_hoi
";
$stmt_act = $conn->prepare($sql_activities);
$stmt_act->execute();
$activities_data = $stmt_act->fetchAll(PDO::FETCH_KEY_PAIR); // Trả về dạng [id_chi_hoi => so_hoat_dong]

// C. Tổng hợp số liệu chung
$tong_so_chi_hoi = count($list_chihoi);
$tong_thanh_vien_toan_truong = 0;
foreach($list_chihoi as $row) {
    $tong_thanh_vien_toan_truong += $row['tong_thanh_vien'];
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống Kê Chi Hội</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* ===== GLOBAL STYLES ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { display: flex; background: #f8fafc; color: #0f172a; min-height: 100vh; }
        .main { margin-left: 90px; flex: 1; padding: 30px 40px; }

        /* Header */
        .header-box { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-title { font-size: 24px; font-weight: 700; color: #1e293b; }
        .btn-back {
            text-decoration: none; background: white; padding: 10px 20px; border-radius: 8px;
            color: #64748b; font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.05); transition: 0.3s;
        }
        .btn-back:hover { color: #2563eb; transform: translateX(-5px); }

        /* Summary Bar */
        .summary-bar {
            display: flex; gap: 20px; margin-bottom: 25px;
        }
        .sum-item {
            background: #2563eb; color: white; padding: 15px 25px; border-radius: 12px;
            display: flex; align-items: center; gap: 15px; box-shadow: 0 5px 15px rgba(37, 99, 235, 0.2);
        }
        .sum-icon { font-size: 24px; opacity: 0.8; }
        .sum-info div:first-child { font-size: 24px; font-weight: 700; line-height: 1; }
        .sum-info div:last-child { font-size: 13px; opacity: 0.9; margin-top: 4px; }

        /* ===== ROW LIST STYLE ===== */
        .chihoi-list { display: flex; flex-direction: column; gap: 15px; }

        .chihoi-row {
            background: white;
            border-radius: 12px;
            padding: 20px 30px;
            display: grid;
            grid-template-columns: 200px 1fr 1.5fr 1fr; /* Tên | TV | Nam/Nữ | HĐ */
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #f1f5f9;
            transition: 0.3s;
        }

        .chihoi-row:hover {
            transform: translateX(5px);
            border-left: 4px solid #2563eb;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        /* 1. Cột Tên Chi Hội */
        .col-name { font-size: 16px; font-weight: 700; color: #334155; }
        .col-id { font-size: 12px; color: #94a3b8; margin-top: 2px; }

        /* 2. Cột Thành Viên */
        .col-members { display: flex; align-items: center; gap: 10px; }
        .mem-icon { 
            width: 36px; height: 36px; background: #eff6ff; color: #2563eb; 
            border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;
        }
        .mem-info div:first-child { font-size: 16px; font-weight: 700; color: #0f172a; }
        .mem-info div:last-child { font-size: 12px; color: #64748b; font-weight: 600; }

        /* 3. Cột Giới Tính */
        .col-gender { padding-right: 30px; }
        .gender-numbers { display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 5px; }
        .gender-bar { height: 6px; width: 100%; background: #e2e8f0; border-radius: 3px; overflow: hidden; display: flex; }
        .bar-male { background: #3b82f6; height: 100%; }
        .bar-female { background: #ec4899; height: 100%; }

        /* 4. Cột Hoạt Động */
        .col-activity { display: flex; flex-direction: column; align-items: flex-end; text-align: right; }
        .act-number { font-size: 18px; font-weight: 800; color: #059669; }
        .act-label { font-size: 12px; color: #64748b; font-weight: 600; }

        /* List Header */
        .list-header {
            display: grid;
            grid-template-columns: 200px 1fr 1.5fr 1fr;
            padding: 0 30px; margin-bottom: 10px;
            font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase;
        }

    </style>
</head>
<body>

    <?php include "taskbarbch.php"; ?>

    <div class="main">
        <div class="header-box">
            <div>
                <div class="page-title">Thống Kê Chi Hội</div>
                <span style="color: #64748b; font-size: 14px;">Danh sách chi tiết từng Chi hội</span>
            </div>
            <a href="thongke_chung.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
        </div>

        <div class="summary-bar">
            <div class="sum-item">
                <div class="sum-icon"><i class="fa-solid fa-sitemap"></i></div>
                <div class="sum-info">
                    <div><?= $tong_so_chi_hoi ?></div>
                    <div>Tổng Chi hội</div>
                </div>
            </div>
            <div class="sum-item" style="background: #0f172a;">
                <div class="sum-icon"><i class="fa-solid fa-users"></i></div>
                <div class="sum-info">
                    <div><?= number_format($tong_thanh_vien_toan_truong) ?></div>
                    <div>Tổng Hội viên</div>
                </div>
            </div>
        </div>

        <div class="list-header">
            <div>Tên Chi Hội</div>
            <div>Thành viên</div>
            <div>Tỷ lệ Nam / Nữ</div>
            <div style="text-align: right;">Hoạt động tham gia</div>
        </div>

        <div class="chihoi-list">
            <?php if (count($list_chihoi) > 0): ?>
                <?php foreach ($list_chihoi as $row): 
                    $id_ch = $row['id_chi_hoi'];
                    $total = $row['tong_thanh_vien'];
                    $nam = $row['so_nam'];
                    $nu = $row['so_nu'];
                    
                    // Lấy số hoạt động từ mảng phụ (nếu ko có thì = 0)
                    $so_hd = isset($activities_data[$id_ch]) ? $activities_data[$id_ch] : 0;

                    // Tính % thanh bar
                    $p_nam = ($total > 0) ? ($nam / $total) * 100 : 0;
                    $p_nu = ($total > 0) ? ($nu / $total) * 100 : 0;
                ?>
                <div class="chihoi-row">
                    <div>
                        <div class="col-name"><?= htmlspecialchars($row['ten_chi_hoi']) ?></div>
                        <div class="col-id">ID: <?= $id_ch ?></div>
                    </div>

                    <div class="col-members">
                        <div class="mem-icon"><i class="fa-solid fa-user-group"></i></div>
                        <div class="mem-info">
                            <div><?= number_format($total) ?></div>
                            <div>Hội viên</div>
                        </div>
                    </div>

                    <div class="col-gender">
                        <div class="gender-numbers">
                            <span><i class="fa-solid fa-mars" style="color:#3b82f6"></i> <?= number_format($nam) ?></span>
                            <span><?= number_format($nu) ?> <i class="fa-solid fa-venus" style="color:#ec4899"></i></span>
                        </div>
                        <div class="gender-bar">
                            <div class="bar-male" style="width: <?= $p_nam ?>%"></div>
                            <div class="bar-female" style="width: <?= $p_nu ?>%"></div>
                        </div>
                    </div>

                    <div class="col-activity">
                        <div class="act-number"><?= number_format($so_hd) ?></div>
                        <div class="act-label">Hoạt động</div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align:center; padding:50px; color:#64748b; background:white; border-radius:12px;">
                    Chưa có dữ liệu Chi hội nào.
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>