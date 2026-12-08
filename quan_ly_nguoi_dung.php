<?php
require_once 'ham_dung_chung.php';
yeuCauAdmin();

$tuKhoa = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$tuKhoaSql = '%' . $tuKhoa . '%';
$stmt = $conn->prepare('SELECT MaTaiKhoan, HoTen, Email, VaiTro, TrangThai, NgayTao FROM TaiKhoan WHERE HoTen LIKE ? OR Email LIKE ? ORDER BY NgayTao DESC, MaTaiKhoan DESC');
$stmt->bind_param('ss', $tuKhoaSql, $tuKhoaSql);
$stmt->execute();
$taiKhoanList = $stmt->get_result();
$thongBao = $_SESSION['thongbao_quan_ly'] ?? null;
unset($_SESSION['thongbao_quan_ly']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý người dùng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'thanh_dau.php'; ?>
    <main class="container py-4 py-lg-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <p class="text-primary small fw-bold text-uppercase mb-1">Khu vực quản trị</p>
                <h1 class="h2 mb-1">Quản lý người dùng</h1>
                <p class="text-secondary mb-0">Tìm tài khoản, thay đổi vai trò, khóa hoặc xóa tài khoản.</p>
            </div>
            <a href="index.php" class="btn btn-outline-primary">Quản lý sản phẩm</a>
        </div>

        <?php if ($thongBao !== null): ?>
            <div class="alert alert-<?php echo e($thongBao['loai']); ?>" role="alert"><?php echo e($thongBao['noi_dung']); ?></div>
        <?php endif; ?>

        <form class="card card-body mb-3" method="GET" action="quan_ly_nguoi_dung.php">
            <label class="form-label fw-semibold" for="q">Tìm theo họ tên hoặc email</label>
            <div class="input-group">
                <input class="form-control" id="q" name="q" value="<?php echo e($tuKhoa); ?>" placeholder="Nhập tên hoặc email">
                <button class="btn btn-primary" type="submit">Tìm kiếm</button>
                <?php if ($tuKhoa !== ''): ?>
                    <a class="btn btn-outline-secondary" href="quan_ly_nguoi_dung.php">Xóa tìm kiếm</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tài khoản</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th class="text-end pe-3">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($taiKhoanList->num_rows === 0): ?>
                            <tr><td class="text-center text-secondary p-4" colspan="5">Không tìm thấy tài khoản.</td></tr>
                        <?php endif; ?>
                        <?php while ($taiKhoan = $taiKhoanList->fetch_assoc()): ?>
                            <?php $laTaiKhoanHienTai = (int) $taiKhoan['MaTaiKhoan'] === (int) $_SESSION['tai_khoan_id']; ?>
                            <tr>
                                <td class="ps-3">
                                    <strong class="d-block"><?php echo e($taiKhoan['HoTen']); ?></strong>
                                    <span class="text-secondary small"><?php echo e($taiKhoan['Email']); ?></span>
                                    <?php if ($laTaiKhoanHienTai): ?><span class="badge text-bg-info ms-1">Bạn</span><?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $taiKhoan['VaiTro'] === 'admin' ? 'text-bg-primary' : 'text-bg-secondary'; ?>">
                                        <?php echo $taiKhoan['VaiTro'] === 'admin' ? 'Admin' : 'Người dùng'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo (int) $taiKhoan['TrangThai'] === 1 ? 'text-bg-success' : 'text-bg-danger'; ?>">
                                        <?php echo (int) $taiKhoan['TrangThai'] === 1 ? 'Hoạt động' : 'Đã khóa'; ?>
                                    </span>
                                </td>
                                <td><?php echo e(date('d/m/Y H:i', strtotime($taiKhoan['NgayTao']))); ?></td>
                                <td class="text-end pe-3">
                                    <?php if ($laTaiKhoanHienTai): ?>
                                        <span class="small text-secondary">Không thể tự sửa</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap justify-content-end gap-2">
                                            <form method="POST" action="quan_ly_nguoi_dung_xl.php" class="d-flex gap-1">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                                <input type="hidden" name="ma_tai_khoan" value="<?php echo (int) $taiKhoan['MaTaiKhoan']; ?>">
                                                <input type="hidden" name="q" value="<?php echo e($tuKhoa); ?>">
                                                <input type="hidden" name="action" value="change_role">
                                                <select class="form-select form-select-sm" name="vai_tro" aria-label="Vai trò của <?php echo e($taiKhoan['Email']); ?>">
                                                    <option value="user" <?php echo $taiKhoan['VaiTro'] === 'user' ? 'selected' : ''; ?>>Người dùng</option>
                                                    <option value="admin" <?php echo $taiKhoan['VaiTro'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                                <button class="btn btn-sm btn-outline-primary" type="submit">Lưu</button>
                                            </form>
                                            <form method="POST" action="quan_ly_nguoi_dung_xl.php">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                                <input type="hidden" name="ma_tai_khoan" value="<?php echo (int) $taiKhoan['MaTaiKhoan']; ?>">
                                                <input type="hidden" name="q" value="<?php echo e($tuKhoa); ?>">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <button class="btn btn-sm btn-outline-warning" type="submit">
                                                    <?php echo (int) $taiKhoan['TrangThai'] === 1 ? 'Khóa' : 'Mở khóa'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" action="quan_ly_nguoi_dung_xl.php" onsubmit="return confirm('Xóa vĩnh viễn tài khoản này?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(tokenCsrf()); ?>">
                                                <input type="hidden" name="ma_tai_khoan" value="<?php echo (int) $taiKhoan['MaTaiKhoan']; ?>">
                                                <input type="hidden" name="q" value="<?php echo e($tuKhoa); ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
