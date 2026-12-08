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
    TrangThai ENUM('moi', 'dang_xu_ly', 'hoan_tat', 'da_huy') NOT NULL DEFAULT 'moi',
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
