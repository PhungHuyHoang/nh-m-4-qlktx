<?php
require_once 'php/config.php';
requireLogin();
$page_title = 'Tổng quan hệ thống';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?> - <?= APP_NAME ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'php/sidebar.php'; ?>

<div class="stats-grid" id="statsGrid">
    <!-- Loaded via JS -->
</div>

<div class="card">
    <div class="card-header"><h3>📋 Tình trạng các tòa nhà</h3></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Tòa nhà</th><th>Tổng số phòng</th><th>Phòng trống</th><th>Đang sử dụng</th><th>Tỷ lệ lấp đầy</th></tr>
            </thead>
            <tbody id="toaNhaTable"></tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>ℹ️ Thông tin chung</h3></div>
    <p style="line-height:1.8; color:#555; font-size:14px;">
        Hệ thống quản lý ký túc xá sinh viên hỗ trợ quản lý
    </p>
</div>

<?php include 'php/footer.php'; ?>

<script>
async function loadDashboard() {
    const res = await fetch('php/api.php?module=dashboard');
    const json = await res.json();
    if (!json.success) return;
    const d = json.data;

    document.getElementById('statsGrid').innerHTML = `
        <div class="stat-card">
            <div class="label">Tổng số phòng</div>
            <div class="value">${d.tong_phong}</div>
        </div>
        <div class="stat-card green">
            <div class="label">Phòng trống</div>
            <div class="value">${d.phong_trong}</div>
        </div>
        <div class="stat-card orange">
            <div class="label">Phòng đang sử dụng</div>
            <div class="value">${d.phong_dang_o}</div>
        </div>
        <div class="stat-card purple">
            <div class="label">Sinh viên đang ở</div>
            <div class="value">${d.tong_sv}</div>
        </div>
        <div class="stat-card">
            <div class="label">Hợp đồng hiệu lực</div>
            <div class="value">${d.hop_dong_hl}</div>
        </div>
        <div class="stat-card orange">
            <div class="label">Hóa đơn chưa thanh toán</div>
            <div class="value">${d.hoa_don_chua_tt}</div>
        </div>
        <div class="stat-card green">
            <div class="label">Doanh thu tháng này</div>
            <div class="value">${formatMoneyJS(d.doanh_thu_thang)}</div>
        </div>
        <div class="stat-card red">
            <div class="label">Nợ quá hạn</div>
            <div class="value">${formatMoneyJS(d.no_qua_han)}</div>
        </div>
    `;

    document.getElementById('toaNhaTable').innerHTML = d.toa_nha.map(t => {
        const tile = t.tong > 0 ? Math.round((t.dang_o / t.tong) * 100) : 0;
        return `<tr>
            <td><b>${t.ten_toa}</b></td>
            <td>${t.tong}</td>
            <td><span class="badge badge-green">${t.trong || 0}</span></td>
            <td><span class="badge badge-orange">${t.dang_o || 0}</span></td>
            <td>${tile}%</td>
        </tr>`;
    }).join('');
}
loadDashboard();
</script>
