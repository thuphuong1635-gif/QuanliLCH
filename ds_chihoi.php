<?php
include "config.php";
$stmt = $conn->query("SELECT * FROM ChiHoi");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Danh sách Chi hội</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI', Tahoma, sans-serif;
}
body{
    display:flex;
    background:linear-gradient(120deg,#e0f2fe,#f8fafc);
}

/* Sidebar */
.sidebar{
    width:250px;
    background:linear-gradient(180deg,#0f172a,#1e293b);
    color:#fff;
    min-height:100vh;
    padding:25px;
}
.sidebar h2{
    text-align:center;
    margin-bottom:35px;
    font-size:22px;
}
.sidebar ul li{
    list-style:none;
    margin:15px 0;
}
.sidebar ul li a{
    color:#fff;
    text-decoration:none;
    padding:12px;
    display:block;
    border-radius:8px;
    transition:0.3s;
}
.sidebar ul li a:hover{
    background:#2563eb;
}

/* Main */
.main{
    flex:1;
    padding:35px;
}
h1{
    margin-bottom:25px;
    color:#0f172a;
}

/* Cards */
.chihoi-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(240px,1fr));
    gap:25px;
}
.chihoi-card{
    background:white;
    padding:25px;
    border-radius:15px;
    text-decoration:none;
    color:#0f172a;
    box-shadow:0 10px 25px rgba(0,0,0,0.08);
    transition:0.3s;
    position:relative;
}
.chihoi-card::before{
    content:"";
    position:absolute;
    top:0;
    left:0;
    height:6px;
    width:100%;
    background:linear-gradient(90deg,#3b82f6,#06b6d4);
    border-radius:15px 15px 0 0;
}
.chihoi-card:hover{
    transform:translateY(-8px);
    box-shadow:0 18px 40px rgba(0,0,0,0.15);
}
.chihoi-card h3{
    margin-bottom:10px;
    font-size:18px;
}
.chihoi-card p{
    color:#475569;
}
</style>

</head>
<body>
<div class="main">
    <h1>📌 Danh sách Chi hội</h1>

    <div class="chihoi-grid">
        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
            <a class="chihoi-card" href="chihoi_detail.php?id=<?= $row['id_chi_hoi'] ?>">
                <h3><?= $row['ten_chi_hoi'] ?></h3>
                <p>Mã chi hội: <?= $row['id_chi_hoi'] ?></p>
            </a>
        <?php } ?>
    </div>
</div>

</body>
</html>
