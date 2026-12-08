<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$id = $_GET['masp'] ?? '';
if ($id === '') {
    chuyenTrangChu('Thiếu mã sản phẩm cần xóa.', 'danger');
}

$stmt = $conn->prepare('DELETE FROM SanPham WHERE MaSP = ?');
$stmt->bind_param('s', $id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    chuyenTrangChu('Xóa sản phẩm thành công.');
}

chuyenTrangChu('Không tìm thấy sản phẩm hoặc không thể xóa.', 'danger');