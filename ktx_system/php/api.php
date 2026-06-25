<?php
require_once 'config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$db = getDB();

$module = $_GET['module'] ?? '';
$action = $_GET['action'] ?? 'list';

// ==================== PHÒNG ====================
if ($module === 'phong') {

    if ($action === 'list') {
        $sql = "SELECT p.*, t.ten_toa,
                (SELECT COUNT(*) FROM hop_dong h WHERE h.phong_id = p.id AND h.trang_thai='hieu_luc') as so_sv
                FROM phong p JOIN toa_nha t ON p.toa_nha_id = t.id ORDER BY t.ten_toa, p.so_phong";
        $result = $db->query($sql);
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }

    elseif ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id          = intval($_POST['id'] ?? 0);
        $toa_nha_id  = intval($_POST['toa_nha_id']);
        $so_phong    = sanitize($_POST['so_phong']);
        $loai_phong  = sanitize($_POST['loai_phong']);
        $so_cho      = intval($_POST['so_cho_toi_da']);
        $gia_thue    = floatval($_POST['gia_thue']);
        $tang        = intval($_POST['tang']);
        $trang_thai  = sanitize($_POST['trang_thai']);
        $mo_ta       = sanitize($_POST['mo_ta'] ?? '');

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE phong SET toa_nha_id=?,so_phong=?,loai_phong=?,so_cho_toi_da=?,gia_thue=?,tang=?,trang_thai=?,mo_ta=? WHERE id=?");
            $stmt->bind_param("issidissi", $toa_nha_id,$so_phong,$loai_phong,$so_cho,$gia_thue,$tang,$trang_thai,$mo_ta,$id);
        } else {
            $stmt = $db->prepare("INSERT INTO phong (toa_nha_id,so_phong,loai_phong,so_cho_toi_da,gia_thue,tang,trang_thai,mo_ta) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("issidiss", $toa_nha_id,$so_phong,$loai_phong,$so_cho,$gia_thue,$tang,$trang_thai,$mo_ta);
        }
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => $id > 0 ? 'Cập nhật phòng thành công!' : 'Thêm phòng thành công!']);
    }

    elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = intval($_POST['id']);
        // Kiểm tra có hợp đồng đang hiệu lực không
        $check = $db->query("SELECT COUNT(*) as cnt FROM hop_dong WHERE phong_id=$id AND trang_thai='hieu_luc'");
        $cnt = $check->fetch_assoc()['cnt'];
        if ($cnt > 0) {
            echo json_encode(['success' => false, 'message' => 'Không thể xóa phòng đang có sinh viên!']);
        } else {
            $db->query("DELETE FROM phong WHERE id=$id");
            echo json_encode(['success' => true, 'message' => 'Xóa phòng thành công!']);
        }
    }
}

