<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$cacTab = [
    'xac_nhan' => 'Xác nhận đơn hàng',
    'van_chuyen' => 'Đang vận chuyển',
    'da_giao' => 'Đã giao thành công',
    'khong_xac_nhan' => 'Không xác nhận đơn hàng',
];
$tabHienTai = $_GET['tab'] ?? 'xac_nhan';
if (!is_string($tabHienTai) || !array_key_exists($tabHienTai, $cacTab)) {
    $tabHienTai = 'xac_nhan';
}

$thongBao = $_SESSION['thongbao_don_hang'] ?? '';
$loiCapNhat = $_SESSION['loi_don_hang'] ?? '';
unset($_SESSION['thongbao_don_hang'], $_SESSION['loi_don_hang']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maDonHang = filter_var($_POST['ma_don_hang'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['action'] ?? '';
    $cacChuyenTrangThai = [
        'xac_nhan' => ['moi', 'da_xac_nhan', 'xac_nhan'],
        'van_chuyen' => ['da_xac_nhan', 'dang_van_chuyen', 'van_chuyen'],
        'giao' => ['dang_van_chuyen', 'da_giao', 'da_giao'],
        'khong_xac_nhan' => ['moi', 'khong_xac_nhan', 'khong_xac_nhan'],
    ];

    if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
        $loiCapNhat = 'Phiên cập nhật không hợp lệ. Vui lòng tải lại trang.';
    } elseif ($maDonHang === false || !is_string($action) || !isset($cacChuyenTrangThai[$action])) {
        $loiCapNhat = 'Thông tin đơn hàng không hợp lệ.';
    } else {
        [$trangThaiHienTai, $trangThaiMoi, $tabSauCapNhat] = $cacChuyenTrangThai[$action];
        try {
            $stmt = $conn->prepare('UPDATE DonHang SET TrangThai = ? WHERE MaDonHang = ? AND TrangThai = ?');
            $stmt->bind_param('sis', $trangThaiMoi, $maDonHang, $trangThaiHienTai);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                $_SESSION['thongbao_don_hang'] = 'Đã cập nhật trạng thái đơn hàng DH-' . str_pad((string) $maDonHang, 8, '0', STR_PAD_LEFT) . '.';
            } else {
                $_SESSION['loi_don_hang'] = 'Đơn hàng đã thay đổi trạng thái hoặc không còn tồn tại.';
            }
        } catch (mysqli_sql_exception $exception) {
            error_log('Lỗi cập nhật trạng thái đơn hàng: ' . $exception->getMessage());
            $_SESSION['loi_don_hang'] = 'Không thể cập nhật trạng thái đơn hàng.';
        }

        header('Location: quan_ly_don_hang.php?tab=' . $tabSauCapNhat);
        exit;
    }
}

$soLuongTheoTab = [
    'xac_nhan' => 0,
    'van_chuyen' => 0,
    'da_giao' => 0,
    'khong_xac_nhan' => 0,
];
$donHang = [];
$loiTaiDuLieu = false;

try {
    $result = $conn->query(
        "SELECT
            COALESCE(SUM(CASE WHEN TrangThai IN ('moi', 'da_xac_nhan') THEN 1 ELSE 0 END), 0) AS XacNhan,
            COALESCE(SUM(CASE WHEN TrangThai = 'dang_van_chuyen' THEN 1 ELSE 0 END), 0) AS VanChuyen,
            COALESCE(SUM(CASE WHEN TrangThai = 'da_giao' THEN 1 ELSE 0 END), 0) AS DaGiao,
            COALESCE(SUM(CASE WHEN TrangThai = 'khong_xac_nhan' THEN 1 ELSE 0 END), 0) AS KhongXacNhan
        FROM DonHang"
    );
    $dem = $result->fetch_assoc();
    $soLuongTheoTab['xac_nhan'] = (int) $dem['XacNhan'];
    $soLuongTheoTab['van_chuyen'] = (int) $dem['VanChuyen'];
    $soLuongTheoTab['da_giao'] = (int) $dem['DaGiao'];
    $soLuongTheoTab['khong_xac_nhan'] = (int) $dem['KhongXacNhan'];

    if ($tabHienTai === 'xac_nhan') {
        $stmt = $conn->prepare(
            "SELECT dh.MaDonHang, dh.MaTaiKhoan, dh.TenNguoiNhan, dh.EmailNguoiNhan,
                dh.SoDienThoai, dh.DiaChi, dh.QuanHuyen, dh.TinhThanh, dh.GhiChu,
                dh.TongTien, dh.TrangThai, dh.NgayDat,
                COALESCE(
                    (SELECT GROUP_CONCAT(CONCAT(ct.TenSP, ' × ', ct.SoLuong) ORDER BY ct.MaChiTiet SEPARATOR ', ')
                     FROM ChiTietDonHang ct
                     WHERE ct.MaDonHang = dh.MaDonHang),
                    'Không có sản phẩm'
                ) AS SanPham
            FROM DonHang dh
            WHERE dh.TrangThai IN ('moi', 'da_xac_nhan')
            ORDER BY dh.NgayDat DESC, dh.MaDonHang DESC"
        );
    } else {
        $trangThaiTruyVan = [
            'van_chuyen' => 'dang_van_chuyen',
            'da_giao' => 'da_giao',
            'khong_xac_nhan' => 'khong_xac_nhan',
        ][$tabHienTai];
        $stmt = $conn->prepare(
            "SELECT dh.MaDonHang, dh.MaTaiKhoan, dh.TenNguoiNhan, dh.EmailNguoiNhan,
                dh.SoDienThoai, dh.DiaChi, dh.QuanHuyen, dh.TinhThanh, dh.GhiChu,
                dh.TongTien, dh.TrangThai, dh.NgayDat,
                COALESCE(
                    (SELECT GROUP_CONCAT(CONCAT(ct.TenSP, ' × ', ct.SoLuong) ORDER BY ct.MaChiTiet SEPARATOR ', ')
                     FROM ChiTietDonHang ct
                     WHERE ct.MaDonHang = dh.MaDonHang),
                    'Không có sản phẩm'
                ) AS SanPham
            FROM DonHang dh
            WHERE dh.TrangThai = ?
            ORDER BY dh.NgayDat DESC, dh.MaDonHang DESC"
        );
        $stmt->bind_param('s', $trangThaiTruyVan);
    }

    $stmt->execute();
    $donHang = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    error_log('Lỗi tải trang quản lý đơn hàng: ' . $exception->getMessage());
    $loiTaiDuLieu = true;
}

