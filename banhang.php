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
    <title>Ba Tê | Văn phòng phẩm cho mỗi ngày</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --shop-blue: #164a91; --shop-blue-dark: #102b4c; --shop-sky: #edf4fb; --shop-ink: #202b38; --shop-muted: #687789; --shop-line: #e3e9ef; --shop-coral: #e57058; }
        * { letter-spacing: 0; }
        body { background: #fff; color: var(--shop-ink); font-family: "Manrope", sans-serif; font-size: 17px; }
        .announcement { background: var(--shop-blue-dark); color: #fff; font-size: .9rem; }
        .announcement .container { min-height: 32px; }
        .site-header { background: #fff; border-bottom: 1px solid var(--shop-line); }
        .site-header .container { min-height: 76px; }
        .brand-mark { width: 42px; height: 42px; border-radius: 10px; background: var(--shop-blue); color: #fff; display: inline-grid; place-items: center; font-size: .95rem; font-weight: 800; }
        .brand-name { color: var(--shop-blue-dark); font-size: 1.4rem; font-weight: 800; }
        .shop-nav a { color: #465466; font-size: 1rem; font-weight: 700; text-decoration: none; }
        .shop-nav a:hover { color: var(--shop-blue); }
        .shop-search { max-width: 390px; }
        .shop-search .form-control { min-height: 42px; border-color: #e3e9ef; background: #f7f9fc; }
        .shop-search .form-control:focus { background: #fff; box-shadow: 0 0 0 .2rem #164a9120; }
        .hero { min-height: 420px; position: relative; overflow: hidden; color: #fff; background: #42637f url("uploads/1794355516628.jpg") center 48% / cover no-repeat; }
        .hero::before { content: ""; position: absolute; inset: 0; background: rgba(13, 35, 58, .48); }
        .hero-content { min-height: 420px; position: relative; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding-top: 48px; padding-bottom: 48px; }
        .hero-kicker { color: #d9e8ff; font-size: .9rem; font-weight: 800; text-transform: uppercase; }
        .hero h1 { max-width: 620px; font-size: 4rem; line-height: 1.08; font-weight: 800; }
        .hero p { max-width: 520px; color: #edf3fa; font-size: 1.15rem; line-height: 1.65; }
        .hero .btn { padding: .85rem 1.25rem; font-size: 1.02rem; font-weight: 800; }
        .hero-note { position: absolute; right: 12px; bottom: 24px; padding: 14px 18px; max-width: 290px; border-left: 3px solid #f1bd59; background: rgba(16, 43, 76, .86); font-size: .95rem; line-height: 1.55; }
        .benefit-row { border-bottom: 1px solid var(--shop-line); }
        .benefit { min-height: 88px; display: flex; align-items: center; gap: 14px; color: var(--shop-muted); font-size: .98rem; }
        .benefit small { font-size: .88rem; }
        .benefit-icon { color: var(--shop-blue); font-size: 1.25rem; font-weight: 800; }
        .section-kicker { color: var(--shop-blue); font-size: .86rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .section-heading { color: var(--shop-blue-dark); font-size: 2.35rem; font-weight: 800; }
        .category-link { min-height: 102px; display: flex; flex-direction: column; justify-content: center; padding: 16px 18px; border: 1px solid var(--shop-line); border-top: 3px solid var(--category-accent, var(--shop-blue)); color: var(--shop-ink); font-size: 1.12rem; font-weight: 750; text-decoration: none; transition: background .16s ease, transform .16s ease; }
        .category-link:hover { background: var(--shop-sky); transform: translateY(-2px); color: var(--shop-blue); }
        .category-link span { color: var(--shop-muted); font-size: .92rem; font-weight: 500; }
        .shop-intro { background: var(--shop-sky); border-left: 4px solid var(--shop-blue); }
        .product-card { overflow: hidden; border: 1px solid var(--shop-line); transition: transform .18s ease, box-shadow .18s ease; }
        .product-card:hover { transform: translateY(-3px); box-shadow: 0 9px 24px #102b4c16; }
        .product-image { height: 190px; object-fit: contain; background: #f4f7fa; padding: 12px; }
        .product-name { min-height: 3rem; font-size: 1.08rem; line-height: 1.4; font-weight: 750; }
        .product-card .btn { font-size: .96rem; font-weight: 700; }
        .shop-footer { background: var(--shop-blue-dark); color: #fff; }
        .shop-footer a { color: #fff; }
        .shop-footer a:hover { color: #d7e7ff; }
        .pagination .page-link { color: var(--shop-blue); }
        .pagination .active .page-link { background: var(--shop-blue); border-color: var(--shop-blue); color: #fff; }
        @media (max-width: 767.98px) { .hero, .hero-content { min-height: 370px; } .hero h1 { font-size: 3rem; } .hero-note { display: none; } .benefit { min-height: 64px; } }
        @media (max-width: 575.98px) { body { font-size: 16px; } .hero h1 { font-size: 2.35rem; } .product-image { height: 150px; } .site-header .container { padding-top: 12px; padding-bottom: 12px; } .shop-search { order: 3; flex-basis: 100%; max-width: none; } .section-heading { font-size: 1.75rem; } }
    </style>
</head>
<body>
    <div class="announcement">
        <div class="container d-flex justify-content-center align-items-center">Chọn món bạn cần, đặt hàng dễ dàng ngay tại cửa hàng</div>
    </div>
    <header class="site-header">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="banhang.php" aria-label="Ba Tê - Trang chủ">
                <span class="brand-mark">BT</span><span class="brand-name">Ba Tê</span>
            </a>
            <nav class="shop-nav d-none d-lg-flex align-items-center gap-4" aria-label="Điều hướng chính">
                <a href="banhang.php">Trang chủ</a>
                <a href="#danh-muc">Danh mục</a>
                <a href="#san-pham">Học tập</a>
                <a href="#san-pham">Văn phòng</a>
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
                <a class="btn btn-sm btn-outline-primary" href="quan_ly_nguoi_dung.php">Người dùng</a>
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
        <section class="hero">
            <div class="container hero-content">
                <span class="hero-kicker mb-3">Một góc bàn, nhiều cảm hứng</span>
                <h1 class="mb-3">Bắt đầu từ trang giấy trắng.</h1>
                <p class="mb-4">Tìm những món đồ học tập và văn phòng phẩm đồng hành cùng ý tưởng mới mỗi ngày.</p>
                <a class="btn btn-light text-primary" href="#san-pham">Khám phá sản phẩm <span aria-hidden="true">&rarr;</span></a>
                <div class="hero-note"><strong>Gọn gàng hơn mỗi ngày</strong><br>Chọn đúng món nhỏ, tạo khác biệt lớn cho góc học tập.</div>
            </div>
        </section>

        <section class="benefit-row" aria-label="Quyền lợi mua sắm">
            <div class="container row row-cols-2 row-cols-lg-4 g-0 mx-auto">
                <div class="col"><div class="benefit"><span class="benefit-icon">01</span><span><strong class="d-block text-dark">Đặt hàng thuận tiện</strong><small>Gửi yêu cầu trong vài bước</small></span></div></div>
                <div class="col"><div class="benefit"><span class="benefit-icon">02</span><span><strong class="d-block text-dark">Sản phẩm chính hãng</strong><small>Chọn lọc cho mỗi ngày</small></span></div></div>
                <div class="col"><div class="benefit"><span class="benefit-icon">03</span><span><strong class="d-block text-dark">Giá rõ ràng</strong><small>Dễ dàng chọn theo ngân sách</small></span></div></div>
                <div class="col"><div class="benefit"><span class="benefit-icon">04</span><span><strong class="d-block text-dark">Hỗ trợ tận tình</strong><small>Liên hệ khi bạn cần giúp đỡ</small></span></div></div>
            </div>
        </section>

        <section class="container py-5" id="danh-muc">
            <div class="mb-3">
                <span class="section-kicker">Chọn theo nhu cầu</span>
                <h2 class="section-heading mb-1">Bạn cần gì hôm nay?</h2>
                <p class="text-secondary mb-0">Những món thiết yếu cho học tập, làm việc và mọi ý tưởng mới.</p>
            </div>
            <div class="row row-cols-2 row-cols-lg-4 g-3 mt-1">
                <div class="col"><a class="category-link" style="--category-accent:#e57058" href="banhang.php?q=<?php echo rawurlencode('bút'); ?>">Bút viết<span>Tìm bút cho nét chữ của bạn &rarr;</span></a></div>
                <div class="col"><a class="category-link" style="--category-accent:#3f8f83" href="banhang.php?q=<?php echo rawurlencode('tập sổ'); ?>">Sổ tay &amp; tập<span>Ghi lại điều đáng nhớ &rarr;</span></a></div>
                <div class="col"><a class="category-link" style="--category-accent:#d39a45" href="banhang.php">Dụng cụ học tập<span>Sẵn sàng cho giờ học &rarr;</span></a></div>
                <div class="col"><a class="category-link" style="--category-accent:#6984bb" href="banhang.php?q=<?php echo rawurlencode('văn phòng'); ?>">Đồ dùng văn phòng<span>Giữ góc làm việc ngăn nắp &rarr;</span></a></div>
            </div>
        </section>

        <section class="container pb-5" id="san-pham">
        <div class="shop-intro rounded p-4 mb-4">
            <span class="section-kicker">Ba Tê tuyển chọn</span>
            <h2 class="h2 mb-1">Sản phẩm dành cho mỗi ngày</h2>
            <p class="mb-0">Chọn món bạn cần, thêm vào giỏ và đặt hàng khi đã sẵn sàng.</p>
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
                <h2 class="h5 mb-1">Ba Tê</h2>
                <p class="mb-0">Cảm ơn bạn đã mua sắm tại cửa hàng.</p>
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