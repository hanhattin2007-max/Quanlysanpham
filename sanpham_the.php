<div class="col-6 col-md-4 col-lg-3">
    <div class="card product-card h-100">
        <?php if (!empty($product['HinhAnh'])): ?>
            <img class="card-img-top product-image" src="<?php echo e($product['HinhAnh']); ?>" alt="<?php echo e($product['TenSP']); ?>">
        <?php else: ?>
            <div class="product-image d-flex align-items-center justify-content-center text-primary" aria-label="Ảnh iPhone đang cập nhật">
                <svg width="92" height="132" viewBox="0 0 92 132" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="13" y="3" width="66" height="126" rx="13" fill="#e8f1fb" stroke="currentColor" stroke-width="3"/>
                    <rect x="21" y="17" width="50" height="92" rx="5" fill="#fff" stroke="currentColor" stroke-width="2"/>
                    <circle cx="46" cy="119" r="4" fill="currentColor"/>
                    <circle cx="46" cy="10" r="2" fill="currentColor"/>
                </svg>
            </div>
        <?php endif; ?>
        <div class="card-body d-flex flex-column">
            <p class="text-muted mb-1">Mã: <?php echo e($product['MaSP']); ?></p>
            <h3 class="h6 product-name mb-2"><?php echo e($product['TenSP']); ?></h3>
            <p class="text-danger fw-bold fs-5 mb-2"><?php echo number_format($product['DonGia']); ?> đ</p>
            <p class="text-muted small mb-3">Còn <?php echo e($product['SoLuong']); ?> máy</p>
            <form class="mt-auto d-grid gap-2" method="POST" action="gio_hang.php">
                <input type="hidden" name="masp" value="<?php echo e($product['MaSP']); ?>">
                <button class="btn btn-primary" type="submit" name="action" value="buy">Mua ngay</button>
                <button class="btn btn-outline-primary" type="submit" name="action" value="add">Thêm vào giỏ</button>
            </form>
        </div>
    </div>
</div>