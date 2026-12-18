<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$loiCapNhatTrangThai = '';
$thongBaoCapNhatTrangThai = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maDonHang = filter_var($_POST['ma_don_hang'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $trangThaiMoi = $_POST['trang_thai'] ?? '';
    $cacTrangThaiHopLe = ['moi', 'da_xac_nhan', 'dang_van_chuyen', 'da_giao', 'khong_xac_nhan', 'da_huy'];

    if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
        $loiCapNhatTrangThai = 'Phiên cập nhật không hợp lệ. Vui lòng tải lại trang.';
    } elseif ($maDonHang === false || !in_array($trangThaiMoi, $cacTrangThaiHopLe, true)) {
        $loiCapNhatTrangThai = 'Thông tin cập nhật đơn hàng không hợp lệ.';
    } else {
        try {
            $stmt = $conn->prepare('UPDATE DonHang SET TrangThai = ? WHERE MaDonHang = ?');
            $stmt->bind_param('si', $trangThaiMoi, $maDonHang);
            $stmt->execute();
            if ($stmt->affected_rows === 1) {
                $thongBaoCapNhatTrangThai = 'Đã cập nhật trạng thái đơn hàng DH-' . str_pad((string) $maDonHang, 8, '0', STR_PAD_LEFT) . '.';
            } elseif ($stmt->affected_rows === 0) {
                $loiCapNhatTrangThai = 'Đơn hàng không tồn tại hoặc trạng thái không thay đổi.';
            }
        } catch (mysqli_sql_exception $exception) {
            error_log('Lỗi cập nhật trạng thái đơn hàng: ' . $exception->getMessage());
            $loiCapNhatTrangThai = 'Không thể cập nhật trạng thái đơn hàng.';
        }
    }
}

$ngayDauThang = date('Y-m-01 00:00:00');
$ngayDauThangKeTiep = date('Y-m-01 00:00:00', strtotime('first day of next month'));
$ngayBatDauBieuDo = date('Y-m-d 00:00:00', strtotime('-6 days'));
$ngayKetThucBieuDo = date('Y-m-d 00:00:00', strtotime('+1 day'));
$ngayTrongTuan = [];
for ($offset = 6; $offset >= 0; $offset--) {
    $ngay = date('Y-m-d', strtotime('-' . $offset . ' days'));
    $ngayTrongTuan[] = [
        'ngay' => $ngay,
        'nhan' => date('d/m', strtotime($ngay)),
        'doanh_so' => 0.0,
    ];
}

$doanhSoChuaHuy = null;
$doanhSoThang = null;
$soDonMoi = null;
$donHangGanDay = [];
$loiTaiDuLieu = false;

try {
    $stmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN TrangThai = 'da_giao' THEN TongTien ELSE 0 END), 0) AS DoanhSoDaGiao,
            COALESCE(SUM(CASE WHEN TrangThai = 'da_giao' AND NgayDat >= ? AND NgayDat < ? THEN TongTien ELSE 0 END), 0) AS DoanhSoThang,
            COALESCE(SUM(CASE WHEN TrangThai = 'moi' THEN 1 ELSE 0 END), 0) AS SoDonMoi
        FROM DonHang"
    );
    $stmt->bind_param('ss', $ngayDauThang, $ngayDauThangKeTiep);
    $stmt->execute();
    $chiSo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $doanhSoChuaHuy = (float) $chiSo['DoanhSoDaGiao'];
    $doanhSoThang = (float) $chiSo['DoanhSoThang'];
    $soDonMoi = (int) $chiSo['SoDonMoi'];

    $stmt = $conn->prepare(
        "SELECT DATE(NgayDat) AS Ngay, COALESCE(SUM(TongTien), 0) AS DoanhSo
        FROM DonHang
        WHERE TrangThai = 'da_giao' AND NgayDat >= ? AND NgayDat < ?
        GROUP BY DATE(NgayDat)"
    );
    $stmt->bind_param('ss', $ngayBatDauBieuDo, $ngayKetThucBieuDo);
    $stmt->execute();
    $doanhSoTheoNgay = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $dong) {
        $doanhSoTheoNgay[$dong['Ngay']] = (float) $dong['DoanhSo'];
    }
    $stmt->close();

    foreach ($ngayTrongTuan as &$ngay) {
        $ngay['doanh_so'] = $doanhSoTheoNgay[$ngay['ngay']] ?? 0.0;
    }
    unset($ngay);

    $result = $conn->query(
        "SELECT dh.MaDonHang, dh.NgayDat, dh.TongTien, dh.TrangThai,
            COALESCE(
                (SELECT GROUP_CONCAT(CONCAT(ct.TenSP, ' × ', ct.SoLuong) ORDER BY ct.MaChiTiet SEPARATOR ', ')
                 FROM ChiTietDonHang ct
                 WHERE ct.MaDonHang = dh.MaDonHang),
                'Không có sản phẩm'
            ) AS SanPham
        FROM DonHang dh
        ORDER BY dh.NgayDat DESC, dh.MaDonHang DESC
        LIMIT 10"
    );
    $donHangGanDay = $result->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    error_log('Lỗi tải dữ liệu trang doanh số: ' . $exception->getMessage());
    $loiTaiDuLieu = true;
}

