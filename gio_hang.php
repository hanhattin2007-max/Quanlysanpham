<?php
require_once 'ham_dung_chung.php';

if (!isset($_SESSION['gio_hang']) || !is_array($_SESSION['gio_hang'])) {
    $_SESSION['gio_hang'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = trim($_POST['masp'] ?? '');

    if ($action === 'remove' && $id !== '') {
        unset($_SESSION['gio_hang'][$id]);
        $_SESSION['thongbao_gio_hang'] = 'Đã xóa sản phẩm khỏi giỏ hàng.';
    } elseif ($action === 'update' && $id !== '') {
        $quantity = filter_var($_POST['soluong'] ?? null, FILTER_VALIDATE_INT);
        if ($quantity !== false && $quantity > 0) {
            $stmt = $conn->prepare('SELECT SoLuong FROM SanPham WHERE MaSP = ?');
            $stmt->bind_param('s', $id);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            if ($product) {
                $_SESSION['gio_hang'][$id] = min($quantity, (int) $product['SoLuong']);
                $_SESSION['thongbao_gio_hang'] = 'Đã cập nhật số lượng trong giỏ hàng.';
            }
        }
    } elseif (($action === 'add' || $action === 'buy') && $id !== '') {
        $stmt = $conn->prepare('SELECT SoLuong FROM SanPham WHERE MaSP = ?');
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        if ($product && (int) $product['SoLuong'] > 0) {
            $currentQuantity = (int) ($_SESSION['gio_hang'][$id] ?? 0);
            $_SESSION['gio_hang'][$id] = min($currentQuantity + 1, (int) $product['SoLuong']);
            $_SESSION['thongbao_gio_hang'] = 'Đã thêm sản phẩm vào giỏ hàng.';
            header('Location: ' . ($action === 'buy' ? 'gio_hang.php' : 'banhang.php'));
            exit;
        }
        $_SESSION['thongbao_gio_hang'] = 'Sản phẩm đã hết hàng hoặc không còn tồn tại.';
    }

    header('Location: gio_hang.php');
    exit;
}

$gioHang = [];
$tongTien = 0;
foreach ($_SESSION['gio_hang'] as $id => $quantity) {
    $stmt = $conn->prepare('SELECT MaSP, TenSP, SoLuong, DonGia, HinhAnh FROM SanPham WHERE MaSP = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product || (int) $product['SoLuong'] < 1) {
        unset($_SESSION['gio_hang'][$id]);
        continue;
    }
    $quantity = min((int) $quantity, (int) $product['SoLuong']);
    $_SESSION['gio_hang'][$id] = $quantity;
    $product['SoLuongTrongGio'] = $quantity;
    $product['ThanhTien'] = $quantity * (float) $product['DonGia'];
    $tongTien += $product['ThanhTien'];
    $gioHang[] = $product;
}
$thongBaoGioHang = $_SESSION['thongbao_gio_hang'] ?? '';
unset($_SESSION['thongbao_gio_hang']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giỏ hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <?php include 'thanh_dau.php'; ?>
    <main class="container py-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2 mb-0">Giỏ hàng</h1>
            <a class="btn btn-outline-primary" href="banhang.php">Tiếp tục mua sắm</a>
        </div>
        <?php if ($thongBaoGioHang !== ''): ?>
            <div class="alert alert-primary" role="status"><?php echo e($thongBaoGioHang); ?></div>
        <?php endif; ?>
        <?php if (empty($gioHang)): ?>
            <div class="bg-white border rounded p-4 text-center">
                <p class="mb-3">Giỏ hàng của bạn đang trống.</p>
                <a class="btn btn-primary" href="banhang.php">Xem sản phẩm</a>
            </div>
        <?php else: ?>
            <div class="table-responsive bg-white border rounded">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th style="width: 170px">Số lượng</th><th>Thành tiền</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($gioHang as $product): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if (!empty($product['HinhAnh'])): ?><img src="<?php echo e($product['HinhAnh']); ?>" alt="" style="width: 64px; height: 64px; object-fit: contain"><?php endif; ?>
                                        <div><strong><?php echo e($product['TenSP']); ?></strong><div class="small text-muted">Mã: <?php echo e($product['MaSP']); ?></div></div>
                                    </div>
                                </td>
                                <td><?php echo number_format($product['DonGia']); ?> đ</td>
                                <td>
                                    <form class="d-flex gap-2" method="POST" action="gio_hang.php">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="masp" value="<?php echo e($product['MaSP']); ?>">
                                        <input class="form-control form-control-sm" type="number" name="soluong" min="1" max="<?php echo (int) $product['SoLuong']; ?>" value="<?php echo (int) $product['SoLuongTrongGio']; ?>" aria-label="Số lượng <?php echo e($product['TenSP']); ?>">
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Lưu</button>
                                    </form>
                                </td>
                                <td class="fw-semibold"><?php echo number_format($product['ThanhTien']); ?> đ</td>
                                <td>
                                    <form method="POST" action="gio_hang.php">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="masp" value="<?php echo e($product['MaSP']); ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <p class="fs-5 fw-bold">Tổng cộng: <span class="text-danger"><?php echo number_format($tongTien); ?> đ</span></p>
            </div>
            <div class="row g-4 mt-1">
                <div class="col-12 col-lg-7">
                    <section class="bg-white border rounded p-4 h-100">
                        <h2 class="h5 mb-2">Sẵn sàng hoàn tất đơn hàng?</h2>
                        <p class="text-secondary mb-0">Thêm thông tin người nhận, địa chỉ giao hàng và phương thức thanh toán ở bước tiếp theo.</p>
                    </section>
                </div>
                <div class="col-12 col-lg-5">
                    <section class="bg-white border rounded p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo (int) array_sum(array_column($gioHang, 'SoLuongTrongGio')); ?> sản phẩm</span>
                            <span><?php echo number_format($tongTien); ?> đ</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong>Tạm tính</strong>
                            <strong class="fs-5 text-primary"><?php echo number_format($tongTien); ?> đ</strong>
                        </div>
                        <a class="btn btn-primary btn-lg w-100" href="thanh_toan.php">Tiếp tục thanh toán</a>
                    </section>
                </div>
            </div>
        <?php endif; ?>
    </main>
    <footer class="mt-4 py-4 text-white" style="background: #102b4c;">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>NovaPhone | Điện thoại chính hãng</span>
            <span>Liên hệ: <a class="text-white" href="mailto:trungqh27@gmail.com">trungqh27@gmail.com</a></span>
        </div>
    </footer>
</body>
</html>