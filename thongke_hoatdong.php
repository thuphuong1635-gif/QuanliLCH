<?php
session_start();
require_once "config.php";

/* ==========================================================================
   1. AUTHENTICATION
   ========================================================================== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];
// Kiểm tra quyền BCH
$stmt = $conn->prepare("SELECT vai_tro, ho_ten FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$id_nguoi_dung]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$currentUser || $currentUser['vai_tro'] !== 'BCH') {
    header("Location: login.php");
    exit();
}

/* ==========================================================================
   2. XỬ LÝ DỮ LIỆU & LỌC
   ========================================================================== */
$tu_ngay = isset($_POST['tu_ngay']) ? $_POST['tu_ngay'] : date('Y-m-01'); 
$den_ngay = isset($_POST['den_ngay']) ? $_POST['den_ngay'] : date('Y-m-d'); 
$id_chi_hoi = isset($_POST['id_chi_hoi']) ? $_POST['id_chi_hoi'] : 'all';

$message = "";
$data_thong_ke = [];
$chart_labels = [];
$chart_data = [];

// Lấy danh sách Chi hội cho Dropdown
$ds_chi_hoi = $conn->query("SELECT id_chi_hoi, ten_chi_hoi FROM ChiHoi")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST' || true) { // Mặc định load luôn khi vào trang
    if (strtotime($tu_ngay) > strtotime($den_ngay)) {
        $message = "<div class='alert alert-danger'>Lỗi: 'Từ ngày' không được lớn hơn 'Đến ngày'.</div>";
    } else {
        /* QUERY LOGIC:
           - Lấy hoạt động trong khoảng thời gian.
           - Đếm số lượng người tham gia (ThamGiaHoatDong).
           - Nếu chọn Chi hội cụ thể: Chỉ đếm những người thuộc Chi hội đó.
        */
        $sql = "
            SELECT 
                hd.id_hoat_dong,
                hd.ten_hoat_dong,
                hd.thoi_gian_bat_dau,
                hd.dia_diem,
                (
                    SELECT COUNT(*) 
                    FROM ThamGiaHoatDong tg
                    JOIN NguoiDung nd ON tg.id_nguoi_dung = nd.id_nguoi_dung
                    WHERE tg.id_hoat_dong = hd.id_hoat_dong
                    " . ($id_chi_hoi !== 'all' ? "AND nd.id_chi_hoi = :id_chi_hoi" : "") . "
                ) as so_luong_thuc_te
            FROM HoatDong hd
            WHERE hd.thoi_gian_bat_dau BETWEEN :tu_ngay AND :den_ngay
            ORDER BY hd.thoi_gian_bat_dau DESC
        ";
        
        // Thêm giờ vào ngày để lấy trọn vẹn ngày kết thúc
        $params = [
            ':tu_ngay' => $tu_ngay . " 00:00:00",
            ':den_ngay' => $den_ngay . " 23:59:59"
        ];
        
        if ($id_chi_hoi !== 'all') {
            $params[':id_chi_hoi'] = $id_chi_hoi;
        }

        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data_thong_ke = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Xử lý dữ liệu biểu đồ: Top 5 hoạt động đông nhất
            // Sắp xếp giảm dần theo số lượng
            $chart_array = $data_thong_ke;
            usort($chart_array, function($a, $b) {
                return $b['so_luong_thuc_te'] - $a['so_luong_thuc_te'];
            });
            $chart_array = array_slice($chart_array, 0, 5); // Lấy top 5

            foreach ($chart_array as $item) {
                // Cắt tên ngắn gọn cho biểu đồ đỡ dài
                $shortName = mb_strimwidth($item['ten_hoat_dong'], 0, 20, "...");
                $chart_labels[] = $shortName;
                $chart_data[] = $item['so_luong_thuc_te'];
            }

        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>Lỗi hệ thống: " . $e->getMessage() . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống kê hoạt động - BCH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* GIỮ NGUYÊN CSS CŨ CỦA BẠN - CHỈ SỬA LẠI MỘT CHÚT FORMAT */
        :root { --primary-color: #2563eb; --secondary-color: #64748b; --bg-color: #f8fafc; --white: #ffffff; --text-color: #0f172a; --border-radius: 12px; --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { display: flex; background: var(--bg-color); color: var(--text-color); min-height: 100vh; }
        .main-content { margin-left: 90px; flex: 1; padding: 30px 40px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .filter-card { background: var(--white); padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow); margin-bottom: 25px; border-left: 5px solid var(--primary-color); }
        .filter-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--secondary-color); margin-bottom: 8px; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; outline: none; }
        .btn-submit { background: var(--primary-color); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; display: flex; gap: 8px; justify-content: center; }
        
        .dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 30px; }
        .chart-container { background: var(--white); padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow); height: 350px; }
        .stat-card { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; padding: 25px; border-radius: var(--border-radius); box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: center; margin-bottom: 25px; }
        .stat-card.secondary { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-number { font-size: 36px; font-weight: 700; margin: 10px 0; }
        
        .table-container { background: var(--white); border-radius: var(--border-radius); box-shadow: var(--shadow); overflow: hidden; }
        .table-header { padding: 20px; border-bottom: 1px solid #e2e8f0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px 20px; text-align: left; font-size: 14px; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; font-weight: 600; color: var(--secondary-color); }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-size: 14px; }
        .alert-danger { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <?php include "taskbarbch.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <h2>Thống Kê Hoạt Động</h2>
                <p>Xem báo cáo số liệu tham gia theo thời gian</p>
            </div>
        </div>

        <?= $message ?>

        <div class="filter-card">
            <form method="POST" action="" class="filter-form">
                <div class="form-group">
                    <label>Từ ngày</label>
                    <input type="date" name="tu_ngay" class="form-control" value="<?= $tu_ngay ?>" required>
                </div>
                <div class="form-group">
                    <label>Đến ngày</label>
                    <input type="date" name="den_ngay" class="form-control" value="<?= $den_ngay ?>" required>
                </div>
                <div class="form-group">
                    <label>Lọc theo thành viên Chi hội</label>
                    <select name="id_chi_hoi" class="form-control">
                        <option value="all">-- Tất cả sinh viên --</option>
                        <?php foreach ($ds_chi_hoi as $ch): ?>
                            <option value="<?= $ch['id_chi_hoi'] ?>" <?= $id_chi_hoi == $ch['id_chi_hoi'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ch['ten_chi_hoi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-filter"></i> Thống kê
                </button>
            </form>
        </div>

        <?php if (!empty($data_thong_ke)): ?>
        
        <div class="dashboard-grid">
            <div class="chart-container">
                <canvas id="activityChart"></canvas>
            </div>
            <div class="summary-col">
                <div class="stat-card">
                    <i class="fa-solid fa-calendar-check"></i>
                    <div class="stat-number"><?= count($data_thong_ke) ?></div>
                    <div class="stat-label">Hoạt động diễn ra</div>
                </div>
                <div class="stat-card secondary">
                    <i class="fa-solid fa-user-check"></i>
                    <div class="stat-number">
                        <?php 
                            $tong_sv = 0;
                            foreach($data_thong_ke as $d) $tong_sv += $d['so_luong_thuc_te'];
                            echo number_format($tong_sv);
                        ?>
                    </div>
                    <div class="stat-label">Lượt tham gia (<?= $id_chi_hoi == 'all' ? 'Toàn bộ' : 'Theo chi hội lọc' ?>)</div>
                </div>
            </div>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>Danh sách chi tiết</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Tên hoạt động</th>
                        <th>Địa điểm</th>
                        <th>Ngày bắt đầu</th>
                        <th>Số lượng tham gia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($data_thong_ke as $row): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($row['ten_hoat_dong']) ?></strong></td>
                        <td><i class="fa-solid fa-location-dot" style="color:#64748b"></i> <?= htmlspecialchars($row['dia_diem']) ?></td>
                        <td><?= date('H:i d/m/Y', strtotime($row['thoi_gian_bat_dau'])) ?></td>
                        <td style="font-weight:bold; color:#2563eb">
                            <?= number_format($row['so_luong_thuc_te']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

    </div>

    <script>
        <?php if (!empty($chart_labels)): ?>
        const ctx = document.getElementById('activityChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    label: 'Số lượng tham gia',
                    data: <?= json_encode($chart_data) ?>,
                    backgroundColor: 'rgba(37, 99, 235, 0.7)',
                    borderColor: 'rgba(37, 99, 235, 1)',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Top 5 hoạt động có lượt tham gia cao nhất' }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
        <?php endif; ?>
    </script>

</body>
</html>