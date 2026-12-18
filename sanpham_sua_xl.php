<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = trim(isset($_POST['masp']) ? $_POST['masp'] : '');
$name = trim(isset($_POST['tensp']) ? $_POST['tensp'] : '');
$quantity = isset($_POST['soluong']) ? $_POST['soluong'] : '';
$price = isset($_POST['dongia']) ? $_POST['dongia'] : '';

if ($id == '' || $name == '' || !is_numeric($quantity) || $quantity < 0 || !is_numeric($price) || $price < 0) {
    chuyenTrangChu('Vui lòng nhập thông tin sản phẩm hợp lệ.', 'danger');
}

$quantity = (int) $quantity;
$price = (float) $price;
$imageStmt = $conn->prepare('SELECT HinhAnh FROM SanPham WHERE MaSP = ?');
$imageStmt->bind_param('s', $id);
$imageStmt->execute();
$product = $imageStmt->get_result()->fetch_assoc();
if (!$product) {
    chuyenTrangChu('Không tìm thấy sản phẩm cần sửa.', 'danger');
}

$xoaAnh = isset($_POST['xoa_anh']) && $_POST['xoa_anh'] === '1';
$image = $xoaAnh ? '' : taiAnhSanPham($product['HinhAnh'] ?? '');
$stmt = $conn->prepare('UPDATE SanPham SET TenSP = ?, SoLuong = ?, DonGia = ?, HinhAnh = ? WHERE MaSP = ?');
$stmt->bind_param('sidss', $name, $quantity, $price, $image, $id);

if ($stmt->execute()) {
    chuyenTrangChu('Cập nhật sản phẩm thành công.');
}

chuyenTrangChu('Không thể cập nhật sản phẩm: ' . $stmt->error, 'danger');