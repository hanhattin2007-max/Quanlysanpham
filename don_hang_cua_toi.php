<?php
require_once 'ham_dung_chung.php';
yeuCauDangNhap();

$donHangCuaToi = [];
$loiTaiDuLieu = false;
$cacTrangThai = [
    'moi' => ['Đơn hàng mới', 'Đơn hàng đã được gửi đến cửa hàng.', 'primary'],
    'da_xac_nhan' => ['Đã xác nhận đơn hàng', 'Cửa hàng đã xác nhận và đang chuẩn bị đơn hàng.', 'info'],
    'dang_van_chuyen' => ['Đang vận chuyển', 'Đơn hàng đang được vận chuyển đến bạn.', 'warning'],
    'da_giao' => ['Đã giao thành công', 'Đơn hàng đã được giao thành công.', 'success'],
    'khong_xac_nhan' => ['Không xác nhận đơn hàng', 'Cửa hàng không xác nhận đơn hàng này.', 'danger'],
    'da_huy' => ['Đã hủy', 'Đơn hàng đã bị hủy.', 'secondary'],
];

try {
    $maTaiKhoan = (int) $_SESSION['tai_khoan_id'];
    $stmt = $conn->prepare(
        "SELECT dh.MaDonHang, dh.NgayDat, dh.TongTien, dh.TrangThai,
            COALESCE(
                (SELECT GROUP_CONCAT(CONCAT(ct.TenSP, ' × ', ct.SoLuong) ORDER BY ct.MaChiTiet SEPARATOR ', ')
                 FROM ChiTietDonHang ct
                 WHERE ct.MaDonHang = dh.MaDonHang),
                'Không có sản phẩm'
            ) AS SanPham
        FROM DonHang dh
        WHERE dh.MaTaiKhoan = ?
        ORDER BY dh.NgayDat DESC, dh.MaDonHang DESC"
    );
    $stmt->bind_param('i', $maTaiKhoan);
    $stmt->execute();
    $donHangCuaToi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    error_log('Lỗi tải đơn hàng của người dùng: ' . $exception->getMessage());
    $loiTaiDuLieu = true;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đơn hàng của tôi | iPhone House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink:#202124; --muted:#687789; --orange:#f56820; --line:#e5e9f1; }
        body { background:#f5f7fb; color:var(--ink); }
        .order-main { min-height:calc(100vh - 76px); padding:40px 0 64px; }
        .order-head { padding:24px; border:1px solid #dce4f4; border-radius:16px; background:linear-gradient(115deg,#eef5ff,#f8efff); }
        .order-head h1 { font-weight:800; letter-spacing:-.03em; }
        .order-card { padding:22px; border:1px solid var(--line); border-radius:16px; background:#fff; box-shadow:0 8px 24px #31406d0d; }
        .order-code { color:var(--orange); font-weight:800; }
        .order-status { display:inline-flex; padding:6px 10px; border-radius:999px; font-size:.78rem; font-weight:800; }
        .timeline { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:0; margin:24px 0 8px; }
        .timeline-step { position:relative; padding-top:30px; color:#8a9099; font-size:.78rem; font-weight:700; text-align:center; }
        .timeline-step::before { content:""; position:absolute; top:11px; left:50%; width:100%; height:3px; background:#e3e6ea; }
        .timeline-step:first-child::before { left:50%; width:50%; }
        .timeline-step:last-child::before { width:50%; }
        .timeline-step::after { content:""; position:absolute; top:3px; left:calc(50% - 10px); width:20px; height:20px; border:4px solid #fff; border-radius:50%; background:#d1d5db; box-shadow:0 0 0 1px #d1d5db; }
        .timeline-step.done { color:#202124; }
        .timeline-step.done::before, .timeline-step.done::after { background:#f56820; }
        .timeline-step.done::after { box-shadow:0 0 0 1px #f56820; }
        .timeline-step.current { color:#f56820; }
        .timeline-step.current::after { background:#fff; box-shadow:0 0 0 3px #f56820; }
        .timeline-step.cancelled { color:#9ca3af; }
        @media (max-width:575.98px) {
            .order-main { padding:20px 0 42px; }
            .order-head, .order-card { padding:18px; border-radius:14px; }
            .timeline { grid-template-columns:1fr; gap:14px; margin-top:20px; }
            .timeline-step { padding:2px 0 2px 34px; text-align:left; }
            .timeline-step::before { top:0; left:9px; width:3px; height:100%; }
            .timeline-step:first-child::before, .timeline-step:last-child::before { left:9px; width:3px; }
            .timeline-step::after { top:0; left:0; }
        }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="order-main">
        <div class="container">
            <div class="order-head mb-4">
                <h1 class="h2 mb-2">Đơn hàng của tôi</h1>
                <p class="text-secondary mb-0">Theo dõi trạng thái đơn hàng theo từng bước xử lý của cửa hàng.</p>
            </div>
            <?php if ($loiTaiDuLieu): ?>
                <div class="alert alert-danger">Không thể tải đơn hàng. Vui lòng thử lại sau.</div>
            <?php elseif (!$donHangCuaToi): ?>
                <div class="order-card text-center">
                    <p class="text-secondary mb-3">Bạn chưa có đơn hàng nào.</p>
                    <a class="btn btn-primary" href="banhang.php">Mua sắm ngay</a>
                </div>
            <?php else: ?>
                <?php foreach ($donHangCuaToi as $donHang): ?>
                    <?php
                    $trangThai = $cacTrangThai[$donHang['TrangThai']] ?? ['Không xác định', 'Chưa có thông tin trạng thái.', 'secondary'];
                    $thuTu = ['moi' => 0, 'da_xac_nhan' => 1, 'dang_van_chuyen' => 2, 'da_giao' => 3];
                    $buocHienTai = $thuTu[$donHang['TrangThai']] ?? -1;
                    $maDonHienThi = 'DH-' . str_pad((string) $donHang['MaDonHang'], 8, '0', STR_PAD_LEFT);
                    ?>
                    <article class="order-card mb-3">
                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                            <div>
                                <span class="order-code"><?php echo e($maDonHienThi); ?></span>
                                <p class="text-secondary small mb-1">Đặt lúc <?php echo e(date('d/m/Y H:i', strtotime($donHang['NgayDat']))); ?></p>
                                <p class="mb-0"><?php echo e($donHang['SanPham']); ?></p>
                            </div>
                            <div class="text-sm-end">
                                <span class="order-status text-bg-<?php echo e($trangThai[2]); ?>"><?php echo e($trangThai[0]); ?></span>
                                <p class="fw-bold mt-2 mb-0"><?php echo number_format((float) $donHang['TongTien']); ?> đ</p>
                            </div>
                        </div>
                        <?php if (in_array($donHang['TrangThai'], ['da_huy', 'khong_xac_nhan'], true)): ?>
                            <div class="alert <?php echo $donHang['TrangThai'] === 'khong_xac_nhan' ? 'alert-danger' : 'alert-secondary'; ?> mt-3 mb-0">
                                <?php echo e($trangThai[1]); ?>
                            </div>
                        <?php else: ?>
                            <div class="timeline" aria-label="Tiến trình đơn hàng">
                                <?php
                                $cacBuoc = [
                                    'Đơn hàng mới',
                                    'Đã xác nhận đơn hàng',
                                    'Đang vận chuyển',
                                    'Đã giao thành công',
                                ];
                                foreach ($cacBuoc as $index => $tenBuoc):
                                    $lop = $index < $buocHienTai ? 'done' : ($index === $buocHienTai ? 'current' : '');
                                ?>
                                    <div class="timeline-step <?php echo e($lop); ?>"><?php echo e($tenBuoc); ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <p class="text-secondary small mt-3 mb-0"><?php echo e($trangThai[1]); ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
