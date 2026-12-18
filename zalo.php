<?php
require_once 'ham_dung_chung.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thông tin Zalo | iPhone House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --zalo-blue: #0068ff;
            --zalo-sky: #eaf3ff;
            --ink: #202124;
            --muted: #687789;
            --line: #e5e7eb;
        }

        body {
            margin: 0;
            background: #f5f7fb;
            color: var(--ink);
            font-family: "Manrope", sans-serif;
        }

        .zalo-main {
            min-height: calc(100vh - 76px);
            padding: 34px 0 62px;
        }

        .zalo-card {
            max-width: 680px;
            margin: 0 auto;
            overflow: hidden;
            border: 1px solid #dde4ee;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 16px 45px rgba(24, 30, 45, .10);
        }

        .zalo-card-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 22px;
            border-bottom: 1px solid var(--line);
            font-size: 1.1rem;
            font-weight: 800;
        }

        .zalo-close {
            color: #747a83;
            font-size: 1.8rem;
            font-weight: 400;
            line-height: 1;
            text-decoration: none;
        }

        .zalo-cover {
            height: 210px;
            background:
                linear-gradient(105deg, rgba(0, 104, 255, .10), rgba(0, 104, 255, .04)),
                url("uploads/phone-store-reference.png") center 48% / cover;
        }

        .zalo-profile {
            position: relative;
            padding: 0 24px 24px;
        }

        .zalo-avatar {
            width: 104px;
            height: 104px;
            display: grid;
            place-items: center;
            margin-top: -52px;
            border: 5px solid #fff;
            border-radius: 50%;
            background: linear-gradient(145deg, #2aa5ff, #0068ff);
            color: #fff;
            font-size: 2.35rem;
            font-weight: 800;
            box-shadow: 0 8px 24px rgba(0, 104, 255, .22);
        }

        .zalo-name {
            margin: 14px 0 4px;
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .zalo-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--muted);
            font-size: .82rem;
            font-weight: 700;
        }

        .zalo-tag::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
        }

        .zalo-info {
            margin-top: 24px;
            padding-top: 22px;
            border-top: 1px solid var(--line);
        }

        .zalo-info h2 {
            margin: 0 0 18px;
            font-size: 1.06rem;
            font-weight: 800;
        }

        .zalo-info-grid {
            display: grid;
            grid-template-columns: 150px minmax(0, 1fr);
            gap: 14px 18px;
            margin: 0;
        }

        .zalo-info-grid dt {
            color: var(--muted);
            font-size: .88rem;
            font-weight: 600;
        }

        .zalo-info-grid dd {
            margin: 0;
            color: var(--ink);
            font-size: .92rem;
            font-weight: 700;
        }

        .zalo-note {
            margin: 20px 0 0;
            padding: 13px 15px;
            border-radius: 10px;
            background: var(--zalo-sky);
            color: #506785;
            font-size: .82rem;
            line-height: 1.55;
        }

        .zalo-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .zalo-button,
        .shop-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 9px;
            font-weight: 800;
            text-decoration: none;
            transition: transform .16s ease, box-shadow .16s ease;
        }

        .zalo-button {
            background: var(--zalo-blue);
            color: #fff;
            box-shadow: 0 7px 18px rgba(0, 104, 255, .24);
        }

        .zalo-button:hover {
            transform: translateY(-2px);
            color: #fff;
            box-shadow: 0 10px 24px rgba(0, 104, 255, .32);
        }

        .shop-button {
            border: 1px solid #dde1e7;
            color: var(--ink);
        }

        .shop-button:hover {
            color: #f56820;
        }

        .zalo-footer-note {
            max-width: 680px;
            margin: 14px auto 0;
            color: #8a8e95;
            font-size: .78rem;
            text-align: center;
        }

        @media (max-width: 575.98px) {
            .zalo-main {
                padding: 14px 0 42px;
            }

            .zalo-card {
                border-radius: 0;
            }

            .zalo-cover {
                height: 170px;
            }

            .zalo-profile {
                padding: 0 18px 22px;
            }

            .zalo-avatar {
                width: 92px;
                height: 92px;
                margin-top: -46px;
                font-size: 2rem;
            }

            .zalo-info-grid {
                grid-template-columns: 115px minmax(0, 1fr);
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="zalo-main">
        <div class="container">
            <section class="zalo-card" aria-label="Thông tin tài khoản Zalo">
                <div class="zalo-card-title">
                    <span>Thông tin tài khoản</span>
                    <a class="zalo-close" href="banhang.php" aria-label="Đóng và quay lại cửa hàng">&times;</a>
                </div>
                <div class="zalo-cover" role="img" aria-label="Ảnh bìa cửa hàng iPhone House"></div>
                <div class="zalo-profile">
                    <div class="zalo-avatar" aria-hidden="true">TH</div>
                    <h1 class="zalo-name">Tín Hà</h1>
                    <span class="zalo-tag">Nhân viên tư vấn iPhone House</span>

                    <div class="zalo-info">
                        <h2>Thông tin cá nhân</h2>
                        <dl class="zalo-info-grid">
                            <dt>Giới tính</dt>
                            <dd>Nam</dd>
                            <dt>Ngày sinh</dt>
                            <dd>24 tháng 06, 2005</dd>
                            <dt>Điện thoại</dt>
                            <dd>+84 395 189 627</dd>
                            <dt>Chỉ ban bè</dt>
                            <dd>Chỉ bạn bè có lưu số mới xem được thông tin này.</dd>
                        </dl>
                        <p class="zalo-note">Nhắn tin qua Zalo để được tư vấn máy, kiểm tra giá, tồn kho và hỗ trợ đặt hàng nhanh.</p>
                    </div>

                    <div class="zalo-actions">
                        <a class="zalo-button" href="https://zalo.me/84395189627" target="_blank" rel="noopener noreferrer">Nhắn tin Zalo</a>
                        <a class="shop-button" href="banhang.php">Quay lại cửa hàng</a>
                    </div>
                </div>
            </section>
            <p class="zalo-footer-note">Thông tin liên hệ của cửa hàng. Nhấn nút Zalo để mở cuộc trò chuyện trực tiếp.</p>
        </div>
    </main>
</body>
</html>
