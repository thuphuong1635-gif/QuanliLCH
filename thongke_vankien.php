<?php
session_start();
require_once "config.php";

/* ===== 1. CHECK QUYỀN (BCH) ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

// Kiểm tra quyền
$stmt = $conn->prepare("SELECT vai_tro FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$_SESSION['id_nguoi_dung']]);
$user_check = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_check || $user_check['vai_tro'] !== 'BCH') {
    header("Location: login.php");
    exit();
}

/* ===== 2. TRUY VẤN DỮ LIỆU ===== */
// Lấy toàn bộ dữ liệu từ bảng TaiLieu và join NguoiDung để biết ai đăng
$sql = "
    SELECT 
        tl.id_tai_lieu,
        tl.ten_tai_lieu,
        tl.thoi_gian_tai,
        tl.duong_dan_tep,
        tl.mo_ta,
        tl.ghi_chu,
        nd.ho_ten as nguoi_tai_len
    FROM TaiLieu tl
    LEFT JOIN NguoiDung nd ON tl.id_nguoi_dung = nd.id_nguoi_dung
    ORDER BY tl.thoi_gian_tai DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê nhanh
$total_docs = count($documents);
// Đếm số người đóng góp tài liệu
$contributors = [];
foreach($documents as $d) {
    if($d['nguoi_tai_len']) $contributors[$d['nguoi_tai_len']] = 1;
}
$total_contributors = count($contributors);

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống Kê Văn Kiện</title>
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

        /* Mini Stats */
        .mini-stats { display: flex; gap: 20px; margin-bottom: 30px; }
        .ms-card {
            background: white; padding: 15px 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.03);
            display: flex; align-items: center; gap: 15px; border-left: 4px solid #7c3aed;
        }
        .ms-icon { font-size: 24px; color: #64748b; }
        .ms-info h4 { font-size: 13px; color: #64748b; font-weight: 600; }
        .ms-info p { font-size: 20px; font-weight: 800; color: #1e293b; }

        /* Table Styles */
        .table-container { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.04); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: #64748b; font-size: 13px; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #f1f5f9; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #334155; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f8fafc; }

        /* Elements */
        .file-icon {
            width: 40px; height: 40px; background: #f5f3ff; color: #7c3aed; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; font-size: 18px; float: left; margin-right: 15px;
        }
        .doc-meta { font-size: 12px; color: #94a3b8; margin-top: 4px; }
        .user-tag { background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .btn-download {
            color: #7c3aed; text-decoration: none; font-weight: 600; font-size: 13px;
            padding: 6px 12px; border: 1px solid #ddd6fe; border-radius: 6px; transition: 0.3s;
        }
        .btn-download:hover { background: #7c3aed; color: white; border-color: #7c3aed; }

    </style>
</head>
<body>

    <?php include "taskbarbch.php"; ?>

    <div class="main">
        <div class="header-box">
            <div>
                <div class="page-title">Thống Kê Văn Kiện</div>
                <span style="color: #64748b; font-size: 14px;">Quản lý và lưu trữ tài liệu, văn bản</span>
            </div>
            <a href="thongke_chung.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
        </div>

        <div class="mini-stats">
            <div class="ms-card">
                <div class="ms-icon"><i class="fa-solid fa-folder-open"></i></div>
                <div class="ms-info">
                    <h4>Tổng số văn kiện</h4>
                    <p><?= number_format($total_docs) ?></p>
                </div>
            </div>
            <div class="ms-card" style="border-left-color: #0ea5e9;">
                <div class="ms-icon"><i class="fa-solid fa-user-pen"></i></div>
                <div class="ms-info">
                    <h4>Người đóng góp</h4>
                    <p><?= $total_contributors ?></p>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th width="40%">Tên Văn Kiện / Mô tả</th>
                        <th width="20%">Người tải lên</th>
                        <th width="20%">Thời gian tải</th>
                        <th width="10%">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($documents) > 0): ?>
                        <?php foreach ($documents as $row): ?>
                        <tr>
                            <td>
                                <div class="file-icon"><i class="fa-regular fa-file-lines"></i></div>
                                <div style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($row['ten_tai_lieu']) ?></div>
                                <div class="doc-meta">
                                    <?php 
                                        // Hiển thị mô tả ngắn, nếu không có thì hiện ghi chú
                                        $desc = !empty($row['mo_ta']) ? $row['mo_ta'] : $row['ghi_chu'];
                                        echo htmlspecialchars(mb_strimwidth($desc, 0, 50, "..."));
                                    ?>
                                </div>
                            </td>
                            <td>
                                <?php if($row['nguoi_tai_len']): ?>
                                    <span class="user-tag"><i class="fa-solid fa-user-check"></i> <?= htmlspecialchars($row['nguoi_tai_len']) ?></span>
                                <?php else: ?>
                                    <span style="color:#94a3b8; font-style:italic;">Không rõ</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= date('d/m/Y', strtotime($row['thoi_gian_tai'])) ?><br>
                                <span style="font-size:12px; color:#94a3b8"><?= date('H:i', strtotime($row['thoi_gian_tai'])) ?></span>
                            </td>
                            <td>
                                <a href="<?= htmlspecialchars($row['duong_dan_tep']) ?>" target="_blank" class="btn-download">
                                    <i class="fa-solid fa-download"></i> Tải về
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 40px; color: #94a3b8;">
                                <i class="fa-solid fa-folder-open" style="font-size: 30px; margin-bottom: 10px;"></i><br>
                                Không tìm thấy văn kiện nào.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>

```