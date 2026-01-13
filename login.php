<?php
session_start();
require_once 'config.php';

/* =====================================================
   1. TỰ ĐỘNG ĐĂNG NHẬP NẾU CÓ COOKIE
===================================================== */
if (!isset($_SESSION['id_nguoi_dung']) && isset($_COOKIE['remember_user'])) {

    $uid = $_COOKIE['remember_user'];

    $stmt = $conn->prepare("
        SELECT id_nguoi_dung, ho_ten, vai_tro
        FROM NguoiDung
        WHERE id_nguoi_dung = :uid
    ");
    $stmt->bindParam(':uid', $uid, PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['id_nguoi_dung'] = $user['id_nguoi_dung'];
        $_SESSION['ho_ten']        = $user['ho_ten'];
        $_SESSION['vai_tro']       = $user['vai_tro'];

        // Điều hướng theo vai trò
        switch ($user['vai_tro']) {
            case 'QTV':
                header("Location: admin_dashboard.php");
                break;
            case 'BCH':
                header("Location: bch_dashboard.php");
                break;
            default:
                header("Location: member_dashboard.php");
        }
        exit();
    }
}

$error = '';

/* =====================================================
   2. XỬ LÝ FORM ĐĂNG NHẬP
===================================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($email === '' || $password === '') {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    } else {

        $stmt = $conn->prepare("
            SELECT id_nguoi_dung, ho_ten, mat_khau, vai_tro
            FROM NguoiDung
            WHERE email = :email
        ");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // ⚠️ Hiện tại so sánh chuỗi trực tiếp (đúng với DB của bạn)
        if ($user && $password === $user['mat_khau']) {

            // ✅ SET SESSION CHUẨN
            $_SESSION['id_nguoi_dung'] = $user['id_nguoi_dung'];
            $_SESSION['ho_ten']        = $user['ho_ten'];
            $_SESSION['vai_tro']       = $user['vai_tro'];

            // ✅ GHI NHỚ ĐĂNG NHẬP
            if ($remember) {
                setcookie(
                    'remember_user',
                    $user['id_nguoi_dung'],
                    time() + (86400 * 30),
                    "/"
                );
            }

            // ✅ ĐIỀU HƯỚNG
            switch ($user['vai_tro']) {
                case 'QTV':
                    header("Location: admin_dashboard.php");
                    break;
                case 'BCH':
                    header("Location: bch_dashboard.php");
                    break;
                default:
                    header("Location: member_dashboard.php");
            }
            exit();

        } else {
            $error = "Email hoặc mật khẩu không chính xác!";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - Liên Chi Hội</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ... Giữ nguyên CSS cũ ... */
        /* Thêm CSS cho checkbox */
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 14px;
            color: #333;
        }
        .remember-me input {
            margin-right: 8px;
            width: 16px;
            height: 16px;
            accent-color: #2193b0;
            cursor: pointer;
        }
        /* ... CSS cũ ... */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: url('anhnen.jpg') no-repeat center center/cover; position: relative; }
        body::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.1); z-index: 1; }
        .login-container { position: relative; z-index: 2; width: 400px; background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.5); padding: 40px; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1); }
        h2 { text-align: center; color: #333; margin-bottom: 30px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .input-group { position: relative; margin-bottom: 25px; }
        .input-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #666; font-size: 18px; }
        .input-group input { width: 100%; padding: 12px 15px 12px 45px; border: none; outline: none; background: rgba(255, 255, 255, 0.9); border-radius: 30px; font-size: 16px; color: #333; box-shadow: inset 2px 2px 5px rgba(0,0,0,0.05); transition: 0.3s; }
        .input-group input:focus { box-shadow: 0 0 10px rgba(0, 123, 255, 0.3); background: #fff; }
        .btn-login { width: 100%; padding: 12px; border: none; border-radius: 30px; background: linear-gradient(45deg, #2193b0, #6dd5ed); color: white; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.4s; box-shadow: 0 5px 15px rgba(33, 147, 176, 0.3); }
        .btn-login:hover { background: linear-gradient(45deg, #1c7a94, #5bc0de); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(33, 147, 176, 0.4); }
        .error-msg { color: #ff4757; text-align: center; margin-bottom: 15px; font-size: 14px; font-weight: 500; background: rgba(255, 255, 255, 0.8); padding: 5px; border-radius: 5px; }
        .footer-text { text-align: center; margin-top: 20px; font-size: 13px; color: #555; }
        .footer-text a { text-decoration: none; color: #2193b0; font-weight: 600; }
    </style>
</head>
<body>

    <div class="login-container">
        <h2>Đăng Nhập</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Email trường / cá nhân" required>
            </div>

            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Mật khẩu" required>
            </div>

            <div class="remember-me">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember">Ghi nhớ đăng nhập</label>
            </div>

            <button type="submit" class="btn-login">ĐĂNG NHẬP HỆ THỐNG</button>
        </form>

        <div class="footer-text">
            Hệ thống quản lý Liên Chi Hội Sinh Viên<br>
        </div>
    </div>

</body>
</html>