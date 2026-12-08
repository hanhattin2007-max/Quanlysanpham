<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sanpham_them.php');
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
$image = taiAnhSanPham();
$stmt = $conn->prepare('INSERT INTO SanPham (MaSP, TenSP, SoLuong, DonGia, HinhAnh) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('ssids', $id, $name, $quantity, $price, $image);

if ($stmt->execute()) {
    chuyenTrangChu('Thêm sản phẩm thành công.');
}

chuyenTrangChu('Không thể thêm sản phẩm: ' . $stmt->error, 'danger');