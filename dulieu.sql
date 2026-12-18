CREATE DATABASE IF NOT EXISTS dulieu
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE dulieu;

CREATE TABLE IF NOT EXISTS SanPham (
    MaSP VARCHAR(20) NOT NULL,
    TenSP VARCHAR(150) NOT NULL,
    SoLuong INT NOT NULL DEFAULT 0,
    DonGia DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    HinhAnh VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (MaSP)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO SanPham (MaSP, TenSP, SoLuong, DonGia, HinhAnh) VALUES
    ('SP01', 'iPhone 15 128GB', 129, 19990000, NULL),
    ('SP02', 'iPhone 15 Pro 128GB', 80, 27990000, NULL),
    ('SP03', 'iPhone 15 Pro Max 256GB', 100, 34990000, NULL),
    ('SP04', 'iPhone 15 Plus 128GB', 120, 22990000, NULL),
    ('SP05', 'iPhone 14 128GB', 70, 16990000, NULL),
    ('SP06', 'iPhone 14 Pro 128GB', 45, 23990000, NULL),
    ('SP07', 'iPhone 14 Plus 128GB', 160, 19990000, NULL),
    ('SP08', 'iPhone 13 128GB', 140, 14990000, NULL),
    ('SP09', 'iPhone 13 Pro 128GB', 115, 18990000, NULL),
    ('SP10', 'iPhone 13 mini 128GB', 90, 13990000, NULL),
    ('SP11', 'iPhone 12 64GB', 75, 10990000, NULL),
    ('SP12', 'iPhone 12 Pro 128GB', 95, 15990000, NULL),
    ('SP13', 'iPhone 11 64GB', 110, 8990000, NULL),
    ('SP14', 'iPhone SE 2022 64GB', 130, 9990000, NULL),
    ('SP15', 'iPhone 16 128GB', 60, 22990000, NULL),
    ('SP16', 'iPhone 16 Plus 128GB', 55, 25990000, NULL),
    ('SP17', 'iPhone 16 Pro 128GB', 85, 28990000, NULL),
    ('SP18', 'iPhone 16 Pro Max 256GB', 65, 34990000, NULL),
    ('SP19', 'iPhone 14 Pro Max 128GB', 78, 26990000, NULL),
    ('SP20', 'iPhone 15 256GB', 150, 22990000, NULL),
    ('SP21', 'iPhone 16e 128GB', 40, 17990000, NULL)
ON DUPLICATE KEY UPDATE
    TenSP = VALUES(TenSP),
    SoLuong = VALUES(SoLuong),
    DonGia = VALUES(DonGia),
    HinhAnh = NULL;

CREATE TABLE IF NOT EXISTS TaiKhoan (
    MaTaiKhoan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    HoTen VARCHAR(100) NOT NULL,
    Email VARCHAR(191) NOT NULL,
    MatKhau VARCHAR(255) NOT NULL,
    VaiTro ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    TrangThai TINYINT(1) NOT NULL DEFAULT 1,
    NgayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaTaiKhoan),
    UNIQUE KEY uq_taikhoan_email (Email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE TaiKhoan
    ADD COLUMN IF NOT EXISTS TrangThai TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS DonHang (
    MaDonHang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaTaiKhoan INT UNSIGNED DEFAULT NULL,
    TenNguoiNhan VARCHAR(100) NOT NULL,
    EmailNguoiNhan VARCHAR(191) NOT NULL,
    SoDienThoai VARCHAR(20) NOT NULL,
    DiaChi VARCHAR(255) NOT NULL,
    QuanHuyen VARCHAR(100) NOT NULL,
    TinhThanh VARCHAR(100) NOT NULL,
    GhiChu TEXT DEFAULT NULL,
    PhuongThucGiaoHang ENUM('home') NOT NULL DEFAULT 'home',
    PhuongThucThanhToan ENUM('cod', 'bank', 'wallet') NOT NULL DEFAULT 'cod',
    TongTien DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    TrangThai ENUM('moi', 'da_xac_nhan', 'dang_van_chuyen', 'da_giao', 'khong_xac_nhan', 'da_huy') NOT NULL DEFAULT 'moi',
    TrangThaiEmail ENUM('cho_gui', 'da_gui', 'that_bai') NOT NULL DEFAULT 'cho_gui',
    EmailGuiLuc TIMESTAMP NULL DEFAULT NULL,
    NgayDat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaDonHang),
    KEY idx_donhang_taikhoan (MaTaiKhoan),
    KEY idx_donhang_ngaydat (NgayDat),
    CONSTRAINT fk_donhang_taikhoan
        FOREIGN KEY (MaTaiKhoan) REFERENCES TaiKhoan (MaTaiKhoan)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ChiTietDonHang (
    MaChiTiet BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaDonHang BIGINT UNSIGNED NOT NULL,
    MaSP VARCHAR(20) NOT NULL,
    TenSP VARCHAR(150) NOT NULL,
    DonGia DECIMAL(15, 2) NOT NULL,
    SoLuong INT UNSIGNED NOT NULL,
    PRIMARY KEY (MaChiTiet),
    KEY idx_chitiet_donhang (MaDonHang),
    CONSTRAINT fk_chitiet_donhang
        FOREIGN KEY (MaDonHang) REFERENCES DonHang (MaDonHang)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE DonHang
    ADD COLUMN IF NOT EXISTS TrangThaiEmail ENUM('cho_gui', 'da_gui', 'that_bai') NOT NULL DEFAULT 'cho_gui',
    ADD COLUMN IF NOT EXISTS EmailGuiLuc TIMESTAMP NULL DEFAULT NULL;

UPDATE DonHang
SET TrangThai = CASE
    WHEN TrangThai = 'dang_xu_ly' THEN 'da_xac_nhan'
    WHEN TrangThai = 'hoan_tat' THEN 'da_giao'
    ELSE TrangThai
END;

ALTER TABLE DonHang
    MODIFY COLUMN TrangThai ENUM('moi', 'da_xac_nhan', 'dang_van_chuyen', 'da_giao', 'khong_xac_nhan', 'da_huy') NOT NULL DEFAULT 'moi';
