<?php
require_once 'php/config.php';
requireLogin();
$page_title = 'Quản lý Phòng & Tòa nhà';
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
        <h3>🏢 Danh sách phòng</h3>
        <div style="display:flex; gap:10px;">
            <div class="search-box"><input type="text" id="searchBox" placeholder="Tìm theo số phòng..." onkeyup="renderTable()"></div>
            <button class="btn btn-primary" onclick="openAddModal()">+ Thêm phòng</button>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tòa nhà</th><th>Số phòng</th><th>Tầng</th><th>Loại phòng</th>
                    <th>Sức chứa</th><th>SV hiện tại</th><th>Giá thuê/tháng</th><th>Trạng thái</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="phongTable"></tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM/SỬA -->
<div class="modal-overlay" id="phongModal">
    <div class="modal-box">
        <h3 id="modalTitle">Thêm phòng mới</h3>
        <form id="phongForm">
            <input type="hidden" name="id" id="f_id">
            <div class="form-row">
                <div class="form-group">
                    <label>Tòa nhà *</label>
                    <select name="toa_nha_id" id="f_toa" required></select>
                </div>
                <div class="form-group">
                    <label>Số phòng *</label>
                    <input type="text" name="so_phong" id="f_so_phong" required placeholder="VD: A101">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tầng *</label>
                    <input type="number" name="tang" id="f_tang" required min="1">
                </div>
                <div class="form-group">
                    <label>Loại phòng *</label>
                    <select name="loai_phong" id="f_loai" required onchange="autoFillCapacity()">
                        <option value="2_nguoi">2 người</option>
                        <option value="4_nguoi">4 người</option>
                        <option value="6_nguoi">6 người</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Sức chứa tối đa *</label>
                    <input type="number" name="so_cho_toi_da" id="f_socho" required min="1">
                </div>
                <div class="form-group">
                    <label>Giá thuê (VNĐ/tháng) *</label>
                    <input type="number" name="gia_thue" id="f_gia" required min="0" step="1000">
                </div>
            </div>
            <div class="form-group">
                <label>Trạng thái *</label>
                <select name="trang_thai" id="f_trangthai" required>
                    <option value="trong">Trống</option>
                    <option value="dang_o">Đang sử dụng</option>
                    <option value="bao_tri">Bảo trì</option>
                </select>
            </div>
            <div class="form-group">
                <label>Mô tả</label>
                <textarea name="mo_ta" id="f_mota" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('phongModal')">Đóng</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<?php include 'php/footer.php'; ?>

<script>
let allData = [];
let toaNhaList = [];

const trangThaiMap = {
    'trong': '<span class="badge badge-green">Trống</span>',
    'dang_o': '<span class="badge badge-orange">Đang sử dụng</span>',
    'bao_tri': '<span class="badge badge-gray">Bảo trì</span>'
};
const loaiPhongMap = { '2_nguoi':'2 người', '4_nguoi':'4 người', '6_nguoi':'6 người' };

async function loadToaNha() {
    const res = await fetch('php/api.php?module=dropdown&action=toa_nha');
    const json = await res.json();
    toaNhaList = json.data;
    document.getElementById('f_toa').innerHTML = toaNhaList.map(t => `<option value="${t.id}">${t.ten_toa}</option>`).join('');
}

async function loadData() {
    const res = await fetch('php/api.php?module=phong');
    const json = await res.json();
    allData = json.data;
    renderTable();
}

function renderTable() {
    const search = document.getElementById('searchBox').value.toLowerCase();
    const filtered = allData.filter(p => p.so_phong.toLowerCase().includes(search) || p.ten_toa.toLowerCase().includes(search));

    document.getElementById('phongTable').innerHTML = filtered.map(p => `
        <tr>
            <td>${p.ten_toa}</td>
            <td><b>${p.so_phong}</b></td>
            <td>${p.tang}</td>
            <td>${loaiPhongMap[p.loai_phong]}</td>
            <td>${p.so_sv}/${p.so_cho_toi_da}</td>
            <td>${formatMoneyJS(p.gia_thue)}</td>
            <td>${trangThaiMap[p.trang_thai]}</td>
            <td class="actions">
                <button class="btn btn-sm btn-warning" onclick="editRow(${p.id})">Sửa</button>
                <button class="btn btn-sm btn-danger" onclick="deleteRow(${p.id})">Xóa</button>
            </td>
        </tr>
    `).join('') || '<tr><td colspan="8" style="text-align:center; color:#999;">Không có dữ liệu</td></tr>';
}

function autoFillCapacity() {
    const map = { '2_nguoi':2, '4_nguoi':4, '6_nguoi':6 };
    document.getElementById('f_socho').value = map[document.getElementById('f_loai').value];
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Thêm phòng mới';
    document.getElementById('phongForm').reset();
    document.getElementById('f_id').value = '';
    openModal('phongModal');
}

function editRow(id) {

    const p = allData.find(
        x => Number(x.id) === Number(id)
    );

    if (!p) {
        showToast('danger', 'Không tìm thấy dữ liệu phòng!');
        return;
    }

    document.getElementById('modalTitle').textContent = 'Sửa thông tin phòng';

    document.getElementById('f_id').value = p.id;
    document.getElementById('f_toa').value = p.toa_nha_id;
    document.getElementById('f_so_phong').value = p.so_phong;
    document.getElementById('f_tang').value = p.tang;
    document.getElementById('f_loai').value = p.loai_phong;
    document.getElementById('f_socho').value = p.so_cho_toi_da;
    document.getElementById('f_gia').value = p.gia_thue;
    document.getElementById('f_trangthai').value = p.trang_thai;
    document.getElementById('f_mota').value = p.mo_ta || '';

    openModal('phongModal');
}

async function deleteRow(id) {
    if (!confirm('Bạn có chắc muốn xóa phòng này?')) return;
    const fd = new FormData();
    fd.append('id', id);
    const res = await fetch('php/api.php?module=phong&action=delete', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) loadData();
}

document.getElementById('phongForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch('php/api.php?module=phong&action=save', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) {
        closeModal('phongModal');
        loadData();
    }
});

loadToaNha();
loadData();
</script>
