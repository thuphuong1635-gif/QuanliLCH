<!-- SIDEBAR BCH -->
<div class="sidebar">

    <!-- LOGO -->
    <div class="logo">
        <i class="fa-solid fa-people-group"></i>
    </div>

    <!-- MENU -->
    <div class="menu">
        <a href="bch_dashboard.php" class="<?= basename($_SERVER['PHP_SELF'])=='bch_dashboard.php'?'active':'' ?>">
            <i class="fa-solid fa-house"></i>
            <span>Trang BCH</span>
        </a>

        <a href="quanly_chihoi_bch.php" class="<?= basename($_SERVER['PHP_SELF'])=='quanly_chihoi_bch.php'?'active':'' ?>">
            <i class="fa-solid fa-sitemap"></i>
            <span>Quản lý Chi hội</span>
        </a>

        <a href="quanly_vankien.php" class="<?= basename($_SERVER['PHP_SELF'])=='quanly_vankien.php'?'active':'' ?>">
            <i class="fa-solid fa-folder-open"></i>
            <span>Quản lý văn kiện</span>
        </a>

        <a href="quanly_hoatdong.php" class="<?= basename($_SERVER['PHP_SELF'])=='quanly_hoatdong.php'?'active':'' ?>">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Quản lý hoạt động</span>
        </a>

        <a href="quanly_taichinh.php" class="<?= basename($_SERVER['PHP_SELF'])=='quanly_taichinh.php'?'active':'' ?>">
            <i class="fa-solid fa-wallet"></i>
            <span>Quản lý tài chính</span>
        </a>

        <a href="thongbao_bch.php" class="<?= basename($_SERVER['PHP_SELF'])=='thongbao_bch.php'?'active':'' ?>">
            <i class="fa-solid fa-bullhorn"></i>
            <span>Thông báo</span>
        </a>

        <a href="thongke_hoatdong.php" class="<?= basename($_SERVER['PHP_SELF'])=='thongke_hoatdong.php'?'active':'' ?>">
            <i class="fa-solid fa-chart-column"></i>
            <span>Thống kê hoạt động</span>
        </a>

        <a href="hotro_hoivien.php" class="<?= basename($_SERVER['PHP_SELF'])=='hotro_hoivien.php'?'active':'' ?>">
            <i class="fa-solid fa-headset"></i>
            <span>Hỗ trợ hội viên</span>
        </a>

        <!-- ĐÁNH GIÁ HỆ THỐNG (đưa lên chung menu) -->
        <a href="javascript:void(0)" onclick="showFeedbackModal()">
            <i class="fa-solid fa-star"></i>
            <span>Đánh giá hệ thống</span>
        </a>
    </div>

    <!-- LOGOUT (GIỮ NGUYÊN NHƯ CŨ) -->
    <div class="logout-box">
        <a href="javascript:void(0)" class="logout-btn" onclick="showLogoutModal()">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Đăng xuất</span>
        </a>
    </div>

</div>

<!-- MODAL ĐÁNH GIÁ -->
<div id="feedbackModal" class="logout-modal">
    <div class="logout-modal-content">
        <h3>Đánh giá hệ thống</h3>

        <!-- CHỌN SAO -->
        <div class="star-rating">
            <i class="fa-solid fa-star" data-value="1"></i>
            <i class="fa-solid fa-star" data-value="2"></i>
            <i class="fa-solid fa-star" data-value="3"></i>
            <i class="fa-solid fa-star" data-value="4"></i>
            <i class="fa-solid fa-star" data-value="5"></i>
        </div>

        <!-- NHẬN XÉT -->
        <textarea id="nhan_xet" placeholder="Nhận xét chi tiết (không bắt buộc)..."></textarea>

        <div class="logout-actions">
            <button onclick="hideFeedbackModal()">Hủy</button>
            <button onclick="submitFeedback()">Gửi</button>
        </div>
    </div>
</div>

<div id="logoutModal" class="logout-modal">
    <div class="logout-modal-content">
        <h3>Xác nhận đăng xuất</h3>
        <p>Bạn có muốn đăng xuất không?</p>
        <div class="logout-actions">
            <button onclick="hideLogoutModal()">Hủy</button>
            <a href="logout.php">Đăng xuất</a>
        </div>
    </div>
</div>


<style>
/* ===== SIDEBAR ===== */
.sidebar{
    width:90px;
    background:linear-gradient(180deg,#ffffff,#e2e8f0);
    height:100vh;
    display:flex;
    flex-direction:column;
    align-items:center;
    padding:20px 0;
    border-right:1px solid #e5e7eb;
    position:fixed;
    z-index:100;
}

.logo{
    font-size:28px;
    color:#2563eb;
    margin-bottom:40px;
}

.menu{
    display:flex;
    flex-direction:column;
    gap:10px;
}

.menu a{
    width:50px;
    height:50px;
    border-radius:14px;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#64748b;
    text-decoration:none;
    position:relative;
    transition:.3s;
}

.menu a:hover,
.menu a.active{
    background:#2563eb;
    color:white;
}

.logout-modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.4);
    z-index:1000;
}
.logout-modal-content{
    background:white;
    width:300px;
    margin:15% auto;
    padding:20px;
    border-radius:12px;
    text-align:center;
}


.menu a span{
    position:absolute;
    left:65px;
    background:#1e293b;
    color:white;
    padding:6px 12px;
    border-radius:8px;
    white-space:nowrap;
    opacity:0;
    pointer-events:none;
    transition:.3s;
    z-index:999;
}

