<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

function quayLaiQuanLyNguoiDung($noiDung, $loai, $tuKhoa)
{
    $_SESSION['thongbao_quan_ly'] = [
        'noi_dung' => $noiDung,
        'loai' => $loai,
    ];
    $query = $tuKhoa !== '' ? '?' . http_build_query(['q' => $tuKhoa]) : '';
    header('Location: quan_ly_nguoi_dung.php' . $query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không được hỗ trợ.');
}

$tuKhoa = isset($_POST['q']) && is_string($_POST['q']) ? trim($_POST['q']) : '';
if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
    quayLaiQuanLyNguoiDung('Yêu cầu không hợp lệ. Vui lòng thử lại.', 'danger', $tuKhoa);
}

$maTaiKhoan = filter_var($_POST['ma_tai_khoan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = $_POST['action'] ?? '';
$vaiTroMoi = $_POST['vai_tro'] ?? '';
if ($maTaiKhoan === false || !in_array($action, ['change_role', 'toggle_status', 'delete'], true)) {
    quayLaiQuanLyNguoiDung('Thao tác hoặc tài khoản không hợp lệ.', 'danger', $tuKhoa);
}
if ((int) $maTaiKhoan === (int) $_SESSION['tai_khoan_id']) {
    quayLaiQuanLyNguoiDung('Không thể thay đổi hoặc xóa tài khoản admin đang đăng nhập.', 'danger', $tuKhoa);
}
if ($action === 'change_role' && !in_array($vaiTroMoi, ['admin', 'user'], true)) {
    quayLaiQuanLyNguoiDung('Vai trò được chọn không hợp lệ.', 'danger', $tuKhoa);
}

$lockResult = $conn->query("SELECT GET_LOCK('dulieu_user_management', 5) AS DaKhoa");
if ((int) $lockResult->fetch_assoc()['DaKhoa'] !== 1) {
    quayLaiQuanLyNguoiDung('Không thể xử lý thao tác lúc này. Vui lòng thử lại.', 'danger', $tuKhoa);
}

$thongBao = '';
$loaiThongBao = 'danger';
try {
    $stmt = $conn->prepare('SELECT VaiTro, TrangThai FROM TaiKhoan WHERE MaTaiKhoan = ?');
    $stmt->bind_param('i', $maTaiKhoan);
    $stmt->execute();
    $taiKhoan = $stmt->get_result()->fetch_assoc();

    if (!$taiKhoan) {
        $thongBao = 'Không tìm thấy tài khoản.';
    } elseif ($action === 'change_role') {
        $laGiamAdminHoatDong = $taiKhoan['VaiTro'] === 'admin'
            && (int) $taiKhoan['TrangThai'] === 1
            && $vaiTroMoi !== 'admin';
        if ($laGiamAdminHoatDong && soLuongAdminHoatDong() <= 1) {
            $thongBao = 'Không thể giáng cấp admin đang hoạt động cuối cùng.';
        } else {
            $stmt = $conn->prepare('UPDATE TaiKhoan SET VaiTro = ? WHERE MaTaiKhoan = ?');
            $stmt->bind_param('si', $vaiTroMoi, $maTaiKhoan);
            $stmt->execute();
            $thongBao = 'Đã cập nhật vai trò tài khoản.';
            $loaiThongBao = 'success';
        }
    } elseif ($action === 'toggle_status') {
        $trangThaiMoi = (int) $taiKhoan['TrangThai'] === 1 ? 0 : 1;
        $laKhoaAdminHoatDong = $taiKhoan['VaiTro'] === 'admin'
            && (int) $taiKhoan['TrangThai'] === 1
            && $trangThaiMoi === 0;
        if ($laKhoaAdminHoatDong && soLuongAdminHoatDong() <= 1) {
            $thongBao = 'Không thể khóa admin đang hoạt động cuối cùng.';
        } else {
            $stmt = $conn->prepare('UPDATE TaiKhoan SET TrangThai = ? WHERE MaTaiKhoan = ?');
            $stmt->bind_param('ii', $trangThaiMoi, $maTaiKhoan);
            $stmt->execute();
            $thongBao = $trangThaiMoi === 1 ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản.';
            $loaiThongBao = 'success';
        }
    } else {
        if ($taiKhoan['VaiTro'] === 'admin'
            && (int) $taiKhoan['TrangThai'] === 1
            && soLuongAdminHoatDong() <= 1) {
            $thongBao = 'Không thể xóa admin đang hoạt động cuối cùng.';
        } else {
            $stmt = $conn->prepare('DELETE FROM TaiKhoan WHERE MaTaiKhoan = ?');
            $stmt->bind_param('i', $maTaiKhoan);
            $stmt->execute();
            $thongBao = 'Đã xóa tài khoản.';
            $loaiThongBao = 'success';
        }
    }
} finally {
    $conn->query("SELECT RELEASE_LOCK('dulieu_user_management')");
}

quayLaiQuanLyNguoiDung($thongBao, $loaiThongBao, $tuKhoa);
