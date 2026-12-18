<?php
require_once 'ham_dung_chung.php';
require_once 'gui_email_don_hang.php';
yeuCauDangNhap();

$loiDatHang = '';
$thongTinDatHang = [
    'customer_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'district' => '',
    'city' => '',
    'delivery_note' => '',
    'delivery_method' => 'home',
    'payment_method' => 'cod',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($thongTinDatHang as $tenTruong => $giaTriMacDinh) {
        $giaTri = $_POST[$tenTruong] ?? $giaTriMacDinh;
        $thongTinDatHang[$tenTruong] = is_string($giaTri) ? trim($giaTri) : '';
    }
    $thongTinDatHang['email'] = strtolower($thongTinDatHang['email']);

    if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
        $loiDatHang = 'Phiên đặt hàng không hợp lệ. Vui lòng tải lại trang và thử lại.';
    } elseif (
        $thongTinDatHang['customer_name'] === ''
        || strlen($thongTinDatHang['customer_name']) > 100
        || strlen($thongTinDatHang['email']) > 191
        || !filter_var($thongTinDatHang['email'], FILTER_VALIDATE_EMAIL)
        || !preg_match('/^[0-9+\s().-]{8,20}$/', $thongTinDatHang['phone'])
        || $thongTinDatHang['address'] === ''
        || strlen($thongTinDatHang['address']) > 255
        || $thongTinDatHang['district'] === ''
        || strlen($thongTinDatHang['district']) > 100
        || $thongTinDatHang['city'] === ''
        || strlen($thongTinDatHang['city']) > 100
        || strlen($thongTinDatHang['delivery_note']) > 2000
        || $thongTinDatHang['delivery_method'] !== 'home'
        || !in_array($thongTinDatHang['payment_method'], ['cod', 'bank', 'wallet'], true)
    ) {
        $loiDatHang = 'Vui lòng kiểm tra lại thông tin người nhận, địa chỉ và phương thức thanh toán.';
    } elseif (empty($_SESSION['gio_hang']) || !is_array($_SESSION['gio_hang'])) {
        $loiDatHang = 'Giỏ hàng đang trống.';
    } else {
        $cacSanPhamDatHang = $_SESSION['gio_hang'];
        ksort($cacSanPhamDatHang, SORT_STRING);
        foreach ($cacSanPhamDatHang as $maSanPham => $soLuong) {
            $soLuongHopLe = filter_var($soLuong, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ((!is_string($maSanPham) && !is_int($maSanPham)) || $soLuongHopLe === false) {
                $loiDatHang = 'Giỏ hàng có sản phẩm hoặc số lượng không hợp lệ.';
                break;
            }
        }

        if ($loiDatHang === '') {
            $daBatDauGiaoDich = false;
            try {
                $conn->begin_transaction();
                $daBatDauGiaoDich = true;
                $chiTietDatHang = [];

                foreach ($cacSanPhamDatHang as $maSanPham => $soLuong) {
                    $maSanPham = (string) $maSanPham;
                    $soLuong = (int) $soLuong;
                    $stmt = $conn->prepare('SELECT MaSP, TenSP, SoLuong, DonGia FROM SanPham WHERE MaSP = ? FOR UPDATE');
                    $stmt->bind_param('s', $maSanPham);
                    $stmt->execute();
                    $sanPham = $stmt->get_result()->fetch_assoc();

                    if (!$sanPham || (int) $sanPham['SoLuong'] < $soLuong) {
                        $loiDatHang = 'Sản phẩm ' . ($sanPham ? $sanPham['TenSP'] : $maSanPham) . ' không đủ số lượng. Vui lòng cập nhật giỏ hàng.';
                        break;
                    }
                    $chiTietDatHang[] = [
                        'MaSP' => $sanPham['MaSP'],
                        'TenSP' => $sanPham['TenSP'],
                        'SoLuong' => $soLuong,
                        'DonGia' => $sanPham['DonGia'],
                    ];
                }

                if ($loiDatHang !== '') {
                    $conn->rollback();
                    $daBatDauGiaoDich = false;
                } else {
                    $maTaiKhoan = (int) $_SESSION['tai_khoan_id'];
                    $stmt = $conn->prepare('INSERT INTO DonHang (MaTaiKhoan, TenNguoiNhan, EmailNguoiNhan, SoDienThoai, DiaChi, QuanHuyen, TinhThanh, GhiChu, PhuongThucGiaoHang, PhuongThucThanhToan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param(
                        'isssssssss',
                        $maTaiKhoan,
                        $thongTinDatHang['customer_name'],
                        $thongTinDatHang['email'],
                        $thongTinDatHang['phone'],
                        $thongTinDatHang['address'],
                        $thongTinDatHang['district'],
                        $thongTinDatHang['city'],
                        $thongTinDatHang['delivery_note'],
                        $thongTinDatHang['delivery_method'],
                        $thongTinDatHang['payment_method']
                    );
                    $stmt->execute();
                    $maDonHang = (int) $conn->insert_id;

                    foreach ($chiTietDatHang as $chiTiet) {
                        $stmt = $conn->prepare('INSERT INTO ChiTietDonHang (MaDonHang, MaSP, TenSP, DonGia, SoLuong) VALUES (?, ?, ?, ?, ?)');
                        $stmt->bind_param('isssi', $maDonHang, $chiTiet['MaSP'], $chiTiet['TenSP'], $chiTiet['DonGia'], $chiTiet['SoLuong']);
                        $stmt->execute();

                        $stmt = $conn->prepare('UPDATE SanPham SET SoLuong = SoLuong - ? WHERE MaSP = ? AND SoLuong >= ?');
                        $stmt->bind_param('isi', $chiTiet['SoLuong'], $chiTiet['MaSP'], $chiTiet['SoLuong']);
                        $stmt->execute();
                        if ($stmt->affected_rows !== 1) {
                            $loiDatHang = 'Số lượng sản phẩm vừa thay đổi. Vui lòng tải lại trang và thử lại.';
                            break;
                        }
                    }

                    if ($loiDatHang !== '') {
                        $conn->rollback();
                        $daBatDauGiaoDich = false;
                    } else {
                        $stmt = $conn->prepare('SELECT COALESCE(SUM(DonGia * SoLuong), 0) AS TongTien FROM ChiTietDonHang WHERE MaDonHang = ?');
                        $stmt->bind_param('i', $maDonHang);
                        $stmt->execute();
                        $tongTien = $stmt->get_result()->fetch_assoc()['TongTien'];
                        $stmt = $conn->prepare('UPDATE DonHang SET TongTien = ? WHERE MaDonHang = ?');
                        $stmt->bind_param('si', $tongTien, $maDonHang);
                        $stmt->execute();
                        $conn->commit();
                        $daBatDauGiaoDich = false;

                        $_SESSION['gio_hang'] = [];
                        $_SESSION['don_hang_vua_dat'] = [
                            'ma_hien_thi' => 'DH-' . str_pad((string) $maDonHang, 8, '0', STR_PAD_LEFT),
                            'tong_tien' => $tongTien,
                            'email_da_gui' => false,
                        ];

                        $emailDaGui = false;
                        $loiGuiEmail = '';
                        try {
                            $emailDaGui = guiEmailThongBaoDonHang($conn, $maDonHang, $loiGuiEmail);
                        } catch (mysqli_sql_exception $exception) {
                            $loiGuiEmail = $exception->getMessage();
                        }

                        if ($emailDaGui) {
                            try {
                                $stmt = $conn->prepare("UPDATE DonHang SET TrangThaiEmail = 'da_gui', EmailGuiLuc = CURRENT_TIMESTAMP WHERE MaDonHang = ?");
                                $stmt->bind_param('i', $maDonHang);
                                $stmt->execute();
                            } catch (mysqli_sql_exception $exception) {
                                error_log('Không cập nhật được trạng thái email đơn hàng ' . $maDonHang . ': ' . $exception->getMessage());
                            }
                        } else {
                            error_log('Gửi email đơn hàng ' . $maDonHang . ' thất bại: ' . $loiGuiEmail);
                            try {
                                $stmt = $conn->prepare("UPDATE DonHang SET TrangThaiEmail = 'that_bai' WHERE MaDonHang = ?");
                                $stmt->bind_param('i', $maDonHang);
                                $stmt->execute();
                            } catch (mysqli_sql_exception $exception) {
                                error_log('Không cập nhật được trạng thái email đơn hàng ' . $maDonHang . ': ' . $exception->getMessage());
                            }
                        }

                        $_SESSION['don_hang_vua_dat']['email_da_gui'] = $emailDaGui;
                        header('Location: thanh_toan.php?dat_hang=1');
                        exit;
                    }
                }
            } catch (mysqli_sql_exception $exception) {
                if ($daBatDauGiaoDich) {
                    $conn->rollback();
                }
                error_log('Lưu đơn hàng thất bại: ' . $exception->getMessage());
                $loiDatHang = 'Chưa thể lưu đơn hàng do lỗi hệ thống. Giỏ hàng vẫn được giữ; vui lòng thử lại sau.';
            }
        }
    }
}

