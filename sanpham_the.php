<div class="col-6 col-md-4 col-lg-3">
    <div class="card product-card h-100">
        <?php if (!empty($product['HinhAnh'])): ?>
            <img class="card-img-top product-image" src="<?php echo e($product['HinhAnh']); ?>" alt="<?php echo e($product['TenSP']); ?>">
        <?php else: ?>
            <div class="product-image d-flex align-items-center justify-content-center text-muted">Chưa có ảnh</div>
        <?php endif; ?>
        <div class="card-body d-flex flex-column">
            <p class="text-muted mb-1">Mã: <?php echo e($product['MaSP']); ?></p>
            <h3 class="h6 product-name mb-2"><?php echo e($product['TenSP']); ?></h3>
            <p class="text-danger fw-bold fs-5 mb-2"><?php echo number_format($product['DonGia']); ?> đ</p>
            <p class="text-muted small mb-3">Còn <?php echo e($product['SoLuong']); ?> sản phẩm</p>
            <form class="mt-auto d-grid gap-2" method="POST" action="gio_hang.php">
                <input type="hidden" name="masp" value="<?php echo e($product['MaSP']); ?>">
                <button class="btn btn-primary" type="submit" name="action" value="buy">Mua ngay</button>
                <button class="btn btn-outline-primary" type="submit" name="action" value="add">Thêm vào giỏ</button>
            </form>
        </div>
    </div>
</div>