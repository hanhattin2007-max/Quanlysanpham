<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$thongbao = layThongBao();
$results = $conn->query('SELECT * FROM SanPham ORDER BY MaSP');
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý điện thoại | NovaPhone</title>
    <!-- Nhúng Bootstrap 5 để làm giao diện nhanh, đẹp -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'thanh_dau.php'; ?>
    <div class="container mt-5">
        <h2 class="text-center mb-4 text-primary">QUẢN LÝ ĐIỆN THOẠI</h2>

        <?php if ($thongbao !== null): ?>
            <div class="alert alert-<?php echo e($thongbao['loai']); ?> alert-dismissible fade show" role="alert">
                <?php echo e($thongbao['noi_dung']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Danh Sách Sản Phẩm</h4>
            <div class="d-flex gap-2">
                <a href="doanh_so.php" class="btn btn-outline-primary">Doanh số bán hàng</a>
                <a href="quan_ly_don_hang.php" class="btn btn-outline-primary">Quản lý đơn hàng</a>
                <a href="sanpham_them.php" class="btn btn-success">Thêm sản phẩm</a>
            </div>
        </div>
        <div class="card shadow-sm p-4">
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã SP</th>
                            <th>Tên Sản Phẩm</th>
                            <th>Ảnh</th>
                            <th>Số Lượng</th>
                            <th>Đơn Giá</th>
                            <th>Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $results->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo e($row['MaSP']); ?></td>
                            <td><?php echo e($row['TenSP']); ?></td>
                            <td>
                                <?php if (!empty($row['HinhAnh'])): ?>
                                    <img src="<?php echo e($row['HinhAnh']); ?>" alt="<?php echo e($row['TenSP']); ?>" style="width: 64px; height: 64px; object-fit: cover;">
                                <?php else: ?>
                                    Chưa có ảnh
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($row['SoLuong']); ?></td>
                            <td><?php echo number_format($row['DonGia']); ?> đ</td>
                            <td>
                                <a href="sanpham_sua.php?masp=<?php echo rawurlencode($row['MaSP']); ?>" class="btn btn-sm btn-primary">Sửa</a>
                                <a href="sanpham_xoa.php?masp=<?php echo rawurlencode($row['MaSP']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa?');">Xóa</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>