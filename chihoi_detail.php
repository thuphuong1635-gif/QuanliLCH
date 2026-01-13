<?php
include "config.php";
$id = $_GET['id'] ?? 0;

/* Lấy tên chi hội */
$stmtCH = $conn->prepare("SELECT ten_chi_hoi FROM ChiHoi WHERE id_chi_hoi = ?");
$stmtCH->execute([$id]);
$chihoi = $stmtCH->fetch(PDO::FETCH_ASSOC);

/* Lấy danh sách hội viên */
$stmt = $conn->prepare("SELECT * FROM NguoiDung WHERE id_chi_hoi = ?");
$stmt->execute([$id]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title><?= $chihoi['ten_chi_hoi'] ?? 'Chi hội' ?></title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI', Tahoma, sans-serif;
}
body{
    background:#f1f5f9;
}

/* CONTENT CHỪA CHỖ TASKBAR */
.content{
    margin-left:90px;   /* QUAN TRỌNG: không đè taskbar */
    padding:35px;
}

/* Header */
h1{
    margin-bottom:20px;
    color:#0f172a;
}

/* Back button */
.back{
    display:inline-block;
    margin-bottom:20px;
    text-decoration:none;
    background:#2563eb;
    color:white;
    padding:10px 16px;
    border-radius:8px;
}
.back:hover{
    background:#1d4ed8;
}

/* Table */
table{
    width:100%;
    background:white;
    border-radius:15px;
    overflow:hidden;
    box-shadow:0 10px 25px rgba(0,0,0,0.08);
}
th,td{
    padding:14px;
    text-align:left;
}
th{
    background:linear-gradient(90deg,#1e40af,#2563eb);
    color:white;
}
tr:nth-child(even){
    background:#f8fafc;
}
tr:hover{
    background:#e0f2fe;
}
.empty{
    text-align:center;
    color:#64748b;
}
</style>

</head>
<body>

<?php include "taskbarqtv.php"; ?>

<div class="content">

    <a class="back" href="ds_chihoi.php">← Quay lại</a>

    <h1>🏫 <?= $chihoi['ten_chi_hoi'] ?? 'Không tìm thấy chi hội' ?></h1>

    <table>
        <thead>
            <tr>
                <th>Họ tên</th>
                <th>Ngày sinh</th>
                <th>Giới tính</th>
                <th>Dân tộc</th>
                <th>Chức vụ</th>
                <th>Vai trò</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if($stmt->rowCount() == 0){
            echo "<tr><td colspan='7' class='empty'>Chưa có hội viên</td></tr>";
        }
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        ?>
            <tr>
                <td><?= htmlspecialchars($row['ho_ten']) ?></td>
                <td><?= $row['ngay_sinh'] ?></td>
                <td><?= $row['gioi_tinh'] ?></td>
                <td><?= $row['dan_toc'] ?></td>
                <td><?= $row['chuc_vu'] ?></td>
                <td><?= $row['vai_tro'] ?></td>
                <td><?= $row['email'] ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

</div>

</body>
</html>
