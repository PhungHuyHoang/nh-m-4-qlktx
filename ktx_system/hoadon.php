<?php
require_once 'php/config.php';
requireLogin();
$page_title = 'Quản lý Hóa đơn';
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
        <h3>💰 Danh sách hóa đơn</h3>
        <button class="btn btn-primary" onclick="openAddModal()">+ Lập hóa đơn</button>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã HĐ</th><th>Sinh viên</th><th>Phòng</th><th>Tháng/Năm</th>
                    <th>Tiền phòng</th><th>Điện</th><th>Nước</th><th>Dịch vụ</th>
                    <th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="hdTable"></tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM/SỬA -->
<div class="modal-overlay" id="hdModal">
    <div class="modal-box">
        <h3 id="modalTitle">Lập hóa đơn mới</h3>
        <form id="hdForm">
            <input type="hidden" name="id" id="f_id">
            <div class="form-row">
                <div class="form-group">
                    <label>Mã hóa đơn *</label>
                    <input type="text" name="ma_hoa_don" id="f_ma" required placeholder="VD: HD2024005-T7">
                </div>
                <div class="form-group">
                    <label>Hợp đồng *</label>
                    <select name="hop_dong_id" id="f_hd" required></select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tháng *</label>
                    <input type="number" name="thang" id="f_thang" required min="1" max="12">
                </div>
                <div class="form-group">
                    <label>Năm *</label>
                    <input type="number" name="nam" id="f_nam" required min="2020">
                </div>
            </div>
            <div class="form-group">
                <label>Tiền phòng (VNĐ) *</label>
                <input type="number" name="tien_phong" id="f_tienphong" required min="0">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Chỉ số điện cũ (kWh)</label>
                    <input type="number" name="chi_so_dien_cu" id="f_dien_cu" min="0" step="0.1" value="0" oninput="tinhTong()">
                </div>
                <div class="form-group">
                    <label>Chỉ số điện mới (kWh)</label>
                    <input type="number" name="chi_so_dien_moi" id="f_dien_moi" min="0" step="0.1" value="0" oninput="tinhTong()">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Chỉ số nước cũ (m³)</label>
                    <input type="number" name="chi_so_nuoc_cu" id="f_nuoc_cu" min="0" step="0.1" value="0" oninput="tinhTong()">
                </div>
                <div class="form-group">
                    <label>Chỉ số nước mới (m³)</label>
                    <input type="number" name="chi_so_nuoc_moi" id="f_nuoc_moi" min="0" step="0.1" value="0" oninput="tinhTong()">
                </div>
            </div>
            <div class="form-group">
                <label>Tiền dịch vụ khác (VNĐ)</label>
                <input type="number" name="tien_dich_vu" id="f_dichvu" min="0" value="50000" oninput="tinhTong()">
            </div>

            <div class="alert alert-info" id="tongTienBox" style="font-size:14px; font-weight:600;">
                Đơn giá: Điện 3.500đ/kWh, Nước 10.000đ/m³ <br>
                Tổng tiền dự kiến: <span id="tongTienText">0 đ</span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Ngày lập *</label>
                    <input type="date" name="ngay_lap" id="f_ngaylap" required>
                </div>
                <div class="form-group">
                    <label>Trạng thái *</label>
                    <select name="trang_thai" id="f_trangthai" required>
                        <option value="chua_thanh_toan">Chưa thanh toán</option>
                        <option value="da_thanh_toan">Đã thanh toán</option>
                        <option value="qua_han">Quá hạn</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Ngày thanh toán</label>
                <input type="date" name="ngay_thanh_toan" id="f_ngaytt">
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
let hopDongList = [];
const GIA_DIEN = 3500, GIA_NUOC = 10000;

const trangThaiMap = {
    'chua_thanh_toan': '<span class="badge badge-orange">Chưa thanh toán</span>',
    'da_thanh_toan': '<span class="badge badge-green">Đã thanh toán</span>',
    'qua_han': '<span class="badge badge-red">Quá hạn</span>'
};

async function loadDropdowns() {
    const res = await fetch('php/api.php?module=dropdown&action=hop_dong');
    hopDongList = (await res.json()).data;
    document.getElementById('f_hd').innerHTML = hopDongList.map(h => `<option value="${h.id}">${h.ma_hop_dong} - ${h.ho_ten} (${h.so_phong})</option>`).join('');
}

async function loadData() {
    const res = await fetch('php/api.php?module=hoadon');
    const json = await res.json();
    allData = json.data;
    renderTable();
}

