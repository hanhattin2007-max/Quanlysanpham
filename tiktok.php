<?php
require_once 'ham_dung_chung.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TikTok iPhone House | 10nghinam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #17191c;
            --muted: #6e7480;
            --line: #e9e9e9;
            --orange: #f56820;
            --pink: #fe2c55;
            --cyan: #25f4ee;
        }

        body {
            margin: 0;
            background: #f7f7f8;
            color: var(--ink);
            font-family: "Manrope", sans-serif;
        }

        .tiktok-main {
            min-height: calc(100vh - 76px);
            padding: 34px 0 62px;
        }

        .profile-shell {
            max-width: 760px;
            margin: 0 auto;
            padding: 32px 28px 0;
            border: 1px solid var(--line);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 16px 45px rgba(24, 30, 45, .08);
        }

        .profile-top {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .profile-avatar {
            width: 112px;
            height: 112px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            border: 4px solid #fff;
            border-radius: 50%;
            background:
                linear-gradient(145deg, rgba(37, 244, 238, .82), rgba(254, 44, 85, .84)),
                url("uploads/phone-store-reference.png") center / cover;
            color: #fff;
            font-size: 2.2rem;
            font-weight: 800;
            box-shadow: 0 0 0 2px #e8e8e8, 0 8px 24px rgba(0, 0, 0, .12);
        }

        .profile-name {
            margin: 0 0 3px;
            font-size: clamp(1.55rem, 5vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -.04em;
        }

        .profile-user {
            margin: 0;
            color: var(--muted);
            font-size: .96rem;
            font-weight: 600;
        }

        .profile-stats {
            display: flex;
            gap: 34px;
            margin: 26px 0 20px;
        }

        .profile-stat {
            display: flex;
            flex-direction: column;
            color: var(--muted);
            font-size: .82rem;
        }

        .profile-stat strong {
            color: var(--ink);
            font-size: 1.14rem;
            font-weight: 800;
        }

        .profile-bio {
            max-width: 580px;
            margin: 0;
            color: #4f535b;
            line-height: 1.65;
        }

        .profile-bio strong {
            color: var(--ink);
        }

        .profile-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 22px 0 26px;
        }

        .tiktok-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 9px;
            background: var(--pink);
            color: #fff;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 7px 18px rgba(254, 44, 85, .24);
            transition: transform .16s ease, box-shadow .16s ease;
        }

        .tiktok-button:hover {
            transform: translateY(-2px);
            color: #fff;
            box-shadow: 0 10px 24px rgba(254, 44, 85, .32);
        }

        .shop-button {
            display: inline-flex;
            align-items: center;
            min-height: 44px;
            padding: 10px 18px;
            border: 1px solid #dedede;
            border-radius: 9px;
            color: var(--ink);
            font-weight: 800;
            text-decoration: none;
        }

        .shop-button:hover {
            color: var(--orange);
        }

        .profile-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border-top: 1px solid var(--line);
        }

        .profile-tab {
            position: relative;
            padding: 15px 8px 13px;
            color: #8a8e95;
            font-size: .84rem;
            font-weight: 800;
            text-align: center;
        }

        .profile-tab.active {
            color: var(--ink);
        }

        .profile-tab.active::after {
            content: "";
            position: absolute;
            right: 22%;
            bottom: 0;
            left: 22%;
            height: 3px;
            border-radius: 3px 3px 0 0;
            background: var(--ink);
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 3px;
            margin: 0 -28px;
            padding: 3px 0 0;
            background: #fff;
        }

        .video-card {
            position: relative;
            overflow: hidden;
            aspect-ratio: 3 / 4;
            background: #eee;
        }

        .video-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .28s ease;
        }

        .video-card:hover img {
            transform: scale(1.055);
        }

        .video-card::after {
            content: "";
            position: absolute;
            inset: 55% 0 0;
            background: linear-gradient(transparent, rgba(0, 0, 0, .68));
            pointer-events: none;
        }

        .video-caption {
            position: absolute;
            z-index: 1;
            right: 12px;
            bottom: 10px;
            left: 12px;
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .video-views {
            display: block;
            margin-top: 5px;
            font-size: .72rem;
            opacity: .92;
        }

        .profile-note {
            max-width: 760px;
            margin: 16px auto 0;
            color: #8a8e95;
            font-size: .78rem;
            text-align: center;
        }

        @media (max-width: 575.98px) {
            .tiktok-main {
                padding: 14px 0 42px;
            }

            .profile-shell {
                padding: 24px 16px 0;
                border-radius: 0;
            }

            .profile-top {
                align-items: flex-start;
                gap: 16px;
            }

            .profile-avatar {
                width: 86px;
                height: 86px;
                font-size: 1.7rem;
            }

            .profile-stats {
                justify-content: space-between;
                gap: 12px;
            }

            .profile-stat {
                font-size: .72rem;
            }

            .profile-stat strong {
                font-size: 1rem;
            }

            .video-grid {
                margin: 0 -16px;
            }

            .video-caption {
                right: 8px;
                bottom: 8px;
                left: 8px;
                font-size: .68rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'thanh_dau.php'; ?>
    <main class="tiktok-main">
        <div class="container">
            <section class="profile-shell" aria-label="Hồ sơ TikTok iPhone House">
                <div class="profile-top">
                    <div class="profile-avatar" aria-hidden="true">10</div>
                    <div>
                        <h1 class="profile-name">10nghinam</h1>
                        <p class="profile-user">@tinha2406 · TikTok cửa hàng</p>
                    </div>
                </div>

                <div class="profile-stats" aria-label="Thống kê hồ sơ">
                    <span class="profile-stat"><strong>230</strong>Đã follow</span>
                    <span class="profile-stat"><strong>186</strong>Follower</span>
                    <span class="profile-stat"><strong>985</strong>Thích</span>
                    <span class="profile-stat"><strong>494</strong>Bài đăng</span>
                </div>

                <p class="profile-bio">
                    <strong>iPhone House - Cửa hàng iPhone chính hãng.</strong><br>
                    Video thật về máy mới, giá hôm nay, so sánh cấu hình và mẹo chọn iPhone phù hợp. Nhắn tin để được tư vấn nhanh.
                </p>

                <div class="profile-actions">
                    <a class="tiktok-button" href="https://www.tiktok.com/@tinha2406" target="_blank" rel="noopener noreferrer">
                        Xem TikTok của cửa hàng
                    </a>
                    <a class="shop-button" href="banhang.php">Quay lại cửa hàng</a>
                </div>

                <div class="profile-tabs" aria-label="Danh mục nội dung">
                    <span class="profile-tab active">Bài đăng</span>
                    <span class="profile-tab">Bộ sưu tập</span>
                    <span class="profile-tab">Thích</span>
                </div>

                <div class="video-grid">
                    <article class="video-card">
                        <img src="uploads/iphone-banner-15.png" alt="iPhone mới nhất" loading="lazy">
                        <span class="video-caption">Mở hộp iPhone mới nhất<span class="video-views">▶ 31,9K lượt xem</span></span>
                    </article>
                    <article class="video-card">
                        <img src="uploads/iphone-banner-16.png" alt="So sánh iPhone" loading="lazy">
                        <span class="video-caption">So sánh giá iPhone hôm nay<span class="video-views">▶ 188,3K lượt xem</span></span>
                    </article>
                    <article class="video-card">
                        <img src="uploads/iphone-banner-17.png" alt="iPhone dung lượng cao" loading="lazy">
                        <span class="video-caption">Máy dung lượng cao - giá tốt<span class="video-views">▶ 806,6K lượt xem</span></span>
                    </article>
                    <article class="video-card">
                        <img src="uploads/iphone-banner-18.png" alt="Giá iPhone mới" loading="lazy">
                        <span class="video-caption">Bảng giá iPhone cập nhật<span class="video-views">▶ 264,2K lượt xem</span></span>
                    </article>
                    <article class="video-card">
                        <img src="uploads/phone-hero.svg" alt="iPhone màu xanh" loading="lazy">
                        <span class="video-caption">Chọn iPhone theo màu sắc<span class="video-views">▶ 92,4K lượt xem</span></span>
                    </article>
                    <article class="video-card">
                        <img src="uploads/phone-store-reference.png" alt="iPhone chính hãng" loading="lazy">
                        <span class="video-caption">Mua iPhone chính hãng, an tâm<span class="video-views">▶ 128,7K lượt xem</span></span>
                    </article>
                </div>
            </section>
            <p class="profile-note">Nội dung minh họa trong trang cửa hàng. Nhấn nút phía trên để xem video thực tế trên TikTok.</p>
        </div>
    </main>
</body>
</html>
