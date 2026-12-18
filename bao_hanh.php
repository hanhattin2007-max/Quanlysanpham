<?php
require_once 'ham_dung_chung.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chính sách bảo hành | iPhone House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dich_vu.css">
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="service-main">
        <div class="container">
            <section class="service-hero">
                <span class="service-kicker">An tâm sử dụng</span>
                <h1 class="service-title">Chính sách bảo hành iPhone</h1>
                <p class="service-lead">Thông tin bảo hành tham khảo giúp khách hàng hiểu rõ quyền lợi, điều kiện tiếp nhận và cách kiểm tra tình trạng máy.</p>
            </section>

            <section class="service-grid">
                <article class="service-card">
                    <div class="service-number">01</div>
                    <h2 class="h4">Bảo hành chính hãng</h2>
                    <p>Máy đủ điều kiện bảo hành được tiếp nhận theo quy định của hãng, tùy theo tem bảo hành, số seri và lịch sử kích hoạt.</p>
                </article>
                <article class="service-card">
                    <div class="service-number">02</div>
                    <h2 class="h4">Kiểm tra trước khi nhận</h2>
                    <p>Khách hàng được hướng dẫn kiểm tra ngoại hình, nguồn, cảm ứng, camera, loa, microphone và các chức năng cơ bản.</p>
                </article>
                <article class="service-card">
                    <div class="service-number">03</div>
                    <h2 class="h4">Hỗ trợ tiếp nhận</h2>
                    <p>Cửa hàng hỗ trợ kiểm tra sơ bộ, lập phiếu và hướng dẫn khách hàng tới trung tâm bảo hành phù hợp.</p>
                </article>
            </section>

            <section class="service-panel">
                <h2>Điều kiện tiếp nhận bảo hành</h2>
                <div class="service-table">
                    <table class="table align-middle">
                        <tbody>
                            <tr><th>Thiết bị</th><td>Máy còn nguyên tem, không bị tháo mở hoặc can thiệp linh kiện ngoài quy định.</td></tr>
                            <tr><th>Số seri</th><td>Số seri trên máy, hộp và hệ thống phải khớp nhau.</td></tr>
                            <tr><th>Lỗi kỹ thuật</th><td>Lỗi phát sinh trong quá trình sử dụng bình thường, không do va đập hoặc nước vào.</td></tr>
                            <tr><th>Phụ kiện</th><td>Cáp, củ sạc và phụ kiện đi kèm được bảo hành theo điều kiện riêng của từng sản phẩm.</td></tr>
                            <tr><th>Không thuộc bảo hành</th><td>Vỡ màn hình, cong vênh, cháy nổ, tiếp xúc chất lỏng, tự ý sửa chữa hoặc xóa số seri.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="service-note">Thông tin này là trang tham khảo. Thời gian và phạm vi bảo hành cuối cùng phụ thuộc vào tình trạng máy và chính sách của hãng tại thời điểm tiếp nhận.</div>
            </section>

            <div class="service-footer"><a href="banhang.php">← Quay lại cửa hàng</a></div>
        </div>
    </main>
</body>
</html>
