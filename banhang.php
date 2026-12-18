<?php
require_once 'ham_dung_chung.php';

$tuKhoa = isset($_GET['q']) ? trim($_GET['q']) : '';
$sapXep = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';
$soSanPhamMoiTrang = 8;
$trangHienTai = max(1, (int) ($_GET['page'] ?? 1));
$cacKieuSapXep = [
    'price_asc' => 'DonGia ASC, TenSP ASC',
    'price_desc' => 'DonGia DESC, TenSP ASC',
    'name_asc' => 'TenSP ASC',
];
if (!isset($cacKieuSapXep[$sapXep])) {
    $sapXep = 'name_asc';
}
$thuTuSapXep = $cacKieuSapXep[$sapXep];
$cacTuKhoa = $tuKhoa === '' ? [] : preg_split('/\s+/u', $tuKhoa, -1, PREG_SPLIT_NO_EMPTY);
if (count($cacTuKhoa) === 0) {
    $dieuKienTimKiem = '1 = 1';
    $thamSoTimKiem = [];
    $loaiThamSo = '';
} else {
    $cacDieuKien = [];
    $thamSoTimKiem = [];
    foreach ($cacTuKhoa as $tu) {
        $cacDieuKien[] = '(MaSP LIKE ? OR TenSP LIKE ?)';
        $thamSoTimKiem[] = '%' . $tu . '%';
        $thamSoTimKiem[] = '%' . $tu . '%';
    }
    $dieuKienTimKiem = '(' . implode(' OR ', $cacDieuKien) . ')';
    $loaiThamSo = str_repeat('s', count($thamSoTimKiem));
}
$stmt = $conn->prepare('SELECT COUNT(*) AS TongSo FROM SanPham WHERE ' . $dieuKienTimKiem . ' AND SoLuong > 0');
if ($thamSoTimKiem) {
    $thamSoLienKet = [$loaiThamSo];
    foreach ($thamSoTimKiem as $viTri => $giaTri) {
        $thamSoLienKet[] = &$thamSoTimKiem[$viTri];
    }
    call_user_func_array([$stmt, 'bind_param'], $thamSoLienKet);
}
$stmt->execute();
$tongSoSanPham = (int) $stmt->get_result()->fetch_assoc()['TongSo'];
$tongSoTrang = max(1, (int) ceil($tongSoSanPham / $soSanPhamMoiTrang));
$trangHienTai = min($trangHienTai, $tongSoTrang);
$viTriBatDau = ($trangHienTai - 1) * $soSanPhamMoiTrang;
$stmt = $conn->prepare('SELECT MaSP, TenSP, SoLuong, DonGia, HinhAnh FROM SanPham WHERE ' . $dieuKienTimKiem . ' AND SoLuong > 0 ORDER BY ' . $thuTuSapXep . ' LIMIT ? OFFSET ?');
if ($thamSoTimKiem) {
    $loaiLienKet = $loaiThamSo . 'ii';
    $thamSoLienKet = [$loaiLienKet];
    foreach ($thamSoTimKiem as $viTri => $giaTri) {
        $thamSoLienKet[] = &$thamSoTimKiem[$viTri];
    }
    $thamSoLienKet[] = &$soSanPhamMoiTrang;
    $thamSoLienKet[] = &$viTriBatDau;
    call_user_func_array([$stmt, 'bind_param'], $thamSoLienKet);
} else {
    $stmt->bind_param('ii', $soSanPhamMoiTrang, $viTriBatDau);
}
$stmt->execute();
$products = $stmt->get_result();
$soLuongGioHang = array_sum($_SESSION['gio_hang'] ?? []);
$thongBaoGioHang = $_SESSION['thongbao_gio_hang'] ?? '';
unset($_SESSION['thongbao_gio_hang']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>iPhone House | Cửa hàng iPhone chính hãng</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --shop-blue: #f56820; --shop-blue-dark: #202124; --shop-sky: #fff4ec; --shop-ink: #202124; --shop-muted: #687789; --shop-line: #e8e8e8; --shop-coral: #f56820; }
        * { letter-spacing: 0; }
        body { background-color: #f5f7fb; background-image: radial-gradient(circle at 12% 8%, #dcecff 0, transparent 24%), radial-gradient(circle at 88% 18%, #eee3ff 0, transparent 22%), linear-gradient(180deg, #fbfcff 0, #f5f7fb 46%, #f2f4f8 100%); background-attachment: fixed; color: var(--shop-ink); font-family: "Manrope", sans-serif; font-size: 16px; }
        .container { max-width: 1180px; }
        .announcement { background: linear-gradient(90deg, #101727, #182a55 52%, #3d246c); color: #fff; font-size: .82rem; }
        .announcement .container { min-height: 34px; }
        .site-header { position: sticky; top: 0; z-index: 1020; background: rgba(255,255,255,.88); border-bottom: 1px solid #e7eaf1; box-shadow: 0 8px 26px #23304c12; backdrop-filter: blur(16px); }
        .site-header .container { min-height: 68px; }
        .brand-mark { width: 42px; height: 42px; border-radius: 12px; background: #f56820; color: #fff; display: inline-grid; place-items: center; font-size: .95rem; font-weight: 800; box-shadow: 0 5px 12px #f5682033; }
        .brand-name { color: var(--shop-blue-dark); font-size: 1.4rem; font-weight: 800; }
        .shop-nav a { color: #465466; font-size: .94rem; font-weight: 700; text-decoration: none; }
        .shop-nav a { transition: color .16s ease; }
        .shop-nav a:hover { color: var(--shop-blue); }
        .shop-search { max-width: 360px; }
        .shop-search .form-control { min-height: 42px; border-color: #e3e9ef; border-radius: 10px 0 0 10px; background: #f7f9fc; }
        .shop-search .btn { border-radius: 0 10px 10px 0; }
        .shop-search .form-control:focus { background: #fff; box-shadow: 0 0 0 .2rem #164a9120; }
        .hero { width: min(calc(100% - 32px), 1180px); position: relative; overflow: hidden; margin: 22px auto 18px; border-radius: 18px; color: #fff; background: linear-gradient(135deg, #eaf3ff, #f5efff); box-shadow: 0 16px 42px #31406d24; }
        .hero-slides { display: flex; width: 100%; position: relative; transition: transform .75s cubic-bezier(.22,.61,.36,1); will-change: transform; }
        .hero-slide { display: block; flex: 0 0 50%; width: 50%; height: auto; object-fit: contain; background: linear-gradient(135deg, #eaf3ff, #f5efff); opacity: .48; transform: scale(.94); transition: opacity .65s ease, transform .65s ease; }
        .hero-slide.is-active { opacity: 1; transform: scale(1); }
        .hero-slide.is-active + .hero-slide { background: #eef0f5; }
        .hero-controls { position: absolute; inset: 0; z-index: 3; pointer-events: none; }
        .hero-control { position: absolute; top: 50%; width: 46px; height: 46px; display: grid; place-items: center; transform: translateY(-50%); border: 0; border-radius: 50%; background: #f56820; color: #fff; font-size: 1.7rem; font-weight: 800; line-height: 1; box-shadow: 0 7px 18px #1b0c0650; cursor: pointer; pointer-events: auto; transition: transform .16s ease, background .16s ease; }
        .hero-control:hover { background: #dc510e; transform: translateY(-50%) scale(1.08); }
        .hero-control:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        .hero-control-prev { left: 16px; }
        .hero-control-next { right: 16px; }
        .hero::before { content: none; }
        .hero-content { display: none; }
        .hero-kicker { display: inline-flex; align-items: center; padding: .4rem .7rem; border: 1px solid #ffffff50; border-radius: 999px; background: #f56820; color: #fff; font-size: .78rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; backdrop-filter: blur(8px); }
        .hero h1 { max-width: 650px; font-size: clamp(2.6rem, 5vw, 4.2rem); line-height: 1.07; font-weight: 800; letter-spacing: -.04em; }
        .hero p { max-width: 520px; color: #edf3fa; font-size: 1.08rem; line-height: 1.7; }
        .hero .btn { padding: .8rem 1.2rem; border: 0; border-radius: 10px; background: #f56820; color: #fff; font-size: .98rem; font-weight: 800; box-shadow: 0 8px 24px #32100550; transition: transform .16s ease, box-shadow .16s ease; }
        .hero .btn:hover { transform: translateY(-2px); box-shadow: 0 12px 28px #081c3570; }
        .hero-note { position: absolute; right: 12px; bottom: 24px; padding: 14px 18px; max-width: 290px; border: 1px solid #ffffff30; border-left: 3px solid #f56820; border-radius: 10px; background: rgba(30, 30, 30, .82); font-size: .88rem; line-height: 1.55; backdrop-filter: blur(12px); }
        .benefit-row { border-bottom: 1px solid #e8ebf1; background: rgba(255,255,255,.86); backdrop-filter: blur(12px); }
        .benefit { min-height: 84px; display: flex; align-items: center; gap: 12px; color: var(--shop-muted); font-size: .88rem; }
        .benefit small { font-size: .78rem; }
        .benefit-icon { width: 38px; height: 38px; display: inline-grid; place-items: center; flex: 0 0 auto; border-radius: 12px; background: linear-gradient(145deg, #e8f3ff, #f0eaff); color: #3f67ce; font-size: .9rem; font-weight: 800; }
        .quick-links { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; margin: 18px auto 0; }
        .quick-link { min-height: 116px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 16px 10px; border: 1px solid #e7eaf1; border-radius: 14px; background: rgba(255,255,255,.92); color: #3d4655; font-size: .78rem; font-weight: 800; text-align: center; text-decoration: none; text-transform: uppercase; box-shadow: 0 6px 18px #34436b0b; transition: transform .16s ease, box-shadow .16s ease, color .16s ease; }
        .quick-link:hover { transform: translateY(-4px); color: #f56820; box-shadow: 0 12px 26px #34436b16; }
        .quick-link-icon { width: 54px; height: 54px; display: grid; place-items: center; border: 1px solid #e6e9ef; border-radius: 50%; background: #fff; color: #f56820; font-size: 1.45rem; font-weight: 800; box-shadow: 0 5px 14px #34436b12; }
        .quick-link-icon svg { width: 29px; height: 29px; fill: currentColor; }
        .section-kicker { color: var(--shop-blue); font-size: .76rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
        .section-heading { color: var(--shop-blue-dark); font-size: clamp(1.7rem, 3vw, 2.25rem); font-weight: 800; letter-spacing: -.03em; }
        .category-link { min-height: 104px; display: flex; flex-direction: column; justify-content: center; padding: 15px 18px; border: 1px solid #e6e9f0; border-top: 3px solid var(--category-accent, var(--shop-blue)); border-radius: 12px; background: rgba(255,255,255,.92); color: var(--shop-ink); font-size: 1rem; font-weight: 750; text-decoration: none; box-shadow: 0 6px 18px #34436b0b; transition: background .16s ease, transform .16s ease, box-shadow .16s ease; }
        .category-link:hover { transform: translateY(-3px); background: #fff; color: var(--shop-blue); box-shadow: 0 10px 24px #102b4c12; }
        .category-link span { margin-top: 5px; color: var(--shop-muted); font-size: .8rem; font-weight: 500; }
        .shop-intro { position: relative; overflow: hidden; border: 1px solid #dce3f4; border-left: 4px solid #4a66d8; border-radius: 14px !important; background: linear-gradient(110deg, #edf5ff, #f8efff); }
        .shop-intro::after { content: ""; position: absolute; top: -62px; right: 8%; width: 150px; height: 150px; border: 24px solid #ffffff70; border-radius: 50%; pointer-events: none; }
        .shop-intro > * { position: relative; z-index: 1; }
        .product-card { overflow: hidden; border: 1px solid #e5e8ef; border-radius: 14px; background: rgba(255,255,255,.94); box-shadow: 0 8px 22px #31406d10; transition: transform .2s ease, box-shadow .2s ease; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 14px 30px #102b4c18; }
        .product-image { height: 180px; object-fit: contain; background: linear-gradient(145deg, #f2f6fa, #f9fbfd); padding: 14px; transition: transform .25s ease; }
        .product-card:hover .product-image { transform: scale(1.035); }
        .product-name { min-height: 3rem; font-size: 1rem; line-height: 1.4; font-weight: 750; }
        .product-card .text-danger { color: #d94f4f !important; }
        .product-card .btn { min-height: 38px; border-radius: 8px; font-size: .85rem; font-weight: 700; transition: transform .16s ease, background .16s ease; }
        .product-card .btn:hover { transform: translateY(-1px); }
        .shop-footer { background: linear-gradient(110deg, #101727, #273564 58%, #513268); color: #fff; }
        .shop-footer a { color: #fff; }
        .shop-footer a:hover { color: #d7e7ff; }
        .pagination .page-link { margin: 0 2px; border-color: var(--shop-line); border-radius: 8px !important; color: var(--shop-blue); }
        .pagination .active .page-link { background: var(--shop-blue); border-color: var(--shop-blue); color: #fff; }
        @media (max-width: 767.98px) { .container { max-width: 100%; } .hero { width: calc(100% - 24px); margin: 12px auto; border-radius: 10px; } .benefit { min-height: 72px; } .product-image { height: 165px; } }
        @media (max-width: 991.98px) { .quick-links { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 575.98px) { body { font-size: 15px; } .hero { width: calc(100% - 16px); margin: 8px auto; border-radius: 8px; } .hero-control { width: 38px; height: 38px; font-size: 1.35rem; } .hero-control-prev { left: 10px; } .hero-control-next { right: 10px; } .quick-links { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; } .quick-link { min-height: 104px; font-size: .72rem; } .quick-link-icon { width: 48px; height: 48px; } .product-image { height: 138px; padding: 10px; } .product-card .card-body { padding: .75rem; } .product-name { font-size: .9rem; } .product-card .btn { min-height: 34px; font-size: .76rem; } .site-header .container { padding-top: 12px; padding-bottom: 12px; } .shop-search { order: 3; flex-basis: 100%; max-width: none; } .section-heading { font-size: 1.75rem; } .category-link { min-height: 96px; padding: 12px; font-size: .9rem; } .category-link span { font-size: .73rem; } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; } }
    </style>
</head>
<body>
    <div class="announcement">
        <div class="container d-flex justify-content-center align-items-center">Chọn món bạn cần, đặt hàng dễ dàng ngay tại cửa hàng</div>
    </div>
    <header class="site-header">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="banhang.php" aria-label="iPhone House - Trang chủ">
                <span class="brand-mark">iP</span><span class="brand-name">iPhone House</span>
            </a>
            <nav class="shop-nav d-none d-lg-flex align-items-center gap-4" aria-label="Điều hướng chính">
                <a href="banhang.php">Trang chủ</a>
                <a href="#danh-muc">Danh mục</a>
                <a href="#san-pham">iPhone</a>
                <a href="#danh-muc">Dòng máy</a>
            </nav>
            <form class="input-group shop-search flex-grow-1" id="formTimKiem" method="GET" action="banhang.php">
                <input class="form-control" id="tuKhoa" name="q" value="<?php echo e($tuKhoa); ?>" placeholder="Tìm sản phẩm bạn cần" aria-label="Tìm sản phẩm">
                <input type="hidden" name="sort" value="<?php echo e($sapXep); ?>">
                <button class="btn btn-outline-secondary" type="submit" aria-label="Tìm kiếm">Tìm</button>
            </form>
            <a class="btn btn-sm btn-outline-primary" href="gio_hang.php" aria-label="Giỏ hàng">
                Giỏ hàng <span class="badge text-bg-primary ms-1"><?php echo (int) $soLuongGioHang; ?></span>
            </a>
            <?php if (laAdmin()): ?>
                <a class="btn btn-sm btn-outline-primary" href="index.php">Quản lý</a>
                <a class="btn btn-sm btn-outline-primary" href="quan_ly_don_hang.php">Đơn hàng</a>
                <a class="btn btn-sm btn-outline-primary" href="quan_ly_nguoi_dung.php">Người dùng</a>
            <?php endif; ?>
            <?php if (daDangNhap() && !laAdmin()): ?>
                <a class="btn btn-sm btn-outline-primary" href="don_hang_cua_toi.php">Đơn hàng của tôi</a>
            <?php endif; ?>
            <?php if (daDangNhap()): ?>
                <span class="small text-secondary"><?php echo e($_SESSION['ho_ten'] ?? ''); ?></span>
                <form method="POST" action="dang_xuat.php" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Đăng xuất</button>
                </form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-primary" href="dang_ky.php">Đăng ký</a>
                <a class="btn btn-sm btn-primary" href="dang_nhap.php">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero" aria-label="Khuyến mãi iPhone mới nhất">
            <div class="hero-slides" aria-hidden="true">
                <img class="hero-slide" src="uploads/iphone-banner-15.png" alt="" width="1365" height="768" decoding="async" draggable="false">
                <img class="hero-slide is-active" src="uploads/iphone-banner-16.png" alt="" width="1365" height="768" decoding="async" draggable="false">
                <img class="hero-slide" src="uploads/iphone-banner-17.png" alt="" width="1365" height="768" decoding="async" draggable="false">
                <img class="hero-slide" src="uploads/iphone-banner-18.png" alt="" width="1365" height="768" decoding="async" draggable="false">
            </div>
            <div class="hero-controls">
                <button class="hero-control hero-control-prev" type="button" aria-label="Ảnh trước">&#8249;</button>
                <button class="hero-control hero-control-next" type="button" aria-label="Ảnh tiếp theo">&#8250;</button>
            </div>
            <div class="container hero-content">
                <span class="hero-kicker mb-3">Cửa hàng iPhone chính hãng</span>
                <h1 class="mb-3">iPhone phù hợp với bạn.</h1>
                <p class="mb-4">Khám phá iPhone chính hãng, giá rõ ràng và ưu đãi hấp dẫn cho mọi nhu cầu.</p>
                <a class="btn btn-light text-primary" href="#san-pham">Xem iPhone <span aria-hidden="true">&rarr;</span></a>
                <div class="hero-note"><strong>Bảo hành chính hãng</strong><br>Hỗ trợ kiểm tra máy, tư vấn cấu hình và giao hàng tận nơi.</div>
            </div>
        </section>

        <section class="benefit-row" aria-label="Quyền lợi mua sắm">
            <div class="container row row-cols-2 row-cols-lg-4 g-0 mx-auto">
                <div class="col"><div class="benefit"><span class="benefit-icon">01</span><span><strong class="d-block text-dark">iPhone chính hãng</strong><small>Tem bảo hành đầy đủ</small></span></div></div>
                <div class="col"><div class="benefit"><span class="benefit-icon">02</span><span><strong class="d-block text-dark">Giá minh bạch</strong><small>Không phí ẩn khi mua</small></span></div></div>
                <div class="col"><div class="benefit"><span class="benefit-icon">03</span><span><strong class="d-block text-dark">Giao hàng nhanh</strong><small>Đóng gói cẩn thận</small></span></div></div>
                <div class="col"><div class="benefit"><span class="benefit-icon">04</span><span><strong class="d-block text-dark">Tư vấn kỹ thuật</strong><small>Chọn máy theo nhu cầu</small></span></div></div>
            </div>
        </section>

        <section class="container" aria-label="Liên kết nhanh">
            <div class="quick-links">
                <a class="quick-link" href="bang_gia_iphone.php">
                    <span class="quick-link-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0l-7.2-7.2A2 2 0 0 1 2.8 10L10 2.8a2 2 0 0 1 2.8 0l7.8 7.8a2 2 0 0 1 0 2.8ZM7.2 8.2a1.3 1.3 0 1 0 0-2.6 1.3 1.3 0 0 0 0 2.6Z"/></svg>
                    </span>
                    Bảng giá iPhone
                </a>
                <a class="quick-link" href="bao_hanh.php">
                    <span class="quick-link-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2 21 6v5c0 5.2-3.7 9.9-9 11-5.3-1.1-9-5.8-9-11V6l9-4Zm-1 14.2 6.2-6.2-1.4-1.4-4.8 4.8-2.2-2.2-1.4 1.4 3.6 3.6Z"/></svg>
                    </span>
                    Bảo hành
                </a>
                <a class="quick-link" href="thu_cu_len_doi.php">
                    <span class="quick-link-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M3 5h8v14H3V5Zm10 4h8v10h-8V9ZM5 7h4v10H5V7Zm10 4h4v6h-4v-6ZM5 2h6v2H5V2Zm10 2h6v2h-6V4Z"/></svg>
                    </span>
                    Thu cũ lên đời
                </a>
                <a class="quick-link" href="hau_mai.php">
                    <span class="quick-link-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2a7 7 0 0 0-7 7v3H3v8h6v-8H6v-3a6 6 0 0 1 12 0v3h-3v8h6v-8h-2V9a7 7 0 0 0-7-7Z"/></svg>
                    </span>
                    Hậu mãi
                </a>
                <a class="quick-link" href="tiktok.php">
                    <span class="quick-link-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M16.4 2c.3 2.1 1.5 3.4 3.6 3.6v3.1a8.3 8.3 0 0 1-3.6-1v6.4a5.9 5.9 0 1 1-5.1-5.8v3.2a2.8 2.8 0 1 0 2 2.7V2h3.1Z"/></svg>
                    </span>
                    Kênh TikTok
                </a>
                <a class="quick-link" href="zalo.php">
                    <span class="quick-link-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2C6.5 2 2 5.8 2 10.5c0 2.7 1.5 5.1 3.9 6.7L5 22l5-2.7c.7.1 1.3.2 2 .2 5.5 0 10-3.8 10-8.5S17.5 2 12 2Zm-4.4 10.9-1.1-1.3 3.2-3.7H6.7V6.6h5.7v1.2l-3.2 3.7h3.4v1.3H7.6Zm9.1 0h-4.9v-1.2l3.2-4.1h-3.2V6.6h5v1.2l-3.2 4.1h3.1v1.2Z"/></svg>
                    </span>
                    Liên hệ Zalo
                </a>
            </div>
        </section>

        <section class="container py-4" id="danh-muc">
            <div class="mb-3">
                <span class="section-kicker">Chọn theo nhu cầu</span>
                <h2 class="section-heading mb-1">Bạn cần gì hôm nay?</h2>
                <p class="text-secondary mb-0">Chọn dòng máy phù hợp với công việc, giải trí và ngân sách.</p>
            </div>
            <div class="row row-cols-2 row-cols-lg-4 g-3 mt-1">
                <div class="col"><a class="category-link" style="--category-accent:#e57058" href="banhang.php?q=<?php echo rawurlencode('iPhone 15'); ?>">iPhone 15<span>Đón đầu công nghệ &rarr;</span></a></div>
                <div class="col"><a class="category-link" style="--category-accent:#3f8f83" href="banhang.php?q=<?php echo rawurlencode('iPhone 14'); ?>">iPhone 14<span>Hiệu năng ổn định &rarr;</span></a></div>
                <div class="col"><a class="category-link" style="--category-accent:#d39a45" href="banhang.php?q=<?php echo rawurlencode('iPhone 13'); ?>">iPhone 13<span>Giá trị bền bỉ &rarr;</span></a></div>
                <div class="col"><a class="category-link" style="--category-accent:#6984bb" href="banhang.php?q=<?php echo rawurlencode('iPhone'); ?>">Tất cả iPhone<span>Xem toàn bộ dòng máy &rarr;</span></a></div>
            </div>
        </section>

        <section class="container pb-4" id="san-pham">
        <div class="shop-intro rounded p-4 mb-4">
            <span class="section-kicker">iPhone House tuyển chọn</span>
            <h2 class="h2 mb-1">iPhone dành cho mọi nhu cầu</h2>
            <p class="mb-0">Chọn iPhone bạn yêu thích, thêm vào giỏ và đặt hàng khi đã sẵn sàng.</p>
        </div>
        <?php if ($thongBaoGioHang !== ''): ?>
            <div class="alert alert-success" role="status"><?php echo e($thongBaoGioHang); ?></div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <h2 class="h4 mb-0">Sản phẩm đang bán</h2>
            <label class="d-flex align-items-center gap-2">
                <span class="text-nowrap">Sắp xếp:</span>
                <select class="form-select" id="sapXep" aria-label="Sắp xếp sản phẩm">
                    <option value="name_asc" <?php echo $sapXep === 'name_asc' ? 'selected' : ''; ?>>Tên A đến Z</option>
                    <option value="price_asc" <?php echo $sapXep === 'price_asc' ? 'selected' : ''; ?>>Giá tăng dần</option>
                    <option value="price_desc" <?php echo $sapXep === 'price_desc' ? 'selected' : ''; ?>>Giá giảm dần</option>
                </select>
            </label>
        </div>
        <div class="row g-3" id="danhSachSanPham">
                <?php if ($products->num_rows === 0): ?>
                    <div class="col-12">
                        <p class="bg-white border rounded p-4">Chưa tìm thấy sản phẩm còn hàng.</p>
                    </div>
                <?php endif; ?>
                <?php while ($product = $products->fetch_assoc()): ?>
                    <?php include 'sanpham_the.php'; ?>
                <?php endwhile; ?>
        </div>
        <div id="phanTrang"><?php echo htmlPhanTrangSanPham($tongSoTrang, $trangHienTai, $tuKhoa, $sapXep); ?></div>
        </section>
    </main>
    <footer class="shop-footer mt-4 py-4">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="h5 mb-1">iPhone House</h2>
                <p class="mb-0">iPhone chính hãng, phục vụ tận tâm.</p>
            </div>
            <div>
                <span class="fw-semibold">Liên hệ:</span>
                <a class="ms-1" href="mailto:trungqh27@gmail.com">trungqh27@gmail.com</a>
            </div>
        </div>
    </footer>
    <script>
        var formTimKiem = document.getElementById('formTimKiem');
        var oTuKhoa = document.getElementById('tuKhoa');
        var sapXep = document.getElementById('sapXep');
        var danhSach = document.getElementById('danhSachSanPham');
        var phanTrang = document.getElementById('phanTrang');
        var trangHienTai = <?php echo (int) $trangHienTai; ?>;
        var heroTrack = document.querySelector('.hero-slides');
        var heroSlides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
        var heroPrevButton = document.querySelector('.hero-control-prev');
        var heroNextButton = document.querySelector('.hero-control-next');
        var heroSlideIndex = 1;
        var heroSlideCount = heroSlides.length;

        if (heroSlideCount > 1) {
            var firstHeroSlideClone = heroSlides[0].cloneNode(true);
            var secondHeroSlideClone = heroSlides[1].cloneNode(true);
            firstHeroSlideClone.removeAttribute('draggable');
            secondHeroSlideClone.removeAttribute('draggable');
            firstHeroSlideClone.setAttribute('aria-hidden', 'true');
            secondHeroSlideClone.setAttribute('aria-hidden', 'true');
            heroTrack.appendChild(firstHeroSlideClone);
            heroTrack.appendChild(secondHeroSlideClone);
            heroSlides.push(firstHeroSlideClone);
            heroSlides.push(secondHeroSlideClone);
        }

        function hienThiHero(trang) {
            heroSlideIndex = trang;
            heroTrack.style.transform = 'translateX(' + (25 - heroSlideIndex * 50) + '%)';
            heroSlides.forEach(function (slide, index) {
                slide.classList.toggle('is-active', index === heroSlideIndex);
            });
        }

        if (heroSlides.length > 1) {
            hienThiHero(heroSlideIndex);
            heroTrack.addEventListener('transitionend', function (event) {
                if (event.target !== heroTrack || event.propertyName !== 'transform') {
                    return;
                }
                if (heroSlideIndex !== heroSlideCount) {
                    return;
                }
                heroTrack.style.transition = 'none';
                heroTrack.style.transform = 'translateX(-25%)';
                heroSlideIndex = 0;
                heroSlides.forEach(function (slide, index) {
                    slide.classList.toggle('is-active', index === heroSlideIndex);
                });
                void heroTrack.offsetWidth;
                heroTrack.style.transition = '';
            });
            window.setInterval(function () {
                hienThiHero(heroSlideIndex + 1);
            }, 5000);
        }

        heroPrevButton.addEventListener('click', function () {
            hienThiHero((heroSlideIndex - 1 + heroSlideCount) % heroSlideCount);
        });
        heroNextButton.addEventListener('click', function () {
            hienThiHero(heroSlideIndex + 1);
        });

        function timSanPham(trang) {
            trangHienTai = trang || 1;
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'sanpham_timkiem_ajax.php?q=' + encodeURIComponent(oTuKhoa.value) + '&sort=' + encodeURIComponent(sapXep.value) + '&page=' + trangHienTai, true);
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var ketQua = JSON.parse(xhr.responseText);
                    danhSach.innerHTML = ketQua.products;
                    phanTrang.innerHTML = ketQua.pagination;
                }
            };
            xhr.send();
        }

        oTuKhoa.onkeyup = function () { timSanPham(1); };
        sapXep.onchange = function () { timSanPham(1); };
        formTimKiem.onsubmit = function (event) {
            event.preventDefault();
            timSanPham(1);
        };
        phanTrang.onclick = function (event) {
            var lienKet = event.target.closest('[data-page]');
            if (lienKet) {
                event.preventDefault();
                timSanPham(parseInt(lienKet.getAttribute('data-page'), 10));
            }
        };
    </script>
</body>
</html>