$doanhSoBieuDoMax = max(array_column($ngayTrongTuan, 'doanh_so'));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Doanh số bán hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink: #1d2c3d; --muted: #718096; --blue: #2058a4; --line: #e4e9ef; --surface: #fff; }
        body { background: #f3f6fb; color: var(--ink); }
        .navbar { position: sticky; top: 0; z-index: 1020; background: rgba(255,255,255,.96) !important; box-shadow: 0 4px 18px #102b4c0a; backdrop-filter: blur(12px); }
        .navbar > .container { min-height: 68px; gap: 12px; }
        .navbar-brand { margin-right: auto; }
        .navbar-brand > span:first-child { border-radius: 12px !important; background: linear-gradient(145deg, #2875d2, #164a91) !important; box-shadow: 0 5px 12px #164a9133; }
        .navbar .nav-link { padding: .45rem .7rem; border-radius: 8px; color: #53647a; font-size: .9rem; font-weight: 650; transition: background .16s ease, color .16s ease; }
        .navbar .nav-link:hover { background: #edf4fb; color: var(--blue); }
        .navbar .btn { border-radius: 8px; font-weight: 650; }
        .dashboard { max-width: 1240px; }
        .dashboard-heading { padding: 1.35rem 1.5rem; border: 1px solid #dfeaf7; border-radius: 16px; background: linear-gradient(115deg, #fff 0%, #f5f9ff 72%, #eaf3ff 100%); box-shadow: 0 6px 22px #102b4c08; }
        .dashboard-kicker { color: var(--blue); font-size: .74rem; font-weight: 800; letter-spacing: .12em; }
        .dashboard-heading h1 { color: #142f51; font-weight: 800; letter-spacing: -.035em; }
        .dashboard-heading .btn { padding: .65rem 1rem; border-radius: 9px; font-weight: 700; box-shadow: 0 5px 14px #2058a426; }
        .metric { position: relative; min-height: 142px; padding: 1.15rem 1.2rem !important; overflow: hidden; border: 1px solid var(--line); border-top: 3px solid var(--metric-color); border-radius: 14px !important; background: var(--surface); box-shadow: 0 6px 20px #102b4c08; transition: transform .18s ease, box-shadow .18s ease; }
        .metric:hover { transform: translateY(-2px); box-shadow: 0 10px 24px #102b4c12; }
        .metric-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .metric-label { color: var(--muted); font-size: .84rem; font-weight: 650; }
        .metric-icon { width: 38px; height: 38px; display: inline-grid; place-items: center; flex: 0 0 auto; border-radius: 12px; background: color-mix(in srgb, var(--metric-color) 11%, white); color: var(--metric-color); font-size: 1.15rem; font-weight: 800; }
        .metric-value { margin-top: .5rem; color: #172f4d; font-size: clamp(1.35rem, 2.3vw, 1.8rem); font-weight: 800; letter-spacing: -.035em; line-height: 1.2; }
        .metric small { color: var(--muted) !important; font-size: .76rem; }
        .panel { overflow: hidden; border: 1px solid var(--line); border-radius: 15px !important; background: var(--surface); box-shadow: 0 6px 22px #102b4c08; }
        .panel h2 { color: #193653; font-weight: 750; letter-spacing: -.015em; }
        .panel-head { padding-bottom: .85rem; border-bottom: 1px solid #edf1f6; }
        .sales-chart { height: 190px; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; align-items: end; padding: 8px 8px 0; }
        .sales-day { height: 100%; display: flex; flex-direction: column; justify-content: end; align-items: center; gap: 8px; color: var(--muted); font-size: .76rem; font-weight: 600; }
        .sales-bar-track { width: min(100%, 42px); height: 150px; display: flex; align-items: end; background: linear-gradient(180deg, #f1f5fa, #eaf0f7); border-radius: 8px 8px 3px 3px; overflow: hidden; }
        .sales-bar { width: 100%; min-height: 2px; background: linear-gradient(180deg, #4d94ed, #2058a4); border-radius: 8px 8px 3px 3px; transition: height .25s ease; }
        .table { --bs-table-hover-bg: #f7faff; }
        .table thead th { padding-top: .85rem; padding-bottom: .85rem; background: #f7f9fc; color: var(--muted); font-size: .72rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; white-space: nowrap; }
        .table tbody td { padding-top: .75rem; padding-bottom: .75rem; border-color: #edf1f6; font-size: .84rem; }
        .table tbody tr:last-child td { border-bottom: 0; }
        .table .badge { padding: .42em .72em; border-radius: 999px; font-size: .72rem; font-weight: 700; }
        @media (max-width: 767.98px) {
            .navbar > .container { padding-top: .55rem; padding-bottom: .55rem; }
            .dashboard-heading { padding: 1.1rem; }
            .dashboard-heading .btn { width: 100%; }
            .metric { min-height: 126px; }
            .panel-head { align-items: flex-start !important; }
            .table { min-width: 680px; }
        }
        @media (max-width: 575.98px) {
            .dashboard { padding-right: .75rem; padding-left: .75rem; }
            .dashboard-heading h1 { font-size: 1.65rem; }
            .metric { min-height: 118px; padding: .95rem !important; }
            .metric-label { font-size: .76rem; }
            .metric-icon { width: 32px; height: 32px; border-radius: 10px; }
            .metric-value { font-size: 1.35rem; }
            .sales-chart { height: 155px; gap: 5px; padding-right: 0; padding-left: 0; }
            .sales-day { font-size: .66rem; }
            .sales-bar-track { height: 118px; width: min(100%, 30px); }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; } }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="container dashboard py-4 py-lg-5">
        <?php if ($loiTaiDuLieu): ?>
            <div class="alert alert-danger" role="alert">
                Không thể tải dữ liệu đơn hàng. Hãy kiểm tra kết nối database và các bảng đơn hàng.
            </div>
        <?php endif; ?>
        <?php if ($loiCapNhatTrangThai !== ''): ?>
            <div class="alert alert-danger" role="alert"><?php echo e($loiCapNhatTrangThai); ?></div>
        <?php elseif ($thongBaoCapNhatTrangThai !== ''): ?>
            <div class="alert alert-success" role="status"><?php echo e($thongBaoCapNhatTrangThai); ?></div>
        <?php endif; ?>
        <div class="dashboard-heading d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div>
                <p class="dashboard-kicker text-uppercase mb-1">Tổng quan cửa hàng</p>
                <h1 class="h2 mb-1">Doanh số bán hàng</h1>
                <p class="text-secondary mb-0">Theo dõi đơn đặt hàng và giá trị bán trong ngày.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="quan_ly_don_hang.php" class="btn btn-primary">Quản lý đơn hàng</a>
                <a href="index.php" class="btn btn-outline-primary">Quản lý sản phẩm</a>
            </div>
        </div>

        <section class="row g-3 mb-4" aria-label="Chỉ số bán hàng">
            <div class="col-12 col-md-4">
                <div class="metric" style="--metric-color:#2058a4">
                    <div class="metric-top">
                        <div class="metric-label">Doanh số đơn đã giao</div>
                        <span class="metric-icon" aria-hidden="true">₫</span>
                    </div>
                    <div class="metric-value"><?php echo $doanhSoChuaHuy === null ? '--' : number_format($doanhSoChuaHuy) . ' đ'; ?></div>
                    <small class="text-secondary">Chỉ tính đơn đã giao thành công</small>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="metric" style="--metric-color:#df8358">
                    <div class="metric-top">
                        <div class="metric-label">Doanh số tháng này</div>
                        <span class="metric-icon" aria-hidden="true">◷</span>
                    </div>
                    <div class="metric-value"><?php echo $doanhSoThang === null ? '--' : number_format($doanhSoThang) . ' đ'; ?></div>
                    <small class="text-secondary"><?php echo date('m/Y'); ?></small>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="metric" style="--metric-color:#428b72">
                    <div class="metric-top">
                        <div class="metric-label">Đơn mới cần xử lý</div>
                        <span class="metric-icon" aria-hidden="true">#</span>
                    </div>
                    <div class="metric-value"><?php echo $soDonMoi === null ? '--' : number_format($soDonMoi); ?></div>
                    <small class="text-secondary">Đơn có trạng thái mới</small>
                </div>
            </div>
        </section>

        <section class="panel p-3 p-md-4 mb-4">
            <div class="panel-head d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h2 class="h5 mb-1">Doanh số 7 ngày gần nhất</h2>
                    <p class="small text-secondary mb-0">
                        <?php echo $loiTaiDuLieu ? 'Không thể tải dữ liệu biểu đồ.' : ($doanhSoBieuDoMax > 0 ? 'Chỉ tính đơn đã giao thành công.' : 'Chưa có đơn giao thành công trong 7 ngày gần nhất.'); ?>
                    </p>
                </div>
            </div>
            <div class="sales-chart" role="img" aria-label="Biểu đồ doanh số theo ngày trong 7 ngày gần nhất">
                <?php foreach ($ngayTrongTuan as $day): ?>
                    <?php $chieuCaoCot = $doanhSoBieuDoMax > 0 ? round($day['doanh_so'] / $doanhSoBieuDoMax * 100, 1) : 0; ?>
                    <div class="sales-day">
                        <div class="sales-bar-track" title="<?php echo e(number_format($day['doanh_so']) . ' đ'); ?>">
                            <div class="sales-bar" style="height: <?php echo $chieuCaoCot; ?>%"></div>
                        </div>
                        <span><?php echo e($day['nhan']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head p-3 p-md-4 d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h5 mb-1">Đơn hàng gần đây</h2>
                    <p class="small text-secondary mb-0">10 đơn hàng mới nhất</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-3 ps-md-4">Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Trạng thái</th><th class="text-end pe-3 pe-md-4">Tổng tiền</th></tr></thead>
                    <tbody>
                        <?php if ($loiTaiDuLieu): ?>
                            <tr><td class="p-4 text-center text-secondary" colspan="5">Không thể tải danh sách đơn hàng.</td></tr>
                        <?php elseif (!$donHangGanDay): ?>
                            <tr><td class="p-4 text-center text-secondary" colspan="5">Chưa có đơn hàng.</td></tr>
                        <?php else: ?>
                            <?php foreach ($donHangGanDay as $donHang): ?>
                                <?php
                                $trangThaiHienThi = [
                                    'moi' => ['Mới', 'primary'],
                                    'da_xac_nhan' => ['Đã xác nhận đơn hàng', 'info'],
                                    'dang_van_chuyen' => ['Đang vận chuyển', 'warning'],
                                    'da_giao' => ['Đã giao thành công', 'success'],
                                    'khong_xac_nhan' => ['Không xác nhận đơn hàng', 'danger'],
                                    'da_huy' => ['Đã hủy', 'secondary'],
                                ][$donHang['TrangThai']] ?? ['Không xác định', 'secondary'];
                                $maDonHienThi = 'DH-' . str_pad((string) $donHang['MaDonHang'], 8, '0', STR_PAD_LEFT);
                                ?>
                                <tr>
                                    <td class="ps-3 ps-md-4 fw-semibold"><?php echo e($maDonHienThi); ?></td>
                                    <td class="text-nowrap"><?php echo e(date('d/m/Y H:i', strtotime($donHang['NgayDat']))); ?></td>
                                    <td><span class="d-inline-block text-truncate" style="max-width: 320px" title="<?php echo e($donHang['SanPham']); ?>"><?php echo e($donHang['SanPham']); ?></span></td>
                                    <td>
                                        <span class="badge text-bg-<?php echo e($trangThaiHienThi[1]); ?> mb-2"><?php echo e($trangThaiHienThi[0]); ?></span>
                                        <form method="POST" action="doanh_so.php" class="d-flex gap-1">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                            <input type="hidden" name="ma_don_hang" value="<?php echo (int) $donHang['MaDonHang']; ?>">
                                            <select class="form-select form-select-sm" name="trang_thai" aria-label="Trạng thái đơn <?php echo e($maDonHienThi); ?>">
                                                <option value="moi" <?php echo $donHang['TrangThai'] === 'moi' ? 'selected' : ''; ?>>Mới</option>
                                                <option value="da_xac_nhan" <?php echo $donHang['TrangThai'] === 'da_xac_nhan' ? 'selected' : ''; ?>>Đã xác nhận đơn hàng</option>
                                                <option value="dang_van_chuyen" <?php echo $donHang['TrangThai'] === 'dang_van_chuyen' ? 'selected' : ''; ?>>Đang vận chuyển</option>
                                                <option value="da_giao" <?php echo $donHang['TrangThai'] === 'da_giao' ? 'selected' : ''; ?>>Đã giao thành công</option>
                                                <option value="khong_xac_nhan" <?php echo $donHang['TrangThai'] === 'khong_xac_nhan' ? 'selected' : ''; ?>>Không xác nhận đơn hàng</option>
                                                <option value="da_huy" <?php echo $donHang['TrangThai'] === 'da_huy' ? 'selected' : ''; ?>>Đã hủy</option>
                                            </select>
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Lưu</button>
                                        </form>
                                    </td>
                                    <td class="text-end pe-3 pe-md-4 text-nowrap"><?php echo number_format((float) $donHang['TongTien']); ?> đ</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>