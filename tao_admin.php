<?php
require_once 'ham_dung_chung.php';

if (soLuongAdmin() > 0) {
    http_response_code(403);
    exit('Tài khoản quản trị đã được thiết lập.');
}

$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen = trim($_POST['ho_ten'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $xacNhanMatKhau = $_POST['xac_nhan_mat_khau'] ?? '';

    if (!kiemTraCsrf($_POST['csrf_token'] ?? null)) {
        $loi = 'Phiên thiết lập không hợp lệ. Vui lòng tải lại trang và thử lại.';
    } elseif ($hoTen === '' || strlen($hoTen) > 100 || strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loi = 'Vui lòng nhập họ tên và email hợp lệ.';
    } elseif (strlen($password) < 12) {
        $loi = 'Mật khẩu quản trị phải có ít nhất 12 ký tự.';
    } elseif ($password !== $xacNhanMatKhau) {
        $loi = 'Mật khẩu xác nhận không khớp.';
    } else {
        $lockResult = $conn->query("SELECT GET_LOCK('dulieu_first_admin_setup', 5) AS DaKhoa");
        if ((int) $lockResult->fetch_assoc()['DaKhoa'] !== 1) {
            $loi = 'Không thể khóa thiết lập tài khoản lúc này. Vui lòng thử lại.';
        } else {
            try {
                if (soLuongAdmin() > 0) {
                    $loi = 'Tài khoản quản trị vừa được thiết lập. Hãy đăng nhập.';
                } else {
                    $emailStmt = $conn->prepare('SELECT MaTaiKhoan FROM TaiKhoan WHERE Email = ?');
                    $emailStmt->bind_param('s', $email);
                    $emailStmt->execute();
                    if ($emailStmt->get_result()->fetch_assoc()) {
                        $loi = 'Email này đã được đăng ký. Hãy dùng email khác.';
                    } else {
                        $stmt = $conn->prepare("INSERT INTO TaiKhoan (HoTen, Email, MatKhau, VaiTro) VALUES (?, ?, ?, 'admin')");
                        $matKhauMaHoa = password_hash($password, PASSWORD_DEFAULT);
                        $stmt->bind_param('sss', $hoTen, $email, $matKhauMaHoa);
                        $stmt->execute();

                        session_regenerate_id(true);
                        $_SESSION['tai_khoan_id'] = (int) $conn->insert_id;
                        $_SESSION['ho_ten'] = $hoTen;
                        $_SESSION['vai_tro'] = 'admin';
                        header('Location: index.php');
                        exit;
                    }
                }
            } finally {
                $conn->query("SELECT RELEASE_LOCK('dulieu_first_admin_setup')");
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thiết lập quản trị viên | NovaPhone</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5" style="max-width: 560px;">
        <section class="card shadow-sm border-0 p-4">
            <h1 class="h3 mb-2">Thiết lập quản trị viên đầu tiên</h1>
            <p class="text-secondary mb-4">Chỉ dùng được khi hệ thống chưa có tài khoản quản trị. Hãy đặt mật khẩu mạnh từ 12 ký tự.</p>
            <?php if ($loi !== ''): ?>
                <div class="alert alert-danger" role="alert"><?php echo e($loi); ?></div>
            <?php endif; ?>
            <form method="POST" action="tao_admin.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                <div class="mb-3">
                    <label class="form-label" for="ho_ten">Họ tên</label>
                    <input class="form-control" id="ho_ten" name="ho_ten" maxlength="100" value="<?php echo e($_POST['ho_ten'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email quản trị</label>
                    <input class="form-control" id="email" name="email" type="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="12" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="xac_nhan_mat_khau">Nhập lại mật khẩu</label>
                    <input class="form-control" id="xac_nhan_mat_khau" name="xac_nhan_mat_khau" type="password" minlength="12" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Tạo quản trị viên</button>
            </form>
        </section>
    </main>
</body>
</html>