.menu a:hover span{
    opacity:1;
}


/* ===== LOGOUT ===== */
.logout-box{
    margin-top:auto;
    padding-bottom:20px;
}

.logout-btn{
    width:50px;
    height:50px;
    border-radius:14px;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#ef4444;
    text-decoration:none;
    position:relative;
    transition:.3s;
}

.logout-btn:hover{
    background:#ef4444;
    color:white;
}

.logout-btn span{
    position:absolute;
    left:65px;
    background:#ef4444;
    color:white;
    padding:6px 12px;
    border-radius:8px;
    white-space:nowrap;
    opacity:0;
    pointer-events:none;
    transition:.3s;
    z-index:999;
}

.logout-btn:hover span{
    opacity:1;
}

/* ===== MODAL ===== */
.logout-modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.4);
    z-index:1000;
}

.logout-modal-content h3 {
    margin-bottom: 15px; /* cách tiêu đề với nội dung */
    font-size: 20px;
}

.logout-modal-content p {
    margin-bottom: 25px; /* cách nội dung với nút */
    font-size: 16px;
    line-height: 1.5;
}

.logout-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 10px; /* thêm khoảng cách trên */
}

.logout-actions button,
.logout-actions a {
    padding: 10px 20px; /* lớn hơn padding mặc định */
    font-size: 16px;
}


.logout-actions button{
    padding:8px 18px;
    border:none;
    border-radius:10px;
    background:#e5e7eb;
    cursor:pointer;
}

.logout-actions a{
    padding:8px 18px;
    border-radius:10px;
    background:#ef4444;
    color:white;
    text-decoration:none;
}
/* ===== FEEDBACK ===== */
.feedback-box{
    padding-bottom:15px;
}

.feedback-btn{
    width:50px;
    height:50px;
    border-radius:14px;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#facc15;
    text-decoration:none;
    position:relative;
    transition:.3s;
}

.feedback-btn:hover{
    background:#facc15;
    color:#1e293b;
}

.feedback-btn span{
    position:absolute;
    left:65px;
    background:#facc15;
    color:#1e293b;
    padding:6px 12px;
    border-radius:8px;
    white-space:nowrap;
    opacity:0;
    pointer-events:none;
    transition:.3s;
    z-index:999;
}

.feedback-btn:hover span{
    opacity:1;
}

.logout-modal textarea{
    width:100%;
    height:100px;
    margin:15px 0;
    padding:10px;
    border-radius:10px;
    border:1px solid #e5e7eb;
    resize:none;
    font-family:inherit;
}

.btn-submit{
    background:#2563eb;
    color:white;
    border:none;
    border-radius:10px;
    padding:8px 18px;
    cursor:pointer;
}

/* ===== STAR RATING ===== */
.star-rating{
    display:flex;
    justify-content:center;
    gap:8px;
    margin:15px 0;
}

.star-rating i{
    font-size:32px;
    color:#e5e7eb;
    cursor:pointer;
    transition:.2s;
}

.star-rating i.active{
    color:#facc15;
}

.sidebar-footer{
    margin-top:auto;
    padding-bottom:20px;
    display:flex;
    flex-direction:column;
    gap:14px;
}
.btn-submit{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:white;
    border:none;
    border-radius:12px;
    padding:10px 22px;
    cursor:pointer;
    font-weight:600;
    transition:.25s;
    box-shadow:0 8px 18px rgba(37,99,235,.35);
}

.btn-submit:hover{
    transform:translateY(-2px);
    box-shadow:0 14px 26px rgba(37,99,235,.45);
}

.star-rating label{
    font-size:32px;
    color:#e5e7eb;
    cursor:pointer;
    transition:.2s;
}

.star-rating input:checked ~ label,
.star-rating label:hover,
.star-rating label:hover ~ label{
    color:#facc15;
}

/* textarea đã có, giữ nguyên */

</style>

<script>
function showLogoutModal(){
    document.getElementById('logoutModal').style.display = 'block';
}
function hideLogoutModal(){
    document.getElementById('logoutModal').style.display = 'none';
}

function showFeedbackModal(){
    document.getElementById('feedbackModal').style.display = 'block';
}
function hideFeedbackModal(){
    document.getElementById('feedbackModal').style.display = 'none';
}

let selectedRating = 0;

document.querySelectorAll('.star-rating i').forEach(star => {
    star.addEventListener('click', () => {
        selectedRating = star.getAttribute('data-value');

        document.querySelectorAll('.star-rating i').forEach(s => {
            s.classList.remove('active');
            if (s.getAttribute('data-value') <= selectedRating) {
                s.classList.add('active');
            }
        });
    });
});

function submitFeedback(){
    if(selectedRating == 0){
        alert("Vui lòng chọn số sao đánh giá");
        return;
    }

    const nhanXet = document.getElementById('nhan_xet').value;

    fetch("xuly_danhgia.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `so_sao=${selectedRating}&nhan_xet=${encodeURIComponent(nhanXet)}`
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === "success"){
            alert("Cảm ơn bạn đã đánh giá");
            hideFeedbackModal();
            document.getElementById('nhan_xet').value = "";
            selectedRating = 0;
            document.querySelectorAll('.star-rating i').forEach(s => s.classList.remove('active'));
        } else {
            alert(data.msg);
        }
    })
    .catch(err => {
        console.error(err);
        alert("Lỗi khi gửi đánh giá");
    });
}


</script>