$tenTrangThai = [
    'moi' => ['Chờ xác nhận', 'primary'],
    'da_xac_nhan' => ['Đã xác nhận', 'info'],
    'dang_van_chuyen' => ['Đang vận chuyển', 'warning'],
    'da_giao' => ['Đã giao thành công', 'success'],
    'khong_xac_nhan' => ['Không xác nhận đơn hàng', 'danger'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý đơn hàng | iPhone House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink:#202124; --muted:#687789; --orange:#f56820; --line:#e5e9f1; }
        body { background:#f5f7fb; color:var(--ink); }
        .order-main { min-height:calc(100vh - 76px); padding:38px 0 64px; }
        .order-heading { padding:24px; border:1px solid #dce4f4; border-radius:16px; background:linear-gradient(115deg,#eef5ff,#f8efff); }
        .order-heading h1 { font-weight:800; letter-spacing:-.03em; }
        .order-tabs { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin:22px 0; }
        .order-tab { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:15px 17px; border:1px solid var(--line); border-radius:12px; background:#fff; color:#525c6b; font-weight:800; text-decoration:none; box-shadow:0 6px 18px #31406d0a; }
        .order-tab:hover { color:var(--orange); }
        .order-tab.active { border-color:var(--orange); background:#fff7f2; color:var(--orange); }
        .order-count { min-width:30px; padding:4px 8px; border-radius:999px; background:#eef1f5; color:#606a78; font-size:.78rem; text-align:center; }
        .order-tab.active .order-count { background:var(--orange); color:#fff; }
        .order-card { padding:22px; border:1px solid var(--line); border-radius:16px; background:#fff; box-shadow:0 8px 24px #31406d0d; }
        .order-code { color:var(--orange); font-weight:800; }
        .order-label { color:var(--muted); font-size:.78rem; font-weight:700; }
        .order-info { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px 18px; }
        .order-products { padding:12px 14px; border-radius:10px; background:#f7f9fc; }
        .order-action { min-width:190px; }
        @media (max-width:575.98px) {
            .order-main { padding:20px 0 42px; }
            .order-heading, .order-card { padding:18px; border-radius:14px; }
            .order-tabs { grid-template-columns:1fr; gap:8px; }
            .order-info { grid-template-columns:1fr; }
            .order-action { width:100%; }
        }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="order-main">
        <div class="container">
            <div class="order-heading">
                <h1 class="h2 mb-2">Quản lý đơn hàng</h1>
                <p class="text-secondary mb-0">Cập nhật đơn hàng theo từng bước: xác nhận, vận chuyển và giao thành công.</p>
            </div>

            <?php if ($thongBao !== ''): ?>
                <div class="alert alert-success mt-3" role="status"><?php echo e($thongBao); ?></div>
            <?php elseif ($loiCapNhat !== ''): ?>
                <div class="alert alert-danger mt-3" role="alert"><?php echo e($loiCapNhat); ?></div>
            <?php endif; ?>

            <nav class="order-tabs" aria-label="Trạng thái đơn hàng">
                <?php foreach ($cacTab as $maTab => $tenTab): ?>
                    <a class="order-tab <?php echo $tabHienTai === $maTab ? 'active' : ''; ?>" href="quan_ly_don_hang.php?tab=<?php echo e($maTab); ?>">
                        <span><?php echo e($tenTab); ?></span>
                        <span class="order-count"><?php echo (int) $soLuongTheoTab[$maTab]; ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ($loiTaiDuLieu): ?>
                <div class="alert alert-danger">Không thể tải danh sách đơn hàng. Vui lòng thử lại sau.</div>
            <?php elseif (!$donHang): ?>
                <div class="order-card text-center">
                    <p class="text-secondary mb-0">Không có đơn hàng nào trong mục này.</p>
                </div>
            <?php else: ?>
                <?php foreach ($donHang as $don): ?>
                    <?php
                    $maDonHienThi = 'DH-' . str_pad((string) $don['MaDonHang'], 8, '0', STR_PAD_LEFT);
                    $trangThai = $tenTrangThai[$don['TrangThai']] ?? ['Không xác định', 'secondary'];
                    ?>
                    <article class="order-card mb-3">
                        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                    <span class="order-code"><?php echo e($maDonHienThi); ?></span>
                                    <span class="badge text-bg-<?php echo e($trangThai[1]); ?>"><?php echo e($trangThai[0]); ?></span>
                                    <span class="text-secondary small">Đặt lúc <?php echo e(date('d/m/Y H:i', strtotime($don['NgayDat']))); ?></span>
                                </div>
                                <div class="order-info mb-3">
                                    <div><span class="order-label d-block">Khách hàng</span><strong><?php echo e($don['TenNguoiNhan']); ?></strong></div>
                                    <div><span class="order-label d-block">Điện thoại</span><strong><?php echo e($don['SoDienThoai']); ?></strong></div>
                                    <div><span class="order-label d-block">Email</span><strong><?php echo e($don['EmailNguoiNhan']); ?></strong></div>
                                    <div><span class="order-label d-block">Tổng tiền</span><strong class="text-danger"><?php echo number_format((float) $don['TongTien']); ?> đ</strong></div>
                                </div>
                                <div class="mb-3">
                                    <span class="order-label d-block">Địa chỉ giao hàng</span>
                                    <?php echo e($don['DiaChi'] . ', ' . $don['QuanHuyen'] . ', ' . $don['TinhThanh']); ?>
                                </div>
                                <div class="order-products">
                                    <span class="order-label d-block">Sản phẩm</span>
                                    <?php echo e($don['SanPham']); ?>
                                </div>
                            </div>
                            <div class="d-flex align-items-start">
                                <?php if ($don['TrangThai'] === 'moi'): ?>
                                    <div class="d-flex flex-column gap-2">
                                        <form method="POST" action="quan_ly_don_hang.php?tab=xac_nhan">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                            <input type="hidden" name="ma_don_hang" value="<?php echo (int) $don['MaDonHang']; ?>">
                                            <input type="hidden" name="action" value="xac_nhan">
                                            <button class="btn btn-primary order-action" type="submit">Xác nhận đơn hàng</button>
                                        </form>
                                        <form method="POST" action="quan_ly_don_hang.php?tab=xac_nhan" onsubmit="return confirm('Bạn có chắc chắn không xác nhận đơn hàng này?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                            <input type="hidden" name="ma_don_hang" value="<?php echo (int) $don['MaDonHang']; ?>">
                                            <input type="hidden" name="action" value="khong_xac_nhan">
                                            <button class="btn btn-outline-danger order-action" type="submit">Không xác nhận đơn hàng</button>
                                        </form>
                                    </div>
                                <?php elseif ($don['TrangThai'] === 'da_xac_nhan'): ?>
                                    <form method="POST" action="quan_ly_don_hang.php?tab=xac_nhan">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                        <input type="hidden" name="ma_don_hang" value="<?php echo (int) $don['MaDonHang']; ?>">
                                        <input type="hidden" name="action" value="van_chuyen">
                                        <button class="btn btn-warning order-action" type="submit">Chuyển sang vận chuyển</button>
                                    </form>
                                <?php elseif ($don['TrangThai'] === 'dang_van_chuyen'): ?>
                                    <form method="POST" action="quan_ly_don_hang.php?tab=van_chuyen">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                        <input type="hidden" name="ma_don_hang" value="<?php echo (int) $don['MaDonHang']; ?>">
                                        <input type="hidden" name="action" value="giao">
                                        <button class="btn btn-success order-action" type="submit">Xác nhận đã giao</button>
                                    </form>
                                <?php elseif ($don['TrangThai'] === 'khong_xac_nhan'): ?>
                                    <span class="badge text-bg-danger p-2">Không xác nhận</span>
                                <?php else: ?>
                                    <span class="badge text-bg-success p-2">Hoàn tất</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
