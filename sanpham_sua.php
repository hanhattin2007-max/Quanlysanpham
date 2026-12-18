<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$id = $_GET['masp'] ?? '';
$stmt = $conn->prepare('SELECT TenSP, SoLuong, DonGia, HinhAnh FROM SanPham WHERE MaSP = ?');
$stmt->bind_param('s', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    chuyenTrangChu('Không tìm thấy sản phẩm cần sửa.', 'danger');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sửa sản phẩm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'thanh_dau.php'; ?>
    <main class="container py-5" style="max-width: 720px;">
        <h2 class="mb-4">Sửa sản phẩm <?php echo e($id); ?></h2>
        <div class="card shadow-sm p-4">
            <form action="sanpham_sua_xl.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="masp" value="<?php echo e($id); ?>">
                <div class="mb-3">
                    <label class="form-label" for="tensp">Tên sản phẩm</label>
                    <input class="form-control" id="tensp" name="tensp" maxlength="150" value="<?php echo e($product['TenSP']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="soluong">Số lượng</label>
                    <input class="form-control" type="number" id="soluong" name="soluong" min="0" value="<?php echo e($product['SoLuong']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="dongia">Đơn giá</label>
                    <input class="form-control" type="number" id="dongia" name="dongia" min="0" step="any" value="<?php echo e($product['DonGia']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="hinhanh">Chọn ảnh mới (không bắt buộc)</label>
                    <input class="form-control" type="file" id="hinhanh" name="hinhanh" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="form-text">Để trống nếu muốn giữ ảnh hiện tại. JPG, PNG, GIF hoặc WEBP; tối đa 5 MB.</div>
                    <?php if (!empty($product['HinhAnh'])): ?>
                        <div class="mt-3" id="anhHienTai">
                            <img id="anhSanPham" src="<?php echo e($product['HinhAnh']); ?>" alt="Ảnh hiện tại" class="rounded border" style="width: 120px; height: 120px; object-fit: contain;">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="xoaAnh" name="xoa_anh" value="1">
                                <label class="form-check-label" for="xoaAnh">Xóa ảnh hiện tại</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <button class="btn btn-warning" type="submit">Lưu thay đổi</button>
                <a class="btn btn-outline-secondary" href="index.php">Hủy sửa / Về danh sách</a>
            </form>
        </div>
    </main>
    <script>
        var inputAnh = document.getElementById('hinhanh');
        var anhSanPham = document.getElementById('anhSanPham');
        var xoaAnh = document.getElementById('xoaAnh');

        inputAnh.addEventListener('change', function () {
            var file = inputAnh.files && inputAnh.files[0];
            if (!file) {
                return;
            }
            if (xoaAnh) {
                xoaAnh.checked = false;
            }
            if (anhSanPham) {
                anhSanPham.src = URL.createObjectURL(file);
            }
        });

        if (xoaAnh) {
            xoaAnh.addEventListener('change', function () {
                if (xoaAnh.checked) {
                    inputAnh.value = '';
                    if (anhSanPham) {
                        anhSanPham.style.opacity = '.35';
                    }
                } else if (anhSanPham) {
                    anhSanPham.style.opacity = '1';
                }
            });
        }
    </script>
</body>
</html>