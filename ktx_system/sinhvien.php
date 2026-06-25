<?php
require_once 'php/config.php';
requireLogin();
$page_title = 'Quản lý Sinh viên';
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

<div class="card">
    <div class="card-header">
        <h3>🎓 Danh sách sinh viên</h3>
        <div style="display:flex; gap:10px;">
            <div class="search-box"><input type="text" id="searchBox" placeholder="Tìm theo tên, mã SV, SĐT..." onkeyup="debounceSearch()"></div>
            <button class="btn btn-primary" onclick="openAddModal()">+ Thêm sinh viên</button>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã SV</th><th>Họ tên</th><th>Ngày sinh</th><th>Giới tính</th>
                    <th>SĐT</th><th>Lớp</th><th>Phòng ở</th><th>Trạng thái</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="svTable"></tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM/SỬA -->
<div class="modal-overlay" id="svModal">
    <div class="modal-box">
        <h3 id="modalTitle">Thêm sinh viên mới</h3>
        <form id="svForm">
            <input type="hidden" name="id" id="f_id">
            <div class="form-row">
                <div class="form-group">
                    <label>Mã sinh viên *</label>
                    <input type="text" name="ma_sv" id="f_ma_sv" required placeholder="VD: SV2024001">
                </div>
                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="ho_ten" id="f_ho_ten" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Ngày sinh</label>
                    <input type="date" name="ngay_sinh" id="f_ngay_sinh">
                </div>
                <div class="form-group">
                    <label>Giới tính *</label>
                    <select name="gioi_tinh" id="f_gioi_tinh" required>
                        <option value="Nam">Nam</option>
                        <option value="Nu">Nữ</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>CCCD</label>
                    <input type="text" name="cccd" id="f_cccd">
                </div>
                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="text" name="so_dien_thoai" id="f_sdt">
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="f_email">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Trường</label>
                    <input type="text" name="truong" id="f_truong">
                </div>
                <div class="form-group">
                    <label>Khoa</label>
                    <input type="text" name="khoa" id="f_khoa">
                </div>
            </div>
            <div class="form-group">
                <label>Lớp</label>
                <input type="text" name="lop" id="f_lop">
            </div>
            <div class="form-group">
                <label>Địa chỉ thường trú</label>
                <textarea name="dia_chi_thuong_tru" id="f_diachi" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('svModal')">Đóng</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<?php include 'php/footer.php'; ?>

<script>
let allData = [];
let searchTimer = null;

const trangThaiMap = {
    'dang_o': '<span class="badge badge-green">Đang ở</span>',
    'da_roi': '<span class="badge badge-gray">Đã rời</span>',
    'tam_vang': '<span class="badge badge-orange">Tạm vắng</span>'
};

function debounceSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadData, 300);
}

async function loadData() {
    const search = document.getElementById('searchBox').value;
    const res = await fetch('php/api.php?module=sinhvien&action=list&search=' + encodeURIComponent(search));
    const json = await res.json();
    allData = json.data;
    renderTable();
}

function renderTable() {
    document.getElementById('svTable').innerHTML = allData.map(sv => `
        <tr>
            <td><b>${sv.ma_sv}</b></td>
            <td>${sv.ho_ten}</td>
            <td>${sv.ngay_sinh ? formatDate(sv.ngay_sinh) : '-'}</td>
            <td>${sv.gioi_tinh === 'Nam' ? 'Nam' : 'Nữ'}</td>
            <td>${sv.so_dien_thoai || '-'}</td>
            <td>${sv.lop || '-'}</td>
            <td>${sv.so_phong ? sv.ten_toa + ' - ' + sv.so_phong : '<span style="color:#aaa">Chưa có</span>'}</td>
            <td>${trangThaiMap[sv.trang_thai]}</td>
            <td class="actions">
                <button class="btn btn-sm btn-warning" onclick="editRow(${sv.id})">Sửa</button>
                <button class="btn btn-sm btn-danger" onclick="deleteRow(${sv.id})">Xóa</button>
            </td>
        </tr>
    `).join('') || '<tr><td colspan="9" style="text-align:center; color:#999;">Không có dữ liệu</td></tr>';
}

function formatDate(d) {
    const date = new Date(d);
    return date.toLocaleDateString('vi-VN');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Thêm sinh viên mới';
    document.getElementById('svForm').reset();
    document.getElementById('f_id').value = '';
    openModal('svModal');
}

function editRow(id) {
    const sv = allData.find(
    x => Number(x.id) === Number(id)
);
    document.getElementById('modalTitle').textContent = 'Sửa thông tin sinh viên';
    document.getElementById('f_id').value = sv.id;
    document.getElementById('f_ma_sv').value = sv.ma_sv;
    document.getElementById('f_ho_ten').value = sv.ho_ten;
    document.getElementById('f_ngay_sinh').value = sv.ngay_sinh || '';
    document.getElementById('f_gioi_tinh').value = sv.gioi_tinh;
    document.getElementById('f_cccd').value = sv.cccd || '';
    document.getElementById('f_sdt').value = sv.so_dien_thoai || '';
    document.getElementById('f_email').value = sv.email || '';
    document.getElementById('f_truong').value = sv.truong || '';
    document.getElementById('f_khoa').value = sv.khoa || '';
    document.getElementById('f_lop').value = sv.lop || '';
    document.getElementById('f_diachi').value = sv.dia_chi_thuong_tru || '';
    openModal('svModal');
}

async function deleteRow(id) {
    if (!confirm('Bạn có chắc muốn xóa sinh viên này? Hành động này sẽ xóa luôn các hợp đồng liên quan.')) return;
    const fd = new FormData();
    fd.append('id', id);
    const res = await fetch('php/api.php?module=sinhvien&action=delete', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) loadData();
}

document.getElementById('svForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch('php/api.php?module=sinhvien&action=save', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) {
        closeModal('svModal');
        loadData();
    }
});

loadData();
</script>
