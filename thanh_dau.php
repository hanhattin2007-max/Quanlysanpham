<nav class="navbar navbar-expand-lg bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="banhang.php" aria-label="iPhone House - Trang chủ">
            <span class="d-inline-flex align-items-center justify-content-center text-white fw-bold" style="width: 42px; height: 42px; background: #f56820; border-radius: 10px;">iP</span>
            <span style="color: #202124; font-size: 1.25rem;">iPhone House</span>
        </a>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <a class="nav-link" href="banhang.php">Cửa hàng</a>
            <?php if (daDangNhap() && !laAdmin()): ?>
                <a class="nav-link" href="don_hang_cua_toi.php">Đơn hàng của tôi</a>
            <?php endif; ?>
            <?php if (laAdmin()): ?>
                <a class="nav-link" href="doanh_so.php">Doanh số</a>
                <a class="nav-link" href="quan_ly_don_hang.php">Quản lý đơn hàng</a>
                <a class="btn btn-sm btn-outline-primary" href="index.php">Quản lý sản phẩm</a>
                <a class="btn btn-sm btn-outline-primary" href="quan_ly_nguoi_dung.php">Quản lý người dùng</a>
            <?php endif; ?>
            <?php if (daDangNhap()): ?>
                <span class="text-secondary small"><?php echo e($_SESSION['ho_ten'] ?? ''); ?> · <?php echo laAdmin() ? 'Quản trị viên' : 'Người dùng'; ?></span>
                <form method="POST" action="dang_xuat.php" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Đăng xuất</button>
                </form>
            <?php else: ?>
                <a class="nav-link" href="dang_nhap.php">Đăng nhập</a>
                <a class="btn btn-sm btn-outline-primary" href="dang_ky.php">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</nav>