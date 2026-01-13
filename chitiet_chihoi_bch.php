<?php
session_start();
require_once "config.php";

/* ===== 1. KIỂM TRA ĐĂNG NHẬP ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    // header("Location: login.php");
}

/* ===== 2. LẤY ID CHI HỘI & NĂM HỌC ===== */
$id_chi_hoi = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_chi_hoi <= 0) {
    die("ID Chi hội không hợp lệ!");
}

$namHocHienTai = isset($_GET['year']) ? $_GET['year'] : "2024-2025";
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';

/* ===== 3. LẤY THÔNG TIN CHI HỘI ===== */
try {
    $stmt = $conn->prepare("SELECT * FROM ChiHoi WHERE id_chi_hoi = ?");
    $stmt->execute([$id_chi_hoi]);
    $chiHoi = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$chiHoi) die("Chi hội không tồn tại.");
} catch (PDOException $e) {
    die("Lỗi truy vấn: " . $e->getMessage());
}

/* ===== 4. LẤY DANH SÁCH HỘI VIÊN ===== */
try {
    $sql = "SELECT * FROM NguoiDung WHERE id_chi_hoi = :id_chi_hoi";
    if ($keyword) {
        $sql .= " AND (ho_ten LIKE :keyword OR id_nguoi_dung LIKE :keyword)";
    }
    $sql .= " ORDER BY ho_ten ASC";

    $stmt = $conn->prepare($sql);
    $params = [':id_chi_hoi' => $id_chi_hoi];
    if ($keyword) $params[':keyword'] = "%$keyword%";
    
    $stmt->execute($params);
    $hoiVien = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Lỗi: " . $e->getMessage());
}

/* ===== 5. LOGIC XUẤT FILE EXCEL (CSV) ===== */
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $filename = "Danh_sach_" . str_replace(' ', '_', $chiHoi['ten_chi_hoi']) . "_" . date('Ymd') . ".csv";
    
    // Header cho trình duyệt để tải file
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // Xuất BOM để Excel hiểu tiếng Việt UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Tiêu đề cột
    fputcsv($output, ['STT', 'Mã ID', 'Họ và tên', 'Ngày sinh', 'Giới tính', 'Dân tộc', 'Chức vụ']);
    
    // Dữ liệu
    foreach ($hoiVien as $index => $row) {
        fputcsv($output, [
            $index + 1,
            $row['id_nguoi_dung'],
            $row['ho_ten'],
            $row['ngay_sinh'],
            $row['gioi_tinh'],
            $row['dan_toc'],
            $row['chuc_vu']
        ]);
    }
    fclose($output);
    exit();
}

/* ===== THỐNG KÊ ===== */
$tongHoiVien = count($hoiVien);
$countNam = 0; $countNu = 0; $countDanToc = 0;
foreach ($hoiVien as $hv) {
    $gt = mb_strtolower(trim($hv['gioi_tinh'] ?? ''));
    if ($gt == 'nam') $countNam++;
    elseif (in_array($gt, ['nữ', 'nu'])) $countNu++;
    $dt = mb_strtolower(trim($hv['dan_toc'] ?? ''));
    if ($dt != 'kinh' && $dt != '') $countDanToc++;
}