$donHangVuaDat = null;
if (isset($_GET['dat_hang']) && $_GET['dat_hang'] === '1' && isset($_SESSION['don_hang_vua_dat'])) {
    $donHangVuaDat = $_SESSION['don_hang_vua_dat'];
    unset($_SESSION['don_hang_vua_dat']);
}

$gioHang = [];
$tongTien = 0;
foreach ($_SESSION['gio_hang'] ?? [] as $id => $quantity) {
    $stmt = $conn->prepare('SELECT MaSP, TenSP, SoLuong, DonGia, HinhAnh FROM SanPham WHERE MaSP = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product || (int) $product['SoLuong'] < 1) {
        continue;
    }
    $product['SoLuongTrongGio'] = min((int) $quantity, (int) $product['SoLuong']);
    $product['ThanhTien'] = $product['SoLuongTrongGio'] * (float) $product['DonGia'];
    $tongTien += $product['ThanhTien'];
    $gioHang[] = $product;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giao hàng và thanh toán | NovaPhone</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink: #1d2b3b; --muted: #6d7b8b; --blue: #164a91; --blue-dark: #102b4c; --line: #e2e8ef; --pale: #f2f6fb; }
        * { letter-spacing: 0; }
        body { min-height: 100vh; display: flex; flex-direction: column; background: #f5f7fa; color: var(--ink); font-family: "Manrope", sans-serif; font-size: 16px; }
        .checkout-main { flex: 1; }
        .checkout-title { color: var(--blue-dark); font-size: 2rem; font-weight: 800; }
        .checkout-steps { display: flex; align-items: center; gap: 12px; color: #788596; font-size: .9rem; }
        .checkout-step { display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .checkout-step-number { width: 28px; height: 28px; display: inline-grid; place-items: center; border: 1px solid #c9d4e0; border-radius: 50%; background: #fff; font-size: .82rem; font-weight: 800; }
        .checkout-step.active { color: var(--blue); font-weight: 800; }
        .checkout-step.active .checkout-step-number { border-color: var(--blue); background: var(--blue); color: #fff; }
        .checkout-rule { width: 36px; height: 1px; background: #cfd8e2; }
        .checkout-panel { border: 1px solid var(--line); border-radius: 8px; background: #fff; }
        .checkout-panel h2 { color: var(--blue-dark); font-size: 1.15rem; font-weight: 800; }
        .checkout-panel .form-control { min-height: 46px; border-color: #d7e0e9; }
        .checkout-panel textarea.form-control { min-height: 96px; }
        .checkout-panel .form-control:focus { border-color: #6a94c8; box-shadow: 0 0 0 .2rem rgba(22, 74, 145, .12); }
        .choice { display: flex; gap: 12px; padding: 14px; border: 1px solid var(--line); border-radius: 6px; cursor: pointer; }
        .choice:has(input:checked) { border-color: var(--blue); background: #f2f6fb; }
        .choice input { margin-top: 4px; accent-color: var(--blue); }
        .choice-title { display: block; font-weight: 750; }
        .choice-note { display: block; margin-top: 2px; color: var(--muted); font-size: .86rem; }
        .order-summary { position: sticky; top: 20px; }
        .order-item + .order-item { border-top: 1px solid var(--line); }
        .order-thumb { width: 58px; height: 58px; object-fit: contain; border-radius: 5px; background: var(--pale); }
        .checkout-footer { background: var(--blue-dark); color: #fff; }
        .checkout-footer a { color: #fff; }
        @media (max-width: 767.98px) { .order-summary { position: static; } }
        @media (max-width: 575.98px) { .checkout-title { font-size: 1.65rem; } .checkout-steps { gap: 6px; font-size: .78rem; } .checkout-rule { width: 16px; } }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="checkout-main container py-4 py-lg-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <p class="text-primary small fw-bold text-uppercase mb-1">Hoàn tất đơn hàng</p>
                <h1 class="checkout-title mb-0">Giao hàng &amp; thanh toán</h1>
            </div>
            <div class="checkout-steps" aria-label="Tiến trình thanh toán">
                <span class="checkout-step"><span class="checkout-step-number">1</span> Giỏ hàng</span>
                <span class="checkout-rule"></span>
                <span class="checkout-step active"><span class="checkout-step-number">2</span> Giao nhận</span>
                <span class="checkout-rule"></span>
                <span class="checkout-step"><span class="checkout-step-number">3</span> Hoàn tất</span>
            </div>
        </div>

        <?php if ($donHangVuaDat !== null): ?>
            <section class="checkout-panel p-4 p-md-5 text-center">
                <p class="text-success fw-bold text-uppercase mb-2">Đặt hàng thành công</p>
                <h2 class="h4">Cảm ơn bạn đã đặt hàng!</h2>
                <?php if (!empty($donHangVuaDat['email_da_gui'])): ?>
                    <p class="text-secondary">Đơn hàng đã được lưu và gửi thông báo tới admin.</p>
                <?php else: ?>
                    <div class="alert alert-warning mt-3">Đơn hàng đã được lưu nhưng email thông báo chưa gửi được. Admin cần kiểm tra cấu hình Gmail.</div>
                <?php endif; ?>
                <div class="my-4">
                    <p class="mb-2"><strong>Mã đơn hàng:</strong> <?php echo e($donHangVuaDat['ma_hien_thi']); ?></p>
                    <p class="mb-0"><strong>Tổng tiền:</strong> <?php echo number_format((float) $donHangVuaDat['tong_tien']); ?> đ</p>
                </div>
                <a class="btn btn-primary" href="banhang.php">Tiếp tục mua sắm</a>
            </section>
        <?php elseif (empty($gioHang)): ?>
            <section class="checkout-panel p-4 p-md-5 text-center">
                <h2 class="h4">Giỏ hàng đang trống</h2>
                <p class="text-secondary">Thêm sản phẩm vào giỏ trước khi tiếp tục.</p>
                <a class="btn btn-primary" href="banhang.php">Quay lại cửa hàng</a>
            </section>
        <?php else: ?>
            <?php if ($loiDatHang !== ''): ?>
                <div class="alert alert-danger" role="alert"><?php echo e($loiDatHang); ?></div>
            <?php endif; ?>
            <form class="row g-4" id="checkoutForm" method="POST" action="thanh_toan.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                <div class="col-12 col-lg-7">
                    <section class="checkout-panel p-3 p-md-4 mb-4">
                        <h2 class="mb-3">Thông tin người nhận</h2>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="customerName">Họ và tên</label>
                                <input class="form-control" id="customerName" name="customer_name" maxlength="100" value="<?php echo e($thongTinDatHang['customer_name']); ?>" autocomplete="name" placeholder="Tên người nhận" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="customerEmail">Email</label>
                                <input class="form-control" type="email" id="customerEmail" name="email" maxlength="191" value="<?php echo e($thongTinDatHang['email']); ?>" autocomplete="email" placeholder="ten@example.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="customerPhone">Số điện thoại</label>
                                <input class="form-control" type="tel" id="customerPhone" name="phone" maxlength="20" value="<?php echo e($thongTinDatHang['phone']); ?>" autocomplete="tel" placeholder="09xx xxx xxx" required>
                            </div>
                        </div>
                    </section>

                    <section class="checkout-panel p-3 p-md-4 mb-4">
                        <h2 class="mb-3">Địa chỉ giao hàng</h2>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="streetAddress">Địa chỉ</label>
                                <input class="form-control" id="streetAddress" name="address" maxlength="255" value="<?php echo e($thongTinDatHang['address']); ?>" autocomplete="street-address" placeholder="Số nhà, tên đường" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="city">Tỉnh / thành phố</label>
                                <input class="form-control" id="city" name="city" maxlength="100" value="<?php echo e($thongTinDatHang['city']); ?>" autocomplete="address-level1" placeholder="Chọn tỉnh / thành phố" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="district">Quận / huyện</label>
                                <input class="form-control" id="district" name="district" maxlength="100" value="<?php echo e($thongTinDatHang['district']); ?>" autocomplete="address-level2" placeholder="Chọn quận / huyện" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="deliveryNote">Ghi chú giao hàng <span class="text-secondary fw-normal">(không bắt buộc)</span></label>
                                <textarea class="form-control" id="deliveryNote" name="delivery_note" rows="2" maxlength="2000" placeholder="Ví dụ: giao trong giờ hành chính"><?php echo e($thongTinDatHang['delivery_note']); ?></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="checkout-panel p-3 p-md-4 mb-4">
                        <h2 class="mb-3">Phương thức giao hàng</h2>
                        <label class="choice w-100">
                            <input type="radio" name="delivery_method" value="home" checked>
                            <span><span class="choice-title">Giao hàng tận nơi</span><span class="choice-note">Phí giao hàng sẽ được xác nhận sau.</span></span>
                        </label>
                    </section>

                    <section class="checkout-panel p-3 p-md-4">
                        <h2 class="mb-3">Phương thức thanh toán</h2>
                        <div class="d-grid gap-2">
                            <label class="choice">
                                <input type="radio" name="payment_method" value="cod" <?php echo $thongTinDatHang['payment_method'] === 'cod' ? 'checked' : ''; ?>>
                                <span><span class="choice-title">Thanh toán khi nhận hàng</span><span class="choice-note">COD</span></span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="payment_method" value="bank" <?php echo $thongTinDatHang['payment_method'] === 'bank' ? 'checked' : ''; ?>>
                                <span><span class="choice-title">Chuyển khoản ngân hàng</span><span class="choice-note">Phương thức xem trước, chưa kết nối.</span></span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="payment_method" value="wallet" <?php echo $thongTinDatHang['payment_method'] === 'wallet' ? 'checked' : ''; ?>>
                                <span><span class="choice-title">Ví điện tử</span><span class="choice-note">Phương thức xem trước, chưa kết nối.</span></span>
                            </label>
                        </div>
                    </section>
                </div>

                <div class="col-12 col-lg-5">
                    <aside class="checkout-panel order-summary p-3 p-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="mb-0">Đơn hàng</h2>
                            <a class="small fw-bold text-decoration-none" href="gio_hang.php">Sửa giỏ hàng</a>
                        </div>
                        <div class="mb-3">
                            <?php foreach ($gioHang as $product): ?>
                                <div class="order-item py-3 d-flex align-items-center gap-3">
                                    <?php if (!empty($product['HinhAnh'])): ?>
                                        <img class="order-thumb" src="<?php echo e($product['HinhAnh']); ?>" alt="">
                                    <?php else: ?>
                                        <div class="order-thumb d-grid place-items-center"></div>
                                    <?php endif; ?>
                                    <div class="flex-grow-1">
                                        <strong class="d-block"><?php echo e($product['TenSP']); ?></strong>
                                        <small class="text-secondary">Số lượng: <?php echo (int) $product['SoLuongTrongGio']; ?></small>
                                    </div>
                                    <span class="fw-semibold text-nowrap"><?php echo number_format($product['ThanhTien']); ?> đ</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex justify-content-between mb-2"><span>Tạm tính</span><span><?php echo number_format($tongTien); ?> đ</span></div>
                        <div class="d-flex justify-content-between mb-3"><span>Phí giao hàng</span><span class="text-secondary">Xác nhận sau</span></div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong class="fs-5">Tổng tạm tính</strong>
                            <strong class="fs-5 text-primary"><?php echo number_format($tongTien); ?> đ</strong>
                        </div>
                        <button class="btn btn-primary btn-lg w-100" type="submit">Xác nhận đặt hàng</button>
                        <p class="small text-secondary mt-3 mb-0">Đơn hàng sẽ được lưu sau khi bạn xác nhận.</p>
                    </aside>
                </div>
            </form>
        <?php endif; ?>
    </main>
    <footer class="checkout-footer mt-4 py-4">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>NovaPhone | Điện thoại chính hãng</span>
            <span>Hỗ trợ: <a href="mailto:trungtt.25ite@vku.udn.vn">trungtt.25ite@vku.udn.vn</a></span>
        </div>
    </footer>
</body>
</html>