<?php
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function guiEmailThongBaoDonHang($conn, $maDonHang, &$loi)
{
    $duongDanCauHinh = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'gmail_config.php';
    $cauHinh = is_file($duongDanCauHinh) ? require $duongDanCauHinh : [];
    if (!is_array($cauHinh)) {
        $loi = 'File cấu hình Gmail không hợp lệ.';
        return false;
    }

    $cacEmailAdmin = $cauHinh['recipient_emails']
        ?? [$cauHinh['recipient_email'] ?? 'hanhattin2007@gmail.com'];
    $taiKhoanGmail = $cauHinh['sender_email'] ?? (getenv('GMAIL_SMTP_USERNAME') ?: 'trungtt.25ite@vku.udn.vn');
    $matKhauUngDung = $cauHinh['app_password'] ?? '';
    if (!is_string($matKhauUngDung) || trim($matKhauUngDung) === '') {
        $matKhauUngDung = getenv('GMAIL_APP_PASSWORD');
    }
    $matKhauUngDung = is_string($matKhauUngDung) ? preg_replace('/\s+/', '', $matKhauUngDung) : '';

    if (!is_array($cacEmailAdmin) || !$cacEmailAdmin || !filter_var($taiKhoanGmail, FILTER_VALIDATE_EMAIL)) {
        $loi = 'Địa chỉ email gửi hoặc nhận không hợp lệ.';
        return false;
    }
    foreach ($cacEmailAdmin as $emailAdmin) {
        if (!is_string($emailAdmin) || !filter_var($emailAdmin, FILTER_VALIDATE_EMAIL)) {
            $loi = 'Danh sách email nhận thông báo có địa chỉ không hợp lệ.';
            return false;
        }
    }
    $cacEmailAdmin = array_values(array_unique($cacEmailAdmin));
    if ($matKhauUngDung === '') {
        $loi = 'Chưa cấu hình biến môi trường GMAIL_APP_PASSWORD.';
        return false;
    }

    $stmt = $conn->prepare('SELECT MaDonHang, TenNguoiNhan, EmailNguoiNhan, SoDienThoai, DiaChi, QuanHuyen, TinhThanh, GhiChu, PhuongThucThanhToan, TongTien, NgayDat FROM DonHang WHERE MaDonHang = ?');
    $stmt->bind_param('i', $maDonHang);
    $stmt->execute();
    $donHang = $stmt->get_result()->fetch_assoc();
    if (!$donHang) {
        $loi = 'Không tìm thấy đơn hàng cần gửi thông báo.';
        return false;
    }

    $stmt = $conn->prepare('SELECT MaSP, TenSP, DonGia, SoLuong FROM ChiTietDonHang WHERE MaDonHang = ? ORDER BY MaChiTiet');
    $stmt->bind_param('i', $maDonHang);
    $stmt->execute();
    $chiTiet = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if (!$chiTiet) {
        $loi = 'Đơn hàng không có sản phẩm để gửi thông báo.';
        return false;
    }

    $maHienThi = 'DH-' . str_pad((string) $donHang['MaDonHang'], 8, '0', STR_PAD_LEFT);
    $cacPhuongThuc = [
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'bank' => 'Chuyển khoản ngân hàng',
        'wallet' => 'Ví điện tử',
    ];
    $cacDongSanPham = '';
    $cacDongVanBan = [];
    foreach ($chiTiet as $sanPham) {
        $thanhTien = (float) $sanPham['DonGia'] * (int) $sanPham['SoLuong'];
        $cacDongSanPham .= '<tr>'
            . '<td style="padding:8px;border-bottom:1px solid #e5e7eb">' . htmlspecialchars($sanPham['TenSP'], ENT_QUOTES, 'UTF-8') . ' <span style="color:#6b7280">(' . htmlspecialchars($sanPham['MaSP'], ENT_QUOTES, 'UTF-8') . ')</span></td>'
            . '<td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:center">' . (int) $sanPham['SoLuong'] . '</td>'
            . '<td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right">' . number_format((float) $sanPham['DonGia']) . ' đ</td>'
            . '<td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right">' . number_format($thanhTien) . ' đ</td>'
            . '</tr>';
        $cacDongVanBan[] = $sanPham['TenSP'] . ' (' . $sanPham['MaSP'] . ') x ' . (int) $sanPham['SoLuong'] . ' - ' . number_format($thanhTien) . ' đ';
    }

    $diaChi = htmlspecialchars($donHang['DiaChi'], ENT_QUOTES, 'UTF-8')
        . ', ' . htmlspecialchars($donHang['QuanHuyen'], ENT_QUOTES, 'UTF-8')
        . ', ' . htmlspecialchars($donHang['TinhThanh'], ENT_QUOTES, 'UTF-8');
    $ghiChu = trim($donHang['GhiChu']) !== ''
        ? nl2br(htmlspecialchars($donHang['GhiChu'], ENT_QUOTES, 'UTF-8'))
        : 'Không có';
    $phuongThucThanhToan = $cacPhuongThuc[$donHang['PhuongThucThanhToan']] ?? $donHang['PhuongThucThanhToan'];

    $mail = new PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $taiKhoanGmail;
    $mail->Password = $matKhauUngDung;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->Timeout = 15;
    $mail->setFrom($taiKhoanGmail, 'NovaPhone - Thông báo đơn hàng');
    foreach ($cacEmailAdmin as $emailAdmin) {
        $mail->addAddress($emailAdmin);
    }
    $mail->Subject = 'Đơn hàng mới ' . $maHienThi . ' - NovaPhone';
    $mail->isHTML(true);
    $mail->Body = '<div style="font-family:Arial,sans-serif;color:#1d2b3b;max-width:680px;margin:auto">'
        . '<h2 style="color:#164a91">Có đơn hàng mới</h2>'
        . '<p>Mã đơn hàng: <strong>' . $maHienThi . '</strong></p>'
        . '<h3>Thông tin khách hàng</h3>'
        . '<p><strong>Họ tên:</strong> ' . htmlspecialchars($donHang['TenNguoiNhan'], ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Email:</strong> ' . htmlspecialchars($donHang['EmailNguoiNhan'], ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Số điện thoại:</strong> ' . htmlspecialchars($donHang['SoDienThoai'], ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Địa chỉ:</strong> ' . $diaChi . '</p>'
        . '<h3>Sản phẩm đặt mua</h3>'
        . '<table style="width:100%;border-collapse:collapse"><thead><tr>'
        . '<th style="padding:8px;text-align:left;background:#f3f6fa">Sản phẩm</th>'
        . '<th style="padding:8px;text-align:center;background:#f3f6fa">SL</th>'
        . '<th style="padding:8px;text-align:right;background:#f3f6fa">Đơn giá</th>'
        . '<th style="padding:8px;text-align:right;background:#f3f6fa">Thành tiền</th>'
        . '</tr></thead><tbody>' . $cacDongSanPham . '</tbody></table>'
        . '<p><strong>Thanh toán:</strong> ' . htmlspecialchars($phuongThucThanhToan, ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Ghi chú:</strong> ' . $ghiChu . '</p>'
        . '<p style="font-size:18px"><strong>Tổng tiền: ' . number_format((float) $donHang['TongTien']) . ' đ</strong></p>'
        . '<p style="color:#6b7280">Đặt lúc: ' . htmlspecialchars($donHang['NgayDat'], ENT_QUOTES, 'UTF-8') . '</p>'
        . '</div>';
    $mail->AltBody = "Có đơn hàng mới $maHienThi\n"
        . "Khách hàng: {$donHang['TenNguoiNhan']}\n"
        . "Email: {$donHang['EmailNguoiNhan']}\n"
        . "Điện thoại: {$donHang['SoDienThoai']}\n"
        . "Địa chỉ: {$donHang['DiaChi']}, {$donHang['QuanHuyen']}, {$donHang['TinhThanh']}\n"
        . implode("\n", $cacDongVanBan) . "\n"
        . 'Thanh toán: ' . $phuongThucThanhToan . "\n"
        . 'Tổng tiền: ' . number_format((float) $donHang['TongTien']) . " đ";

    try {
        $mail->send();
        return true;
    } catch (Exception $exception) {
        $loi = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $exception->getMessage();
        return false;
    }
}
