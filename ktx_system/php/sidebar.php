<?php
// File: php/sidebar.php - included by all pages after login
$current = basename($_SERVER['PHP_SELF']);
?>
<div class="wrapper">
    <aside class="sidebar">
        <div class="logo">🏠 KTX MANAGER<span>Quản lý ký túc xá</span></div>
        <nav>
            <a href="dashboard.php" class="<?= $current=='dashboard.php'?'active':'' ?>"><span class="icon">📊</span><span class="label">Tổng quan</span></a>
            <a href="phong.php" class="<?= $current=='phong.php'?'active':'' ?>"><span class="icon">🏢</span><span class="label">Phòng & Tòa nhà</span></a>
            <a href="sinhvien.php" class="<?= $current=='sinhvien.php'?'active':'' ?>"><span class="icon">🎓</span><span class="label">Sinh viên</span></a>
            <a href="hopdong.php" class="<?= $current=='hopdong.php'?'active':'' ?>"><span class="icon">📄</span><span class="label">Hợp đồng</span></a>
            <a href="hoadon.php" class="<?= $current=='hoadon.php'?'active':'' ?>"><span class="icon">💰</span><span class="label">Hóa đơn</span></a>
            <a href="php/auth.php?action=logout"><span class="icon">🚪</span><span class="label">Đăng xuất</span></a>
        </nav>
    </aside>
    <div class="main-content">
        <div class="topbar">
            <h2><?= $page_title ?? '' ?></h2>
            <div class="user-info">
                <div class="avatar"><?= mb_substr($_SESSION['ho_ten'] ?? 'U', 0, 1) ?></div>
                <div>
                    <b><?= htmlspecialchars($_SESSION['ho_ten'] ?? '') ?></b><br>
                    <small style="color:#888"><?= $_SESSION['vai_tro'] === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></small>
                </div>
            </div>
        </div>
        <div class="content">