// ==================== SINH VIÊN ====================
elseif ($module === 'sinhvien') {

    // ================= DANH SÁCH =================
    if ($action === 'list') {

        $search = sanitize($_GET['search'] ?? '');

        $sql = "SELECT sv.*, p.so_phong, t.ten_toa
                FROM sinh_vien sv
                LEFT JOIN hop_dong hd
                    ON hd.sinh_vien_id = sv.id
                    AND hd.trang_thai='hieu_luc'
                LEFT JOIN phong p
                    ON p.id = hd.phong_id
                LEFT JOIN toa_nha t
                    ON t.id = p.toa_nha_id";

        if (!empty($search)) {

            $s = $db->real_escape_string($search);

            $sql .= " WHERE
                        sv.ma_sv LIKE '%$s%'
                        OR sv.ho_ten LIKE '%$s%'
                        OR sv.so_dien_thoai LIKE '%$s%'";
        }

        $sql .= " ORDER BY sv.id DESC";

        $result = $db->query($sql);

        $rows = [];

        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        echo json_encode([
            'success' => true,
            'data' => $rows
        ]);
    }

    // ================= THÊM / SỬA =================
    elseif ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {

        $id = intval($_POST['id'] ?? 0);

        $ma_sv = sanitize($_POST['ma_sv']);
        $ho_ten = sanitize($_POST['ho_ten']);
        $ngay_sinh = sanitize($_POST['ngay_sinh']);
        $gioi_tinh = sanitize($_POST['gioi_tinh']);

        $cccd = sanitize($_POST['cccd'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $sdt = sanitize($_POST['so_dien_thoai'] ?? '');

        $truong = sanitize($_POST['truong'] ?? '');
        $khoa = sanitize($_POST['khoa'] ?? '');
        $lop = sanitize($_POST['lop'] ?? '');

        $dia_chi = sanitize($_POST['dia_chi_thuong_tru'] ?? '');

        // kiểm tra mã SV trùng
        $check = $db->prepare(
            "SELECT id FROM sinh_vien
             WHERE ma_sv=?
             AND id<>?"
        );

        $check->bind_param(
            "si",
            $ma_sv,
            $id
        );

        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            echo json_encode([
                'success' => false,
                'message' => 'Mã sinh viên đã tồn tại!'
            ]);

            exit;
        }

        // UPDATE
        if ($id > 0) {

            $stmt = $db->prepare(
                "UPDATE sinh_vien SET

                ma_sv=?,
                ho_ten=?,
                ngay_sinh=?,
                gioi_tinh=?,
                cccd=?,
                email=?,
                so_dien_thoai=?,
                truong=?,
                khoa=?,
                lop=?,
                dia_chi_thuong_tru=?

                WHERE id=?"
            );

            $stmt->bind_param(
                "sssssssssssi",
                $ma_sv,
                $ho_ten,
                $ngay_sinh,
                $gioi_tinh,
                $cccd,
                $email,
                $sdt,
                $truong,
                $khoa,
                $lop,
                $dia_chi,
                $id
            );

        } else {

            // INSERT

            $stmt = $db->prepare(
                "INSERT INTO sinh_vien
                (
                    ma_sv,
                    ho_ten,
                    ngay_sinh,
                    gioi_tinh,
                    cccd,
                    email,
                    so_dien_thoai,
                    truong,
                    khoa,
                    lop,
                    dia_chi_thuong_tru
                )
                VALUES
                (
                    ?,?,?,?,?,?,?,?,?,?,?
                )"
            );

            $stmt->bind_param(
                "sssssssssss",
                $ma_sv,
                $ho_ten,
                $ngay_sinh,
                $gioi_tinh,
                $cccd,
                $email,
                $sdt,
                $truong,
                $khoa,
                $lop,
                $dia_chi
            );
        }

        if ($stmt->execute()) {

            echo json_encode([
                'success' => true,
                'message' => $id > 0
                    ? 'Cập nhật sinh viên thành công!'
                    : 'Thêm sinh viên thành công!'
            ]);

        } else {

            echo json_encode([
                'success' => false,
                'message' => $stmt->error
            ]);
        }
    }

    // ================= XÓA =================
    elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {

        $id = intval($_POST['id']);

        $check = $db->query(
            "SELECT COUNT(*) AS total
             FROM hop_dong
             WHERE sinh_vien_id = $id"
        );

        $row = $check->fetch_assoc();

        if ($row['total'] > 0) {

            echo json_encode([
                'success' => false,
                'message' => 'Sinh viên đã có hợp đồng, không thể xóa!'
            ]);

            exit;
        }

        if ($db->query(
            "DELETE FROM sinh_vien WHERE id = $id"
        )) {

            echo json_encode([
                'success' => true,
                'message' => 'Xóa sinh viên thành công!'
            ]);

        } else {

            echo json_encode([
                'success' => false,
                'message' => $db->error
            ]);
        }
    }
}
// ==================== HỢP ĐỒNG ====================
elseif ($module === 'hopdong') {

    if ($action === 'list') {
        $sql = "SELECT hd.*, sv.ho_ten, sv.ma_sv, p.so_phong, t.ten_toa
                FROM hop_dong hd
                JOIN sinh_vien sv ON sv.id = hd.sinh_vien_id
                JOIN phong p ON p.id = hd.phong_id
                JOIN toa_nha t ON t.id = p.toa_nha_id
                ORDER BY hd.created_at DESC";
        $result = $db->query($sql);
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }

    elseif ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id         = intval($_POST['id'] ?? 0);
        $ma_hd      = sanitize($_POST['ma_hop_dong']);
        $sv_id      = intval($_POST['sinh_vien_id']);
        $phong_id   = intval($_POST['phong_id']);
        $ngay_bd    = sanitize($_POST['ngay_bat_dau']);
        $ngay_kt    = sanitize($_POST['ngay_ket_thuc']);
        $gia_thue   = floatval($_POST['gia_thue_thoa_thuan']);
        $dat_coc    = floatval($_POST['tien_dat_coc'] ?? 0);
        $trang_thai = sanitize($_POST['trang_thai']);
        $ghi_chu    = sanitize($_POST['ghi_chu'] ?? '');

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE hop_dong SET ma_hop_dong=?,sinh_vien_id=?,phong_id=?,ngay_bat_dau=?,ngay_ket_thuc=?,gia_thue_thoa_thuan=?,tien_dat_coc=?,trang_thai=?,ghi_chu=? WHERE id=?");
            $stmt->bind_param("siissddssi", $ma_hd,$sv_id,$phong_id,$ngay_bd,$ngay_kt,$gia_thue,$dat_coc,$trang_thai,$ghi_chu,$id);
        } else {
            $stmt = $db->prepare("INSERT INTO hop_dong (ma_hop_dong,sinh_vien_id,phong_id,ngay_bat_dau,ngay_ket_thuc,gia_thue_thoa_thuan,tien_dat_coc,trang_thai,ghi_chu) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("siissddss", $ma_hd,$sv_id,$phong_id,$ngay_bd,$ngay_kt,$gia_thue,$dat_coc,$trang_thai,$ghi_chu);
            // Cập nhật trạng thái phòng
            $db->query("UPDATE phong SET trang_thai='dang_o' WHERE id=$phong_id");
        }
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Lưu hợp đồng thành công!']);
    }
}

