<?php
session_start();
require_once __DIR__ . '/dp.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function daDangNhap()
{
    return taiKhoanDangNhap() !== null;
}

function taiKhoanDangNhap()
{
    static $daKiemTra = false;
    static $taiKhoan = null;

    if ($daKiemTra) {
        return $taiKhoan;
    }
    $daKiemTra = true;

    if (!isset($_SESSION['tai_khoan_id'])) {
        return null;
    }

    global $conn;
    $stmt = $conn->prepare('SELECT HoTen, VaiTro, TrangThai FROM TaiKhoan WHERE MaTaiKhoan = ?');
    $stmt->bind_param('i', $_SESSION['tai_khoan_id']);
    $stmt->execute();
    $taiKhoan = $stmt->get_result()->fetch_assoc();

    if (!$taiKhoan || (int) $taiKhoan['TrangThai'] !== 1) {
        $_SESSION = [];
        session_regenerate_id(true);
        $taiKhoan = null;
        return null;
    }

    $_SESSION['ho_ten'] = $taiKhoan['HoTen'];
    $_SESSION['vai_tro'] = $taiKhoan['VaiTro'];
    return $taiKhoan;
}

function laAdmin()
{
    $taiKhoan = taiKhoanDangNhap();
    return $taiKhoan !== null && $taiKhoan['VaiTro'] === 'admin';
}

function yeuCauDangNhap()
{
    if (!daDangNhap()) {
        if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'thanh_toan.php') {
            $_SESSION['sau_dang_nhap'] = 'thanh_toan.php';
        }
        header('Location: dang_nhap.php');
        exit;
    }
}

function yeuCauAdmin()
{
    yeuCauDangNhap();
    if (!laAdmin()) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập trang này.');
    }
}

function tokenCsrf()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function kiemTraCsrf($token)
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function soLuongAdmin()
{
    global $conn;
    $result = $conn->query("SELECT COUNT(*) AS TongSo FROM TaiKhoan WHERE VaiTro = 'admin'");
    return (int) $result->fetch_assoc()['TongSo'];
}

function soLuongAdminHoatDong()
{
    global $conn;
    $result = $conn->query("SELECT COUNT(*) AS TongSo FROM TaiKhoan WHERE VaiTro = 'admin' AND TrangThai = 1");
    return (int) $result->fetch_assoc()['TongSo'];
}

function htmlPhanTrangSanPham($tongSoTrang, $trangHienTai, $tuKhoa, $sapXep)
{
    if ($tongSoTrang <= 1) {
        return '';
    }

    $trangDau = max(1, $trangHienTai - 2);
    $trangCuoi = min($tongSoTrang, $trangHienTai + 2);
    $html = '<nav class="mt-4" aria-label="Chọn trang sản phẩm"><ul class="pagination justify-content-center flex-wrap">';
    $trangTruoc = max(1, $trangHienTai - 1);
    $thamSoTruoc = http_build_query(['q' => $tuKhoa, 'sort' => $sapXep, 'page' => $trangTruoc]);
    $html .= '<li class="page-item' . ($trangHienTai === 1 ? ' disabled' : '') . '"><a class="page-link" href="banhang.php?' . e($thamSoTruoc) . '" data-page="' . $trangTruoc . '">Trước</a></li>';

    for ($trang = $trangDau; $trang <= $trangCuoi; $trang++) {
        $thamSo = http_build_query(['q' => $tuKhoa, 'sort' => $sapXep, 'page' => $trang]);
        $trangThai = $trang === $trangHienTai ? ' active' : '';
        $html .= '<li class="page-item' . $trangThai . '"><a class="page-link" href="banhang.php?' . e($thamSo) . '" data-page="' . $trang . '"' . ($trang === $trangHienTai ? ' aria-current="page"' : '') . '>' . $trang . '</a></li>';
    }

    $trangSau = min($tongSoTrang, $trangHienTai + 1);
    $thamSoSau = http_build_query(['q' => $tuKhoa, 'sort' => $sapXep, 'page' => $trangSau]);
    $html .= '<li class="page-item' . ($trangHienTai === $tongSoTrang ? ' disabled' : '') . '"><a class="page-link" href="banhang.php?' . e($thamSoSau) . '" data-page="' . $trangSau . '">Sau</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function chuyenTrangChu($message, $type = 'success')
{
    $_SESSION['thongbao'] = [
        'noi_dung' => $message,
        'loai' => $type,
    ];
    header('Location: index.php');
    exit;
}

function layThongBao()
{
    $message = $_SESSION['thongbao'] ?? null;
    unset($_SESSION['thongbao']);
    return $message;
}

function taiAnhSanPham($anhCu = '')
{
    if (!isset($_FILES['hinhanh']) || $_FILES['hinhanh']['error'] === UPLOAD_ERR_NO_FILE) {
        return $anhCu;
    }

    if ($_FILES['hinhanh']['error'] !== UPLOAD_ERR_OK || $_FILES['hinhanh']['size'] > 5242880) {
        chuyenTrangChu('Ảnh tải lên bị lỗi hoặc vượt quá dung lượng 5 MB.', 'danger');
    }

    $thongTinAnh = getimagesize($_FILES['hinhanh']['tmp_name']);
    if ($thongTinAnh === false) {
        chuyenTrangChu('Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP.', 'danger');
    }

    if ($thongTinAnh['mime'] == 'image/jpeg') {
        $duoiAnh = 'jpg';
    } elseif ($thongTinAnh['mime'] == 'image/png') {
        $duoiAnh = 'png';
    } elseif ($thongTinAnh['mime'] == 'image/gif') {
        $duoiAnh = 'gif';
    } elseif ($thongTinAnh['mime'] == 'image/webp') {
        $duoiAnh = 'webp';
    } else {
        chuyenTrangChu('Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP.', 'danger');
    }

    if (!is_dir('uploads')) {
        mkdir('uploads');
    }

    $tenAnh = time() . rand(100, 999) . '.' . $duoiAnh;
    if (!move_uploaded_file($_FILES['hinhanh']['tmp_name'], 'uploads/' . $tenAnh)) {
        chuyenTrangChu('Không thể lưu ảnh tải lên.', 'danger');
    }

    return 'uploads/' . $tenAnh;
}