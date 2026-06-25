<?php
require_once 'php/config.php';
requireLogin();
$page_title = 'Quản lý Hợp đồng';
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
        <h3>📄 Danh sách hợp đồng</h3>
        <button class="btn btn-primary" onclick="openAddModal()">+ Tạo hợp đồng</button>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã HĐ</th><th>Sinh viên</th><th>Phòng</th><th>Ngày bắt đầu</th>
                    <th>Ngày kết thúc</th><th>Giá thuê</th><th>Tiền cọc</th><th>Trạng thái</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="hdTable"></tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM/SỬA -->
<div class="modal-overlay" id="hdModal">
    <div class="modal-box">
        <h3 id="modalTitle">Tạo hợp đồng mới</h3>
        <form id="hdForm">
            <input type="hidden" name="id" id="f_id">
            <div class="form-group">
                <label>Mã hợp đồng *</label>
                <input type="text" name="ma_hop_dong" id="f_ma" required placeholder="VD: HD2024005">
            </div>
            <div class="form-group">
                <label>Sinh viên *</label>
                <select name="sinh_vien_id" id="f_sv" required></select>
            </div>
            <div class="form-group" id="phongWrap">
                <label>Phòng (chỉ hiện phòng còn trống khi tạo mới) *</label>
                <select name="phong_id" id="f_phong" required onchange="autoFillGia()"></select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Ngày bắt đầu *</label>
                    <input type="date" name="ngay_bat_dau" id="f_bd" required>
                </div>
                <div class="form-group">
                    <label>Ngày kết thúc *</label>
                    <input type="date" name="ngay_ket_thuc" id="f_kt" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Giá thuê thỏa thuận (VNĐ) *</label>
                    <input type="number" name="gia_thue_thoa_thuan" id="f_gia" required min="0">
                </div>
                <div class="form-group">
                    <label>Tiền đặt cọc (VNĐ)</label>
                    <input type="number" name="tien_dat_coc" id="f_coc" min="0" value="0">
                </div>
            </div>
            <div class="form-group">
                <label>Trạng thái *</label>
                <select name="trang_thai" id="f_trangthai" required>
                    <option value="hieu_luc">Hiệu lực</option>
                    <option value="het_han">Hết hạn</option>
                    <option value="da_huy">Đã hủy</option>
                </select>
            </div>
            <div class="form-group">
                <label>Ghi chú</label>
                <textarea name="ghi_chu" id="f_ghichu" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('hdModal')">Đóng</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<?php include 'php/footer.php'; ?>

<script>
let allData = [];
let svList = [];
let phongTrongList = [];

const trangThaiMap = {
    'hieu_luc': '<span class="badge badge-green">Hiệu lực</span>',
    'het_han': '<span class="badge badge-gray">Hết hạn</span>',
    'da_huy': '<span class="badge badge-red">Đã hủy</span>'
};

async function loadDropdowns() {
    const [svRes, phongRes] = await Promise.all([
        fetch('php/api.php?module=dropdown&action=sinh_vien'),
        fetch('php/api.php?module=dropdown&action=phong_trong')
    ]);
    svList = (await svRes.json()).data;
    phongTrongList = (await phongRes.json()).data;

    document.getElementById('f_sv').innerHTML = svList.map(s => `<option value="${s.id}">${s.ma_sv} - ${s.ho_ten}</option>`).join('');
    document.getElementById('f_phong').innerHTML = phongTrongList.map(p => `<option value="${p.id}" data-gia="${p.gia_thue}">${p.ten_toa} - ${p.so_phong} (${formatMoneyJS(p.gia_thue)})</option>`).join('');
}

function autoFillGia() {
    const sel = document.getElementById('f_phong');
    const opt = sel.options[sel.selectedIndex];
    if (opt) document.getElementById('f_gia').value = opt.dataset.gia || 0;
}

async function loadData() {
    const res = await fetch('php/api.php?module=hopdong');
    const json = await res.json();
    allData = json.data;
    renderTable();
}

function renderTable() {
    document.getElementById('hdTable').innerHTML = allData.map(hd => `
        <tr>
            <td><b>${hd.ma_hop_dong}</b></td>
            <td>${hd.ma_sv} - ${hd.ho_ten}</td>
            <td>${hd.ten_toa} - ${hd.so_phong}</td>
            <td>${formatDate(hd.ngay_bat_dau)}</td>
            <td>${formatDate(hd.ngay_ket_thuc)}</td>
            <td>${formatMoneyJS(hd.gia_thue_thoa_thuan)}</td>
            <td>${formatMoneyJS(hd.tien_dat_coc)}</td>
            <td>${trangThaiMap[hd.trang_thai]}</td>
            <td class="actions">
                <button class="btn btn-sm btn-warning" onclick="editRow(${hd.id})">Sửa</button>
            </td>
        </tr>
    `).join('') || '<tr><td colspan="9" style="text-align:center; color:#999;">Không có dữ liệu</td></tr>';
}

function formatDate(d) {
    const date = new Date(d);
    return date.toLocaleDateString('vi-VN');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Tạo hợp đồng mới';
    document.getElementById('hdForm').reset();
    document.getElementById('f_id').value = '';
    document.getElementById('phongWrap').style.display = 'block';
    document.getElementById('f_phong').required = true;
    document.getElementById('f_coc').value = 0;
    openModal('hdModal');
}

function editRow(id) {

    const hd = allData.find(
        x => Number(x.id) === Number(id)
    );

    if (!hd) {
        showToast('danger', 'Không tìm thấy hợp đồng!');
        return;
    }

    document.getElementById('modalTitle').textContent =
        'Sửa hợp đồng (giữ nguyên phòng hiện tại)';

    document.getElementById('f_id').value =
        hd.id || '';

    document.getElementById('f_ma').value =
        hd.ma_hop_dong || '';

    document.getElementById('f_sv').value =
        hd.sinh_vien_id || '';

    document.getElementById('f_phong').innerHTML =
        `<option value="${hd.phong_id}">
            ${hd.ten_toa} - ${hd.so_phong} (Hiện tại)
        </option>` +
        phongTrongList.map(p => `
            <option value="${p.id}">
                ${p.ten_toa} - ${p.so_phong}
            </option>
        `).join('');

    document.getElementById('f_phong').value =
        hd.phong_id;

    document.getElementById('f_bd').value =
        hd.ngay_bat_dau || '';

    document.getElementById('f_kt').value =
        hd.ngay_ket_thuc || '';

    document.getElementById('f_gia').value =
        hd.gia_thue_thoa_thuan || 0;

    document.getElementById('f_coc').value =
        hd.tien_dat_coc || 0;

    document.getElementById('f_trangthai').value =
        hd.trang_thai || 'hieu_luc';

    document.getElementById('f_ghichu').value =
        hd.ghi_chu || '';

    openModal('hdModal');
}

document.getElementById('hdForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch('php/api.php?module=hopdong&action=save', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) {
        closeModal('hdModal');
        loadDropdowns();
        loadData();
    }
});

loadDropdowns();
loadData();
</script>
