<?php
require_once 'ham_dung_chung.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thu cũ lên đời | iPhone House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dich_vu.css">
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="service-main">
        <div class="container">
            <section class="service-hero">
                <span class="service-kicker">Đổi mới dễ dàng</span>
                <h1 class="service-title">Thu cũ lên đời iPhone</h1>
                <p class="service-lead">Mang chiếc iPhone cũ đến cửa hàng để được kiểm tra và nhận mức hỗ trợ lên đời. Quy trình minh bạch, nhanh chóng và không phát sinh phí kiểm tra.</p>
            </section>

            <section class="service-panel">
                <h2>Quy trình thu cũ lên đời</h2>
                <div class="service-grid service-steps">
                    <article class="service-step"><h2 class="h5">Đăng ký kiểm tra</h2><p>Cho biết dòng máy, dung lượng, tình trạng và thời gian bạn muốn đến cửa hàng.</p></article>
                    <article class="service-step"><h2 class="h5">Kiểm tra thực tế</h2><p>Kiểm tra nguồn, màn hình, pin, camera, Face ID, iCloud và tình trạng phần cứng.</p></article>
                    <article class="service-step"><h2 class="h5">Nhận báo giá</h2><p>Cửa hàng báo giá thu cũ và mức hỗ trợ lên đời theo tình trạng máy thực tế.</p></article>
                </div>
            </section>

            <section class="service-grid">
                <article class="service-card">
                    <div class="service-number">A</div>
                    <h2 class="h4">Máy đạt điều kiện</h2>
                    <p>Máy còn nguồn, không khóa tài khoản, không bị mở máy, không lỗi phần cứng nặng và có thể kiểm tra được.</p>
                </article>
                <article class="service-card">
                    <div class="service-number">B</div>
                    <h2 class="h4">Tình trạng ảnh hưởng giá</h2>
                    <p>Màn hình, pin, camera, vỏ, loa, Face ID và mức độ trầy xước có thể làm thay đổi giá thu cũ.</p>
                </article>
                <article class="service-card">
                    <div class="service-number">C</div>
                    <h2 class="h4">Chuẩn bị trước khi tới</h2>
                    <p>Sao lưu dữ liệu, đăng xuất iCloud, tắt Find My và mang theo sạc hoặc phụ kiện nếu có.</p>
                </article>
            </section>

            <section class="service-panel">
                <h2>Cách tính mức hỗ trợ tham khảo</h2>
                <div class="service-table">
                    <table class="table align-middle">
                        <tbody>
                            <tr><th>Giá thu cũ</th><td>Dựa trên dòng máy, dung lượng, tình trạng và thời điểm kiểm tra.</td></tr>
                            <tr><th>Hỗ trợ lên đời</th><td>Áp dụng theo chương trình đang diễn ra và mẫu iPhone khách hàng chọn.</td></tr>
                            <tr><th>Giá cuối</th><td>Giá máy mới − giá thu cũ − hỗ trợ lên đời = số tiền khách hàng thanh toán.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="service-note">Giá thu cũ chỉ được xác nhận sau khi kiểm tra máy trực tiếp. Cửa hàng không thu máy bị khóa tài khoản hoặc không thể xác minh nguồn gốc.</div>
            </section>

            <div class="service-footer"><a href="banhang.php">← Quay lại cửa hàng</a></div>
        </div>
    </main>
</body>
</html>
