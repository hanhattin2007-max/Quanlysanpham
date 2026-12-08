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
$tuKhoaTimKiem = '%' . $tuKhoa . '%';
$stmt = $conn->prepare('SELECT COUNT(*) AS TongSo FROM SanPham WHERE (MaSP LIKE ? OR TenSP LIKE ?) AND SoLuong > 0');
$stmt->bind_param('ss', $tuKhoaTimKiem, $tuKhoaTimKiem);
$stmt->execute();
$tongSoSanPham = (int) $stmt->get_result()->fetch_assoc()['TongSo'];
$tongSoTrang = max(1, (int) ceil($tongSoSanPham / $soSanPhamMoiTrang));
$trangHienTai = min($trangHienTai, $tongSoTrang);
$viTriBatDau = ($trangHienTai - 1) * $soSanPhamMoiTrang;
$stmt = $conn->prepare('SELECT MaSP, TenSP, SoLuong, DonGia, HinhAnh FROM SanPham WHERE (MaSP LIKE ? OR TenSP LIKE ?) AND SoLuong > 0 ORDER BY ' . $thuTuSapXep . ' LIMIT ? OFFSET ?');
$stmt->bind_param('ssii', $tuKhoaTimKiem, $tuKhoaTimKiem, $soSanPhamMoiTrang, $viTriBatDau);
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