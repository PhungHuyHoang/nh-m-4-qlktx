<?php
require_once 'php/config.php';
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đăng nhập - <?= APP_NAME ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <div class="icon-circle">🏠</div>
        <h1>HỆ THỐNG QUẢN LÝ KÝ TÚC XÁ</h1>
        <p class="subtitle">Sinh viên - Phòng - Hợp đồng - Hóa đơn</p>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
        <?php endif; ?>

        <form action="php/auth.php?action=login" method="POST">
            <div class="form-group">
                <label>Tên đăng nhập</label>
                <input type="text" name="username" placeholder="Nhập tên đăng nhập" required autofocus>
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password" name="password" placeholder="Nhập mật khẩu" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
        </form>

        <div class="demo-info">
            <b>Tài khoản demo:</b><br>
            Username: <b>admin</b> &nbsp; Password: <b>password</b>
        </div>
    </div>
</body>
</html>
