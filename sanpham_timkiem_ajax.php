<?php
require_once 'ham_dung_chung.php';

$tuKhoa = isset($_GET['q']) ? trim($_GET['q']) : '';
$sapXep = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';
$soSanPhamMoiTrang = 8;
$trangHienTai = max(1, (int) ($_GET['page'] ?? 1));
$cacKieuSapXep = [
    'price_asc' => 'DonGia ASC, TenSP ASC',
    'price_desc' => 'DonGia DESC, TenSP ASC',
    'name_asc' => 'TenSP ASC',
];
if (!isset($cacKieuSapXep[$sapXep])) {
    $sapXep = 'name_asc';
}
$thuTuSapXep = $cacKieuSapXep[$sapXep];
$cacTuKhoa = $tuKhoa === '' ? [] : preg_split('/\s+/u', $tuKhoa, -1, PREG_SPLIT_NO_EMPTY);
if (count($cacTuKhoa) === 0) {
    $dieuKienTimKiem = '1 = 1';
    $thamSoTimKiem = [];
    $loaiThamSo = '';
} else {
    $cacDieuKien = [];
    $thamSoTimKiem = [];
    foreach ($cacTuKhoa as $tu) {
        $cacDieuKien[] = '(MaSP LIKE ? OR TenSP LIKE ?)';
        $thamSoTimKiem[] = '%' . $tu . '%';
        $thamSoTimKiem[] = '%' . $tu . '%';
    }
    $dieuKienTimKiem = '(' . implode(' OR ', $cacDieuKien) . ')';
    $loaiThamSo = str_repeat('s', count($thamSoTimKiem));
}
$stmt = $conn->prepare('SELECT COUNT(*) AS TongSo FROM SanPham WHERE ' . $dieuKienTimKiem . ' AND SoLuong > 0');
if ($thamSoTimKiem) {
    $thamSoLienKet = [$loaiThamSo];
    foreach ($thamSoTimKiem as $viTri => $giaTri) {
        $thamSoLienKet[] = &$thamSoTimKiem[$viTri];
    }
    call_user_func_array([$stmt, 'bind_param'], $thamSoLienKet);
}
$stmt->execute();
$tongSoSanPham = (int) $stmt->get_result()->fetch_assoc()['TongSo'];
$tongSoTrang = max(1, (int) ceil($tongSoSanPham / $soSanPhamMoiTrang));
$trangHienTai = min($trangHienTai, $tongSoTrang);
$viTriBatDau = ($trangHienTai - 1) * $soSanPhamMoiTrang;
$stmt = $conn->prepare('SELECT MaSP, TenSP, SoLuong, DonGia, HinhAnh FROM SanPham WHERE ' . $dieuKienTimKiem . ' AND SoLuong > 0 ORDER BY ' . $thuTuSapXep . ' LIMIT ? OFFSET ?');
if ($thamSoTimKiem) {
    $loaiLienKet = $loaiThamSo . 'ii';
    $thamSoLienKet = [$loaiLienKet];
    foreach ($thamSoTimKiem as $viTri => $giaTri) {
        $thamSoLienKet[] = &$thamSoTimKiem[$viTri];
    }
    $thamSoLienKet[] = &$soSanPhamMoiTrang;
    $thamSoLienKet[] = &$viTriBatDau;
    call_user_func_array([$stmt, 'bind_param'], $thamSoLienKet);
} else {
    $stmt->bind_param('ii', $soSanPhamMoiTrang, $viTriBatDau);
}
$stmt->execute();
$products = $stmt->get_result();

ob_start();
if ($products->num_rows === 0) {
    echo '<div class="col-12"><p class="bg-white border rounded p-4">Chưa tìm thấy sản phẩm còn hàng.</p></div>';
} else {
    while ($product = $products->fetch_assoc()) {
        include 'sanpham_the.php';
    }
}
$htmlSanPham = ob_get_clean();

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'products' => $htmlSanPham,
    'pagination' => htmlPhanTrangSanPham($tongSoTrang, $trangHienTai, $tuKhoa, $sapXep),
], JSON_UNESCAPED_UNICODE);