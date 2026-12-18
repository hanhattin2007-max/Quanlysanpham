<?php
require_once 'ham_dung_chung.php';

$bangGia = [
    'iPhone 11' => [
        ['iPhone 11 64GB', 8990000],
        ['iPhone 11 128GB', 9990000],
        ['iPhone 11 Pro 64GB', 12990000],
        ['iPhone 11 Pro Max 64GB', 14990000],
    ],
    'iPhone 12' => [
        ['iPhone 12 64GB', 10990000],
        ['iPhone 12 128GB', 11990000],
        ['iPhone 12 Pro 128GB', 15990000],
        ['iPhone 12 Pro Max 128GB', 17990000],
    ],
    'iPhone 13' => [
        ['iPhone 13 mini 128GB', 13990000],
        ['iPhone 13 128GB', 14990000],
        ['iPhone 13 Pro 128GB', 18990000],
        ['iPhone 13 Pro Max 128GB', 20990000],
    ],
    'iPhone 14' => [
        ['iPhone 14 128GB', 16990000],
        ['iPhone 14 Plus 128GB', 19990000],
        ['iPhone 14 Pro 128GB', 23990000],
        ['iPhone 14 Pro Max 128GB', 26990000],
    ],
    'iPhone 15' => [
        ['iPhone 15 128GB', 19990000],
        ['iPhone 15 Plus 128GB', 22990000],
        ['iPhone 15 Pro 128GB', 27990000],
        ['iPhone 15 Pro Max 256GB', 34990000],
    ],
    'iPhone 16' => [
        ['iPhone 16 128GB', 22990000],
        ['iPhone 16 Plus 128GB', 25990000],
        ['iPhone 16 Pro 128GB', 28990000],
        ['iPhone 16 Pro Max 256GB', 34990000],
    ],
    'iPhone 17' => [
        ['iPhone 17 128GB', 24990000],
        ['iPhone 17 Plus 128GB', 27990000],
        ['iPhone 17 Pro 256GB', 31990000],
        ['iPhone 17 Pro Max 256GB', 36990000],
    ],
    'iPhone 18' => [
        ['iPhone 18 128GB', 26990000],
        ['iPhone 18 Plus 128GB', 29990000],
        ['iPhone 18 Pro 256GB', 33990000],
        ['iPhone 18 Pro Max 256GB', 38990000],
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bảng giá iPhone 11–18 | iPhone House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dich_vu.css">
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="service-main">
        <div class="container">
            <section class="service-hero">
                <span class="service-kicker">Giá tham khảo</span>
                <h1 class="service-title">Bảng giá iPhone từ 11 đến 18</h1>
                <p class="service-lead">Tổng hợp giá tham khảo theo từng dòng máy và dung lượng. Giá thực tế có thể thay đổi theo màu, dung lượng, chương trình ưu đãi và tình trạng hàng.</p>
            </section>

            <section class="service-panel">
                <h2>Danh sách giá theo seri</h2>
                <div class="service-table">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Dòng máy</th>
                                <th>Mẫu iPhone</th>
                                <th>Dung lượng</th>
                                <th>Giá tham khảo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bangGia as $seri => $cacMau): ?>
                                <?php foreach ($cacMau as $index => $mau): ?>
                                    <?php preg_match('/(\d+GB)$/', $mau[0], $dungLuong); ?>
                                    <tr>
                                        <td><?php echo $index === 0 ? '<strong>' . e($seri) . '</strong>' : ''; ?></td>
                                        <td><?php echo e($mau[0]); ?></td>
                                        <td><?php echo e($dungLuong[1] ?? 'Theo cấu hình'); ?></td>
                                        <td class="price-highlight"><?php echo number_format($mau[1], 0, ',', '.'); ?> đ</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="service-note">Giá trên mang tính tham khảo. Vui lòng liên hệ cửa hàng để nhận báo giá chính xác và kiểm tra tồn kho trước khi đặt hàng.</div>
            </section>

            <div class="service-footer"><a href="banhang.php">← Quay lại cửa hàng</a></div>
        </div>
    </main>
</body>
</html>
