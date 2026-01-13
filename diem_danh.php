<?php
session_start();
require_once "config.php";
if (!isset($_SESSION['id_nguoi_dung'])) { header("Location: login.php"); exit(); }

$id_hoat_dong = $_GET['id'] ?? 0;

// Xử lý lưu điểm danh
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['trang_thai'])) {
        foreach ($_POST['trang_thai'] as $id_user => $status) {
            $sql = "UPDATE ThamGiaHoatDong SET trang_thai = ? WHERE id_hoat_dong = ? AND id_nguoi_dung = ?";
            $conn->prepare($sql)->execute([$status, $id_hoat_dong, $id_user]);
        }
        $msg = "Đã lưu điểm danh!";
    }
}

// Lấy thông tin hoạt động
$hd = $conn->query("SELECT ten_hoat_dong FROM HoatDong WHERE id_hoat_dong = $id_hoat_dong")->fetch();

// Lấy danh sách đăng ký
$sql = "SELECT nd.id_nguoi_dung, nd.ho_ten, nd.email, tg.trang_thai, tg.ngay_dang_ki 
        FROM ThamGiaHoatDong tg 
        JOIN NguoiDung nd ON tg.id_nguoi_dung = nd.id_nguoi_dung 
        WHERE tg.id_hoat_dong = ? ORDER BY nd.ho_ten ASC";
$stmt = $conn->prepare($sql);
$stmt->execute([$id_hoat_dong]);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Điểm Danh</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    :root { --primary: #2563eb; }
    body { background: #f8fafc; font-family: 'Segoe UI', sans-serif; display: flex; margin: 0; }
    .main { margin-left: 90px; padding: 30px; flex: 1; }
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .table-box { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f1f5f9; }
    th { color: #64748b; font-size: 13px; text-transform: uppercase; }
    .status-select { padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0; width: 100%; }
    .btn-save { background: var(--primary); color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
    .tag { font-size: 12px; padding: 3px 8px; border-radius: 12px; background: #eee; }
</style>
</head>
<body>
<?php include "taskbarbch.php"; ?>
<div class="main">
    <div class="header">
        <div>
            <a href="quanly_hoatdong.php" style="text-decoration:none; color:#64748b; font-size:14px;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
            <h2>Điểm danh: <?= htmlspecialchars($hd['ten_hoat_dong']) ?></h2>
        </div>
        <?php if(isset($msg)) echo "<span style='color:green; font-weight:bold'>$msg</span>"; ?>
    </div>

    <form method="POST" class="table-box">
        <table>
            <thead>
                <tr>
                    <th>Hội viên</th>
                    <th>Email</th>
                    <th>Ngày đăng ký</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($list as $row): ?>
                <tr>
                    <td style="font-weight:600"><?= htmlspecialchars($row['ho_ten']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['ngay_dang_ki'])) ?></td>
                    <td>
                        <select name="trang_thai[<?= $row['id_nguoi_dung'] ?>]" class="status-select" 
                            style="background: <?= $row['trang_thai'] == 'Da_Tham_Gia' ? '#dcfce7' : ($row['trang_thai'] == 'Vang_Khong_Phep' ? '#fee2e2' : 'white') ?>">
                            <option value="Da_Dang_Ky" <?= $row['trang_thai'] == 'Da_Dang_Ky' ? 'selected' : '' ?>>Đã đăng ký</option>
                            <option value="Da_Tham_Gia" <?= $row['trang_thai'] == 'Da_Tham_Gia' ? 'selected' : '' ?>>Đã tham gia</option>
                            <option value="Vang_Phep" <?= $row['trang_thai'] == 'Vang_Phep' ? 'selected' : '' ?>>Vắng (Có phép)</option>
                            <option value="Vang_Khong_Phep" <?= $row['trang_thai'] == 'Vang_Khong_Phep' ? 'selected' : '' ?>>Vắng (K.Phép)</option>
                        </select>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="margin-top:20px; text-align:right;">
            <button type="submit" class="btn-save"><i class="fa-solid fa-save"></i> Lưu Điểm Danh</button>
        </div>
    </form>
</div>
</body>
</html>