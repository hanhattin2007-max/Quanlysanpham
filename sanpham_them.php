<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$thongbao = layThongBao();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thêm sản phẩm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'thanh_dau.php'; ?>
    <main class="container py-5" style="max-width: 720px;">
        <h2 class="mb-4">Thêm sản phẩm mới</h2>
        <?php if ($thongbao !== null): ?>
            <div class="alert alert-<?php echo e($thongbao['loai']); ?>"><?php echo e($thongbao['noi_dung']); ?></div>
        <?php endif; ?>
        <div class="card shadow-sm p-4">
            <form action="sanpham_them_xl.php" method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label" for="masp">Mã sản phẩm</label>
                    <input class="form-control" id="masp" name="masp" maxlength="20" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="tensp">Tên sản phẩm</label>
                    <input class="form-control" id="tensp" name="tensp" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="soluong">Số lượng</label>
                    <input class="form-control" type="number" id="soluong" name="soluong" min="0" value="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="dongia">Đơn giá</label>
                    <input class="form-control" type="number" id="dongia" name="dongia" min="0" step="any" value="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="hinhanh">Ảnh sản phẩm</label>
                    <input class="form-control" type="file" id="hinhanh" name="hinhanh" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="form-text">JPG, PNG, GIF hoặc WEBP; tối đa 5 MB.</div>
                </div>
                <button class="btn btn-success" type="submit">Lưu sản phẩm</button>
                <a class="btn btn-outline-secondary" href="index.php">Hủy / Về danh sách</a>
            </form>
        </div>
    </main>
</body>
</html>