function renderTable() {
    document.getElementById('hdTable').innerHTML = allData.map(h => `
        <tr>
            <td><b>${h.ma_hoa_don}</b></td>
            <td>${h.ma_sv} - ${h.ho_ten}</td>
            <td>${h.ten_toa} - ${h.so_phong}</td>
            <td>${h.thang}/${h.nam}</td>
            <td>${formatMoneyJS(h.tien_phong)}</td>
            <td>${formatMoneyJS(h.tien_dien)}</td>
            <td>${formatMoneyJS(h.tien_nuoc)}</td>
            <td>${formatMoneyJS(h.tien_dich_vu)}</td>
            <td><b>${formatMoneyJS(h.tong_tien)}</b></td>
            <td>${trangThaiMap[h.trang_thai]}</td>
            <td class="actions">
                <button class="btn btn-sm btn-warning" onclick="editRow(${h.id})">Sửa</button>
                ${h.trang_thai !== 'da_thanh_toan' ? `<button class="btn btn-sm btn-success" onclick="payInvoice(${h.id})">Thu tiền</button>` : ''}
            </td>
        </tr>
    `).join('') || '<tr><td colspan="11" style="text-align:center; color:#999;">Không có dữ liệu</td></tr>';
}

function tinhTong() {
    const tienPhong = parseFloat(document.getElementById('f_tienphong').value) || 0;
    const dienCu = parseFloat(document.getElementById('f_dien_cu').value) || 0;
    const dienMoi = parseFloat(document.getElementById('f_dien_moi').value) || 0;
    const nuocCu = parseFloat(document.getElementById('f_nuoc_cu').value) || 0;
    const nuocMoi = parseFloat(document.getElementById('f_nuoc_moi').value) || 0;
    const dichVu = parseFloat(document.getElementById('f_dichvu').value) || 0;

    const tienDien = Math.max(0, dienMoi - dienCu) * GIA_DIEN;
    const tienNuoc = Math.max(0, nuocMoi - nuocCu) * GIA_NUOC;
    const tong = tienPhong + tienDien + tienNuoc + dichVu;

    document.getElementById('tongTienText').textContent = formatMoneyJS(tong) + ` (Điện: ${formatMoneyJS(tienDien)}, Nước: ${formatMoneyJS(tienNuoc)})`;
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Lập hóa đơn mới';
    document.getElementById('hdForm').reset();
    document.getElementById('f_id').value = '';
    document.getElementById('f_dichvu').value = 50000;
    document.getElementById('f_ngaylap').value = new Date().toISOString().split('T')[0];
    const now = new Date();
    document.getElementById('f_thang').value = now.getMonth() + 1;
    document.getElementById('f_nam').value = now.getFullYear();
    tinhTong();
    openModal('hdModal');
}

function editRow(id) {

    const h = allData.find(
        x => Number(x.id) === Number(id)
    );

    if (!h) {
        showToast('danger', 'Không tìm thấy hóa đơn!');
        return;
    }

    document.getElementById('modalTitle').textContent = 'Sửa hóa đơn';

    document.getElementById('f_id').value = h.id;
    document.getElementById('f_ma').value = h.ma_hoa_don || '';
    document.getElementById('f_hd').value = h.hop_dong_id || '';

    document.getElementById('f_thang').value = h.thang || '';
    document.getElementById('f_nam').value = h.nam || '';

    document.getElementById('f_tienphong').value = h.tien_phong || 0;

    document.getElementById('f_dien_cu').value =
        h.chi_so_dien_cu || 0;

    document.getElementById('f_dien_moi').value =
        h.chi_so_dien_moi || 0;

    document.getElementById('f_nuoc_cu').value =
        h.chi_so_nuoc_cu || 0;

    document.getElementById('f_nuoc_moi').value =
        h.chi_so_nuoc_moi || 0;

    document.getElementById('f_dichvu').value =
        h.tien_dich_vu || 0;

    document.getElementById('f_ngaylap').value =
        h.ngay_lap || '';

    document.getElementById('f_ngaytt').value =
        h.ngay_thanh_toan || '';

    document.getElementById('f_trangthai').value =
        h.trang_thai || 'chua_thanh_toan';

    document.getElementById('f_ghichu').value =
        h.ghi_chu || '';

    tinhTong();

    openModal('hdModal');
}

async function payInvoice(id) {
    if (!confirm('Xác nhận đã thu tiền hóa đơn này?')) return;
    const fd = new FormData();
    fd.append('id', id);
    const res = await fetch('php/api.php?module=hoadon&action=pay', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) loadData();
}

document.getElementById('hdForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch('php/api.php?module=hoadon&action=save', { method: 'POST', body: fd });
    const json = await res.json();
    showToast(json.success ? 'success' : 'danger', json.message);
    if (json.success) {
        closeModal('hdModal');
        loadData();
    }
});

loadDropdowns();
loadData();
</script>
