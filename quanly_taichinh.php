<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];

/* ===== LƯU THU CHI ===== */
if (isset($_POST['luu_quy'])) {
    $stmt = $conn->prepare("
        INSERT INTO Quy
        (ten_khoan_quy, loai_thu_chi, so_tien, ngay_thu_chi, nam_hoc, ghi_chu, id_nguoi_dung)
        VALUES (?,?,?,?,?,?,?)
    ");
    $stmt->execute([
        $_POST['ten_khoan_quy'],
        $_POST['loai_thu_chi'],
        $_POST['so_tien'],
        $_POST['ngay_thu_chi'],
        $_POST['nam_hoc'],
        $_POST['ghi_chu'],
        $id_nguoi_dung
    ]);
}

/* ===== DỮ LIỆU ===== */
$ds_quy = $conn->query("SELECT * FROM Quy ORDER BY ngay_thu_chi DESC")->fetchAll();

$tong_thu = $conn->query("SELECT SUM(so_tien) FROM Quy WHERE loai_thu_chi='Thu'")->fetchColumn() ?? 0;
$tong_chi = $conn->query("SELECT SUM(so_tien) FROM Quy WHERE loai_thu_chi='Chi'")->fetchColumn() ?? 0;
$so_du = $tong_thu - $tong_chi;

/* ===== THỐNG KÊ THEO NĂM ===== */
$thong_ke_nam = $conn->query("
    SELECT 
        nam_hoc,
        SUM(CASE WHEN loai_thu_chi='Thu' THEN so_tien ELSE 0 END) AS tong_thu,
        SUM(CASE WHEN loai_thu_chi='Chi' THEN so_tien ELSE 0 END) AS tong_chi
    FROM Quy
    GROUP BY nam_hoc
    ORDER BY nam_hoc DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quản lý Thu – Chi</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{box-sizing:border-box}

/* BODY */
body{
    margin:0;
    font-family:Segoe UI,sans-serif;
    background:#f4f6f9;
    overflow:hidden;
}

/* CONTENT – KHỚP CHÍNH XÁC SIDEBAR */
.main-content{
    margin-left:90px; /* 👈 PHẢI BẰNG WIDTH SIDEBAR */
    height:100vh;
    overflow-y:auto;
    padding:24px;
}

/* TAB */
.tabs{
    display:flex;
    gap:10px;
    margin-bottom:20px;
}

.tabs button{
    padding:10px 22px;
    border:none;
    border-radius:8px;
    background:#e5e7eb;
    cursor:pointer;
    font-weight:600;
}

.tabs button.active{
    background:#2563eb;
    color:#fff;
}

/* CARD */
.card{
    background:#fff;
    border-radius:12px;
    padding:22px;
    margin-bottom:24px;
    box-shadow:0 4px 12px rgba(0,0,0,.08);
}

/* FORM */
.form-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:15px;
}

.form-grid input,
.form-grid select,
.form-grid textarea{
    width:100%;
    padding:10px;
    border-radius:6px;
    border:1px solid #ccc;
}

.form-grid textarea{grid-column:span 2}

.btn{
    margin-top:15px;
    padding:12px 26px;
    background:#2563eb;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
}

/* SUMMARY */
.summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:20px;
    margin-bottom:24px;
}

.summary .box{
    background:#fff;
    padding:20px;
    border-radius:12px;
    text-align:center;
    box-shadow:0 4px 12px rgba(0,0,0,.08);
}

.thu{border-left:6px solid #16a34a}
.chi{border-left:6px solid #dc2626}
.du{border-left:6px solid #2563eb}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
}

th,td{
    padding:12px;
    border-bottom:1px solid #e5e7eb;
    text-align:center;
}

th{background:#f1f5f9}

.text-thu{color:green;font-weight:bold}
.text-chi{color:red;font-weight:bold}

/* TAB CONTENT */
.tab-content{display:none}
.tab-content.active{display:block}
</style>
</head>

<body>

<?php include "taskbarbch.php"; ?>

<div class="main-content">

<div class="tabs">
    <button class="active" onclick="openTab('tab1')"> Ghi thu – chi</button>
    <button onclick="openTab('tab2')"> Lịch sử & Thống kê</button>
</div>

<!-- TAB 1 -->
<div id="tab1" class="tab-content active">
<div class="card">
<h2>Ghi Thu – Chi</h2>
<form method="post">
<div class="form-grid">
<input name="ten_khoan_quy" placeholder="Tên khoản" required>
<select name="loai_thu_chi">
<option value="Thu">Thu</option>
<option value="Chi">Chi</option>
</select>
<input type="number" name="so_tien" placeholder="Số tiền" required>
<input type="date" name="ngay_thu_chi" required>
<input name="nam_hoc" placeholder="Năm học (VD: 2024-2025)">
<textarea name="ghi_chu" placeholder="Ghi chú"></textarea>
</div>
<button class="btn" name="luu_quy">Lưu</button>
</form>
</div>
</div>

<!-- TAB 2 -->
<div id="tab2" class="tab-content">

<!-- TỔNG -->
<div class="summary">
<div class="box thu">Tổng thu<br><b><?=number_format($tong_thu)?> đ</b></div>
<div class="box chi">Tổng chi<br><b><?=number_format($tong_chi)?> đ</b></div>
<div class="box du">Số dư<br><b><?=number_format($so_du)?> đ</b></div>
</div>

<!-- THỐNG KÊ THEO NĂM -->
<div class="card">
<h3>📆 Thống kê theo năm học</h3>
<table>
<tr>
<th>Năm học</th><th>Tổng thu</th><th>Tổng chi</th><th>Số dư</th>
</tr>
<?php foreach($thong_ke_nam as $n): ?>
<tr>
<td><?= $n['nam_hoc'] ?></td>
<td class="text-thu"><?= number_format($n['tong_thu']) ?> đ</td>
<td class="text-chi"><?= number_format($n['tong_chi']) ?> đ</td>
<td><b><?= number_format($n['tong_thu'] - $n['tong_chi']) ?> đ</b></td>
</tr>
<?php endforeach ?>
</table>
</div>

<!-- LỊCH SỬ -->
<div class="card">
<h3>📋 Lịch sử thu – chi</h3>
<table>
<tr>
<th>Tên</th><th>Loại</th><th>Số tiền</th><th>Ngày</th><th>Năm</th><th>Ghi chú</th>
</tr>
<?php foreach($ds_quy as $r): ?>
<tr>
<td><?=htmlspecialchars($r['ten_khoan_quy'])?></td>
<td class="<?= $r['loai_thu_chi']=='Thu'?'text-thu':'text-chi' ?>">
<?= $r['loai_thu_chi'] ?>
</td>
<td><?=number_format($r['so_tien'])?> đ</td>
<td><?= $r['ngay_thu_chi'] ?></td>
<td><?= $r['nam_hoc'] ?></td>
<td><?= $r['ghi_chu'] ?></td>
</tr>
<?php endforeach ?>
</table>
</div>

</div>
</div>

<script>
function openTab(id){
document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
document.querySelectorAll('.tabs button').forEach(b=>b.classList.remove('active'));
document.getElementById(id).classList.add('active');
event.target.classList.add('active');
}
</script>

</body>
</html>