// ==================== HÓA ĐƠN ====================
elseif ($module === 'hoadon') {

    if ($action === 'list') {
        $sql = "SELECT hd2.*, sv.ho_ten, sv.ma_sv, p.so_phong, t.ten_toa
                FROM hoa_don hd2
                JOIN hop_dong hd ON hd.id = hd2.hop_dong_id
                JOIN sinh_vien sv ON sv.id = hd.sinh_vien_id
                JOIN phong p ON p.id = hd.phong_id
                JOIN toa_nha t ON t.id = p.toa_nha_id
                ORDER BY hd2.nam DESC, hd2.thang DESC";
        $result = $db->query($sql);
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }

    elseif ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $id         = intval($_POST['id'] ?? 0);
    $ma_hd      = sanitize($_POST['ma_hoa_don']);
    $hd_id      = intval($_POST['hop_dong_id']);

    $thang      = intval($_POST['thang']);
    $nam        = intval($_POST['nam']);

    $tien_phong = floatval($_POST['tien_phong']);

    $cs_dien_cu  = floatval($_POST['chi_so_dien_cu'] ?? 0);
    $cs_dien_moi = floatval($_POST['chi_so_dien_moi'] ?? 0);

    $cs_nuoc_cu  = floatval($_POST['chi_so_nuoc_cu'] ?? 0);
    $cs_nuoc_moi = floatval($_POST['chi_so_nuoc_moi'] ?? 0);

    $tien_dien = max(0, $cs_dien_moi - $cs_dien_cu) * 3500;
    $tien_nuoc = max(0, $cs_nuoc_moi - $cs_nuoc_cu) * 10000;

    $tien_dv   = floatval($_POST['tien_dich_vu'] ?? 50000);

    $tong_tien = $tien_phong + $tien_dien + $tien_nuoc + $tien_dv;

    $trang_thai = sanitize($_POST['trang_thai']);
    $ngay_lap   = sanitize($_POST['ngay_lap']);

    $ngay_tt = !empty($_POST['ngay_thanh_toan'])
        ? sanitize($_POST['ngay_thanh_toan'])
        : null;

    $ghi_chu = sanitize($_POST['ghi_chu'] ?? '');

    if ($id > 0) {

        $stmt = $db->prepare("
            UPDATE hoa_don SET
                ma_hoa_don=?,
                hop_dong_id=?,
                thang=?,
                nam=?,
                tien_phong=?,
                tien_dien=?,
                chi_so_dien_cu=?,
                chi_so_dien_moi=?,
                tien_nuoc=?,
                chi_so_nuoc_cu=?,
                chi_so_nuoc_moi=?,
                tien_dich_vu=?,
                tong_tien=?,
                trang_thai=?,
                ngay_lap=?,
                ngay_thanh_toan=?,
                ghi_chu=?
            WHERE id=?
        ");

        $stmt->bind_param(
            "siiidddddddddssssi",
            $ma_hd,
            $hd_id,
            $thang,
            $nam,
            $tien_phong,
            $tien_dien,
            $cs_dien_cu,
            $cs_dien_moi,
            $tien_nuoc,
            $cs_nuoc_cu,
            $cs_nuoc_moi,
            $tien_dv,
            $tong_tien,
            $trang_thai,
            $ngay_lap,
            $ngay_tt,
            $ghi_chu,
            $id
        );

    } else {

        $stmt = $db->prepare("
            INSERT INTO hoa_don (
                ma_hoa_don,
                hop_dong_id,
                thang,
                nam,
                tien_phong,
                tien_dien,
                chi_so_dien_cu,
                chi_so_dien_moi,
                tien_nuoc,
                chi_so_nuoc_cu,
                chi_so_nuoc_moi,
                tien_dich_vu,
                tong_tien,
                trang_thai,
                ngay_lap,
                ngay_thanh_toan,
                ghi_chu
            )
            VALUES (
                ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?
            )
        ");

        $stmt->bind_param(
            "siiidddddddddssss",
            $ma_hd,
            $hd_id,
            $thang,
            $nam,
            $tien_phong,
            $tien_dien,
            $cs_dien_cu,
            $cs_dien_moi,
            $tien_nuoc,
            $cs_nuoc_cu,
            $cs_nuoc_moi,
            $tien_dv,
            $tong_tien,
            $trang_thai,
            $ngay_lap,
            $ngay_tt,
            $ghi_chu
        );
    }

    if ($stmt->execute()) {

        echo json_encode([
            'success' => true,
            'message' => ($id > 0)
                ? 'Cập nhật hóa đơn thành công!'
                : 'Thêm hóa đơn thành công!',
            'tong_tien' => $tong_tien
        ]);

    } else {

        echo json_encode([
            'success' => false,
            'message' => $stmt->error
        ]);
    }
}

    elseif ($action === 'pay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = intval($_POST['id']);
        $ngay_tt = date('Y-m-d');
        $db->query("UPDATE hoa_don SET trang_thai='da_thanh_toan', ngay_thanh_toan='$ngay_tt' WHERE id=$id");
        echo json_encode(['success' => true, 'message' => 'Xác nhận thanh toán thành công!']);
    }
}

// ==================== THỐNG KÊ DASHBOARD ====================
elseif ($module === 'dashboard') {
    $stats = [];
    $stats['tong_phong']    = $db->query("SELECT COUNT(*) as c FROM phong")->fetch_assoc()['c'];
    $stats['phong_trong']   = $db->query("SELECT COUNT(*) as c FROM phong WHERE trang_thai='trong'")->fetch_assoc()['c'];
    $stats['phong_dang_o']  = $db->query("SELECT COUNT(*) as c FROM phong WHERE trang_thai='dang_o'")->fetch_assoc()['c'];
    $stats['tong_sv']       = $db->query("SELECT COUNT(*) as c FROM sinh_vien WHERE trang_thai='dang_o'")->fetch_assoc()['c'];
    $stats['hop_dong_hl']   = $db->query("SELECT COUNT(*) as c FROM hop_dong WHERE trang_thai='hieu_luc'")->fetch_assoc()['c'];
    $stats['hoa_don_chua_tt']= $db->query("SELECT COUNT(*) as c FROM hoa_don WHERE trang_thai='chua_thanh_toan'")->fetch_assoc()['c'];
    $stats['doanh_thu_thang']= $db->query("SELECT COALESCE(SUM(tong_tien),0) as c FROM hoa_don WHERE trang_thai='da_thanh_toan' AND thang=MONTH(NOW()) AND nam=YEAR(NOW())")->fetch_assoc()['c'];
    $stats['no_qua_han']    = $db->query("SELECT COALESCE(SUM(tong_tien),0) as c FROM hoa_don WHERE trang_thai='qua_han'")->fetch_assoc()['c'];

    // Danh sách tòa nhà
    $toa_nha = [];
    $r = $db->query("SELECT t.ten_toa, COUNT(p.id) as tong, SUM(p.trang_thai='trong') as trong, SUM(p.trang_thai='dang_o') as dang_o FROM toa_nha t LEFT JOIN phong p ON p.toa_nha_id=t.id GROUP BY t.id");
    while ($row = $r->fetch_assoc()) $toa_nha[] = $row;
    $stats['toa_nha'] = $toa_nha;

    echo json_encode(['success' => true, 'data' => $stats]);
}

// ==================== DROPDOWN DATA ====================
elseif ($module === 'dropdown') {
    if ($action === 'toa_nha') {
        $r = $db->query("SELECT id, ten_toa FROM toa_nha WHERE trang_thai='hoat_dong' ORDER BY ten_toa");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }
    elseif ($action === 'phong_trong') {
        $r = $db->query("SELECT p.id, p.so_phong, t.ten_toa, p.gia_thue FROM phong p JOIN toa_nha t ON t.id=p.toa_nha_id WHERE p.trang_thai='trong' ORDER BY t.ten_toa, p.so_phong");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }
    elseif ($action === 'sinh_vien') {
        $r = $db->query("SELECT id, ma_sv, ho_ten FROM sinh_vien ORDER BY ho_ten");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }
    elseif ($action === 'hop_dong') {
        $r = $db->query("SELECT hd.id, hd.ma_hop_dong, sv.ho_ten, p.so_phong FROM hop_dong hd JOIN sinh_vien sv ON sv.id=hd.sinh_vien_id JOIN phong p ON p.id=hd.phong_id WHERE hd.trang_thai='hieu_luc' ORDER BY hd.ma_hop_dong");
        $rows = [];
        while ($row = $r->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows]);
    }
}
?>