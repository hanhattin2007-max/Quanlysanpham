<?php
require_once 'ham_dung_chung.php';

if (daDangNhap()) {
    header('Location: ' . (laAdmin() ? 'index.php' : 'banhang.php'));
    exit;
}

$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen = trim($_POST['ho_ten'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $xacNhanMatKhau = $_POST['xac_nhan_mat_khau'] ?? '';

    if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
        $loi = 'Phiên đăng ký không hợp lệ. Vui lòng tải lại trang và thử lại.';
    } elseif ($hoTen === '' || strlen($hoTen) > 100 || strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loi = 'Vui lòng nhập họ tên và email hợp lệ.';
    } elseif (strlen($password) < 8) {
        $loi = 'Mật khẩu phải có ít nhất 8 ký tự.';
    } elseif ($password !== $xacNhanMatKhau) {
        $loi = 'Mật khẩu xác nhận không khớp.';
    } else {
        $stmt = $conn->prepare('SELECT MaTaiKhoan FROM TaiKhoan WHERE Email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $emailDaTonTai = $stmt->get_result()->fetch_assoc();

        if ($emailDaTonTai) {
            $loi = 'Email này đã được đăng ký.';
        } else {
            $matKhauMaHoa = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO TaiKhoan (HoTen, Email, MatKhau, VaiTro) VALUES (?, ?, ?, 'user')");
            $stmt->bind_param('sss', $hoTen, $email, $matKhauMaHoa);
            $stmt->execute();

            session_regenerate_id(true);
            $_SESSION['tai_khoan_id'] = (int) $conn->insert_id;
            $_SESSION['ho_ten'] = $hoTen;
            $_SESSION['vai_tro'] = 'user';
            $trangSauDangNhap = $_SESSION['sau_dang_nhap'] ?? '';
            unset($_SESSION['sau_dang_nhap']);
            header('Location: ' . ($trangSauDangNhap === 'thanh_toan.php' ? 'thanh_toan.php' : 'banhang.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký | NovaPhone</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'thanh_dau.php'; ?>
    <main class="container py-5" style="max-width: 560px;">
        <section class="card shadow-sm border-0 p-4">
            <h1 class="h3 mb-2">Tạo tài khoản người dùng</h1>
            <p class="text-secondary mb-4">Tài khoản đăng ký có quyền mua sắm; chỉ quản trị viên mới được quản lý sản phẩm.</p>
            <?php if ($loi !== ''): ?>
                <div class="alert alert-danger" role="alert"><?php echo e($loi); ?></div>
            <?php endif; ?>
            <form method="POST" action="dang_ky.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                <div class="mb-3">
                    <label class="form-label" for="ho_ten">Họ tên</label>
                    <input class="form-control" id="ho_ten" name="ho_ten" maxlength="100" value="<?php echo e($_POST['ho_ten'] ?? ''); ?>" autocomplete="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" value="<?php echo e($_POST['email'] ?? ''); ?>" autocomplete="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                    <div class="form-text">Ít nhất 8 ký tự.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="xac_nhan_mat_khau">Nhập lại mật khẩu</label>
                    <input class="form-control" id="xac_nhan_mat_khau" name="xac_nhan_mat_khau" type="password" minlength="8" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Đăng ký</button>
            </form>
            <p class="mt-3 mb-0 text-center">Đã có tài khoản? <a href="dang_nhap.php">Đăng nhập</a></p>
        </section>
    </main>
</body>
</html>
