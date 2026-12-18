<?php
require_once 'ham_dung_chung.php';

if (daDangNhap()) {
    header('Location: ' . (laAdmin() ? 'index.php' : 'banhang.php'));
    exit;
}

$loiDangNhap = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
        $loiDangNhap = 'Phiên đăng nhập không hợp lệ. Vui lòng tải lại trang và thử lại.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $stmt = $conn->prepare('SELECT MaTaiKhoan, HoTen, MatKhau, VaiTro, TrangThai FROM TaiKhoan WHERE Email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $taiKhoan = $stmt->get_result()->fetch_assoc();

        if ($taiKhoan && (int) $taiKhoan['TrangThai'] === 1 && password_verify($password, $taiKhoan['MatKhau'])) {
            session_regenerate_id(true);
            $_SESSION['tai_khoan_id'] = (int) $taiKhoan['MaTaiKhoan'];
            $_SESSION['ho_ten'] = $taiKhoan['HoTen'];
            $_SESSION['vai_tro'] = $taiKhoan['VaiTro'];
            $trangSauDangNhap = $_SESSION['sau_dang_nhap'] ?? '';
            unset($_SESSION['sau_dang_nhap']);
            $trangDen = $taiKhoan['VaiTro'] === 'admin'
                ? 'index.php'
                : ($trangSauDangNhap === 'thanh_toan.php' ? 'thanh_toan.php' : 'banhang.php');
            header('Location: ' . $trangDen);
            exit;
        }

        $loiDangNhap = 'Email hoặc mật khẩu không chính xác.';
    }
}

$daCoAdmin = soLuongAdmin() > 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | NovaPhone</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink: #1d2b3b; --muted: #718096; --blue: #164a91; --blue-dark: #102b4c; --line: #e2e8ef; }
        * { letter-spacing: 0; }
        body { min-height: 100vh; display: flex; flex-direction: column; background-color: #f3f6fa; background-image: linear-gradient(#e9eef4 1px, transparent 1px), linear-gradient(90deg, #e9eef4 1px, transparent 1px); background-size: 34px 34px; color: var(--ink); font-family: "Manrope", sans-serif; font-size: 16px; }
        .login-header { background: rgba(255, 255, 255, .96); border-bottom: 1px solid var(--line); }
        .login-header .container { min-height: 76px; }
        .brand-mark { width: 42px; height: 42px; display: inline-grid; place-items: center; border-radius: 10px; background: var(--blue); color: #fff; font-size: .95rem; font-weight: 800; }
        .brand-name { color: var(--blue-dark); font-size: 1.4rem; font-weight: 800; }
        .login-main { flex: 1; display: grid; place-items: center; padding: 48px 16px; }
        .login-panel { width: min(100%, 460px); padding: 38px; border: 1px solid var(--line); border-radius: 8px; background: #fff; box-shadow: 0 18px 48px rgba(16, 43, 76, .08); }
        .login-mark { width: 48px; height: 48px; display: grid; place-items: center; border-radius: 12px; background: #e9f1fb; color: var(--blue); font-size: 1.35rem; font-weight: 800; }
        .login-panel h1 { margin: 20px 0 8px; color: var(--blue-dark); font-size: 2rem; font-weight: 800; }
        .login-intro { margin-bottom: 28px; color: var(--muted); line-height: 1.6; }
        .form-label { margin-bottom: 8px; font-size: .95rem; font-weight: 700; }
        .form-control { min-height: 48px; border-color: #d7e0e9; }
        .form-control:focus { border-color: #6a94c8; box-shadow: 0 0 0 .2rem rgba(22, 74, 145, .12); }
        .password-wrap { position: relative; }
        .password-wrap .form-control { padding-right: 76px; }
        .password-toggle { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); border: 0; background: transparent; color: var(--blue); font-size: .88rem; font-weight: 700; }
        .login-options { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 18px 0 22px; font-size: .9rem; }
        .login-options a, .login-footer a { color: var(--blue); font-weight: 700; text-decoration: none; }
        .login-options a:hover, .login-footer a:hover { text-decoration: underline; }
        .login-submit { min-height: 50px; background: var(--blue); border-color: var(--blue); font-weight: 800; }
        .login-submit:hover { background: #123d78; border-color: #123d78; }
        .login-status { min-height: 24px; margin: 14px 0 0; color: #9a5c19; font-size: .88rem; }
        .login-footer { padding: 18px 12px 24px; color: var(--muted); font-size: .9rem; text-align: center; }
        @media (max-width: 575.98px) { .login-panel { padding: 28px 22px; } .login-panel h1 { font-size: 1.75rem; } .login-options { align-items: flex-start; flex-direction: column; } }
    </style>
</head>
<body>
    <header class="login-header">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="banhang.php" aria-label="NovaPhone - Trang chủ">
                <span class="brand-mark">NP</span><span class="brand-name">NovaPhone</span>
            </a>
            <a class="btn btn-outline-primary" href="banhang.php">Về cửa hàng</a>
        </div>
    </header>
    <main class="login-main">
        <section class="login-panel" aria-labelledby="loginTitle">
            <div class="login-mark" aria-hidden="true">NP</div>
            <h1 id="loginTitle">Chào mừng trở lại</h1>
            <p class="login-intro">Đăng nhập vào tài khoản NovaPhone của bạn.</p>
            <form id="loginForm" method="POST" action="dang_nhap.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                <?php if ($loiDangNhap !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?php echo e($loiDangNhap); ?></div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" placeholder="ten@example.com" autocomplete="email" required>
                </div>
                <div>
                    <label class="form-label" for="password">Mật khẩu</label>
                    <div class="password-wrap">
                        <input class="form-control" id="password" name="password" type="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                        <button class="password-toggle" id="togglePassword" type="button" aria-controls="password" aria-pressed="false">Hiện</button>
                    </div>
                </div>
                <div class="login-options">
                    <span>Chưa có tài khoản?</span>
                    <a href="dang_ky.php">Đăng ký người dùng</a>
                </div>
                <button class="btn btn-primary login-submit w-100" type="submit">Đăng nhập</button>
                <?php if (!$daCoAdmin): ?>
                    <p class="mt-3 mb-0 text-center"><a href="tao_admin.php">Thiết lập tài khoản quản trị đầu tiên</a></p>
                <?php endif; ?>
            </form>
        </section>
    </main>
    <footer class="login-footer">
        Cần hỗ trợ? <a href="mailto:trungqh27@gmail.com">trungqh27@gmail.com</a>
    </footer>
    <script>
        var passwordInput = document.getElementById('password');
        var passwordToggle = document.getElementById('togglePassword');
        passwordToggle.addEventListener('click', function () {
            var showingPassword = passwordInput.type === 'password';
            passwordInput.type = showingPassword ? 'text' : 'password';
            passwordToggle.textContent = showingPassword ? 'Ẩn' : 'Hiện';
            passwordToggle.setAttribute('aria-pressed', showingPassword ? 'true' : 'false');
        });

    </script>
</body>
</html>