function getChucVuLabel($code) {
    $map = [ 'CHT'=>'Chi hội trưởng', 'CHP'=>'Chi hội phó', 'UV'=>'Ủy viên', 'HV'=>'Hội viên' ];
    return $map[$code] ?? 'Hội viên';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Danh sách: <?= htmlspecialchars($chiHoi['ten_chi_hoi']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary: #2563eb; --bg-body: linear-gradient(135deg,#f8fafc,#eef2ff);
        --bg-card: #ffffff; --text-main: #0f172a; --text-muted: #64748b;
        --border: #e2e8f0; --success: #16a34a;
    }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
    body { display:flex; background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    .main { margin-left:90px; flex:1; padding:40px; }

    .header-card {
        background: var(--bg-card); padding:24px 30px; border-radius:16px;
        box-shadow:0 10px 30px rgba(0,0,0,0.05); margin-bottom:24px;
        display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px;
    }
    .header-info h2 { font-size:26px; font-weight:700; color:#1e3a8a; margin-bottom:10px; }
    
    .stats-row { display:flex; gap:10px; flex-wrap:wrap; align-items: center; }
    .stat-badge { display:inline-flex; align-items:center; gap:6px; padding:5px 12px; border-radius:8px; font-size:13px; font-weight:600; }
    .bg-total { background:#e0f2fe; color:#0369a1; }
    .bg-male { background:#dbeafe; color:#1e40af; }
    .bg-female { background:#fce7f3; color:#be185d; }
    .bg-ethnic { background:#f0fdf4; color:#15803d; border:1px solid #dcfce7; }
    
    .toolbar { display:flex; gap:12px; align-items:center; }
    .form-control { padding:10px 14px; border:1px solid var(--border); border-radius:10px; background:#fff; outline:none; font-size:14px; }
    .search-group { position:relative; }
    .search-group input { width:260px; padding-left:36px; }
    .search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#94a3b8; }
    
    /* STYLE CHO NÚT XUẤT FILE */
    .btn-export { 
        padding:10px 16px; border-radius:10px; background:var(--success); color:white; 
        font-weight:600; text-decoration:none; display:flex; gap:8px; align-items:center; 
        font-size:14px; transition:0.2s; border:none; cursor:pointer;
    }
    .btn-export:hover { background:#15803d; transform: translateY(-2px); }

    .btn-back { padding:10px 16px; border-radius:10px; border:1px solid var(--border); background:white; color:var(--text-main); font-weight:600; text-decoration:none; display:flex; gap:8px; align-items:center; font-size:14px; transition:0.2s; }
    .btn-back:hover { border-color:var(--primary); color:var(--primary); }

    .table-card { background:var(--bg-card); border-radius:16px; box-shadow:0 10px 30px rgba(0,0,0,0.05); padding:20px; overflow:hidden; }
    table { width:100%; border-collapse:separate; border-spacing:0; }
    th { background:#f1f5f9; text-transform:uppercase; font-size:12px; font-weight:700; color:var(--text-muted); padding:16px 20px; text-align:left; }
    td { padding:16px 20px; border-bottom:1px solid #f1f5f9; font-size:14px; vertical-align:middle; color:#334155; }
    
    .name-link { color:var(--primary); font-weight:600; text-decoration:none; }
    .role-badge { padding:4px 10px; border-radius:6px; font-size:12px; font-weight:700; }
    .role-bch { background:#fee2e2; color:#dc2626; }
    .role-mem { background:#f1f5f9; color:#64748b; }
</style>
</head>

<body>
    <?php include "taskbarbch.php"; ?>

    <div class="main">
        <div class="header-card">
            <div class="header-info">
                <h2><?= htmlspecialchars($chiHoi['ten_chi_hoi']) ?></h2>
                <div class="stats-row">
                    <span class="stat-badge bg-total"><i class="fa-solid fa-users"></i> <?= $tongHoiVien ?> Tổng</span>
                    <span class="stat-badge bg-male"><i class="fa-solid fa-mars"></i> <?= $countNam ?> Nam</span>
                    <span class="stat-badge bg-female"><i class="fa-solid fa-venus"></i> <?= $countNu ?> Nữ</span>
                    <span class="stat-badge bg-ethnic"><i class="fa-solid fa-leaf"></i> <?= $countDanToc ?> DTTS</span>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-group" method="get">
                    <input type="hidden" name="id" value="<?= $id_chi_hoi ?>">
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                    <input type="text" name="q" class="form-control" placeholder="Tìm tên hoặc ID..." value="<?= htmlspecialchars($keyword) ?>">
                </form>

                <a href="?id=<?= $id_chi_hoi ?>&export=csv&q=<?= urlencode($keyword) ?>" class="btn-export">
                    <i class="fa-solid fa-file-excel"></i> Xuất danh sách
                </a>

                <a href="quanly_chihoi_admin.php" class="btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Quay lại
                </a>
            </div>
        </div>

        <div class="table-card">
            <?php if ($tongHoiVien == 0): ?>
                <div style="text-align:center; padding: 40px; color:#64748b;">Trống.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th width="5%">STT</th>
                            <th width="15%">Mã ID</th>
                            <th width="30%">Họ và tên</th>
                            <th width="15%">Ngày sinh</th>
                            <th width="10%">Giới tính</th>
                            <th width="10%">Dân tộc</th>
                            <th width="15%">Chức vụ</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($hoiVien as $i => $hv): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td style="font-family:monospace; font-weight:700; color:#475569;"><?= $hv['id_nguoi_dung'] ?></td>
                            <td><a class="name-link" href="chitiet_hoivien_bch.php?id=<?= $hv['id_nguoi_dung'] ?>"><?= htmlspecialchars($hv['ho_ten']) ?></a></td>
                            <td><?= ($hv['ngay_sinh']) ? date("d/m/Y", strtotime($hv['ngay_sinh'])) : '-' ?></td>
                            <td><?= htmlspecialchars($hv['gioi_tinh']) ?></td>
                            <td><?= htmlspecialchars($hv['dan_toc']) ?></td>
                            <td>
                                <span class="role-badge <?= ($hv['chuc_vu'] != 'HV') ? 'role-bch' : 'role-mem' ?>">
                                    <?= getChucVuLabel($hv['chuc_vu']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>