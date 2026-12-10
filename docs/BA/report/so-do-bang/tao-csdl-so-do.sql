-- CSDL Tiệm Ăn Vặt theo mục 2.11 báo cáo: 81 bảng, MariaDB 10.4+ / MySQL 8, InnoDB, utf8mb4
-- Sinh tự động từ mô hình dữ liệu của báo cáo; chạy trên database trống.
DROP DATABASE IF EXISTS `tiem_an_vat_so_do`;
CREATE DATABASE `tiem_an_vat_so_do` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `tiem_an_vat_so_do`;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `TaiKhoan` (
  `MaTaiKhoan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã tài khoản',
  `HoTen` VARCHAR(255) NOT NULL COMMENT 'Họ và tên',
  `ThuDienTu` VARCHAR(150) NOT NULL UNIQUE COMMENT 'Địa chỉ thư điện tử',
  `SoDienThoai` VARCHAR(20) NULL COMMENT 'Số điện thoại',
  `MatKhauBam` VARCHAR(255) NULL COMMENT 'Mật khẩu đã băm',
  `AnhDaiDien` VARCHAR(500) NULL COMMENT 'Ảnh đại diện',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'hoat_dong' COMMENT 'Trạng thái',
  `NgayKhoaDangNhap` DATETIME NULL COMMENT 'Thời điểm khoá đăng nhập',
  `MaMoKhoaBam` CHAR(64) NULL UNIQUE COMMENT 'Mã mở khoá đã băm',
  `HanMoKhoa` DATETIME NULL COMMENT 'Hạn của mã mở khoá',
  `NgayXacMinh` DATETIME NULL COMMENT 'Thời điểm xác minh email',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tài khoản';

CREATE TABLE `KhachHang` (
  `MaKhachHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khách hàng',
  `MaHang` BIGINT UNSIGNED NULL COMMENT 'Mã hạng thành viên',
  `TatThuDonHang` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Tắt email thông báo đơn',
  `SoLanBomHang` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần bom hàng',
  `NgayKhoaBinhLuan` DATETIME NULL COMMENT 'Thời điểm khoá quyền bình luận',
  `LyDoKhoaBinhLuan` VARCHAR(255) NULL COMMENT 'Lý do khoá quyền bình luận',
  `NguoiKhoaBinhLuan` BIGINT UNSIGNED NULL COMMENT 'Người khoá quyền bình luận',
  PRIMARY KEY (`MaKhachHang`),
  CONSTRAINT `fk_KhachHang_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `TaiKhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_KhachHang_MaHang` FOREIGN KEY (`MaHang`) REFERENCES `HangThanhVien` (`MaHang`),
  CONSTRAINT `fk_KhachHang_NguoiKhoaBinhLuan` FOREIGN KEY (`NguoiKhoaBinhLuan`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Khách hàng';

CREATE TABLE `NhanVien` (
  `MaNhanVien` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nhân viên',
  `MaVaiTro` BIGINT UNSIGNED NOT NULL COMMENT 'Mã vai trò',
  `NgayVaoLam` DATETIME NULL COMMENT 'Ngày vào làm',
  PRIMARY KEY (`MaNhanVien`),
  CONSTRAINT `fk_NhanVien_MaNhanVien` FOREIGN KEY (`MaNhanVien`) REFERENCES `TaiKhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_NhanVien_MaVaiTro` FOREIGN KEY (`MaVaiTro`) REFERENCES `VaiTro` (`MaVaiTro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhân viên';

CREATE TABLE `VaiTro` (
  `MaVaiTro` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã vai trò',
  `KyHieu` VARCHAR(40) NOT NULL UNIQUE COMMENT 'Ký hiệu nghiệp vụ',
  `TenVaiTro` VARCHAR(255) NOT NULL COMMENT 'Tên vai trò',
  PRIMARY KEY (`MaVaiTro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Vai trò';

CREATE TABLE `DiaChiNhanHang` (
  `MaDiaChi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã địa chỉ',
  `MaKhachHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khách hàng',
  `MaKhuVuc` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khu vực',
  `TenNguoiNhan` VARCHAR(255) NOT NULL COMMENT 'Tên người nhận hàng',
  `SoDienThoai` VARCHAR(20) NOT NULL COMMENT 'Số điện thoại',
  `DiaChi` VARCHAR(255) NOT NULL COMMENT 'Địa chỉ',
  `MacDinh` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Mặc định',
  PRIMARY KEY (`MaDiaChi`),
  CONSTRAINT `fk_DiaChiNhanHang_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_DiaChiNhanHang_MaKhuVuc` FOREIGN KEY (`MaKhuVuc`) REFERENCES `KhuVucGiaoHang` (`MaKhuVuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Địa chỉ nhận hàng';

CREATE TABLE `KhuVucGiaoHang` (
  `MaKhuVuc` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã khu vực',
  `TenKhuVuc` VARCHAR(255) NOT NULL COMMENT 'Tên khu vực',
  `PhiGiaoHang` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí giao hàng',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaKhuVuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Khu vực giao hàng';

CREATE TABLE `DanhMuc` (
  `MaDanhMuc` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã danh mục',
  `MaDanhMucCha` BIGINT UNSIGNED NULL COMMENT 'Mã danh mục cha',
  `TenDanhMuc` VARCHAR(255) NOT NULL COMMENT 'Tên danh mục',
  `DuongDan` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Đường dẫn',
  `Anh` VARCHAR(500) NULL COMMENT 'Ảnh',
  `ThuTu` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Thứ tự',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaDanhMuc`),
  CONSTRAINT `fk_DanhMuc_MaDanhMucCha` FOREIGN KEY (`MaDanhMucCha`) REFERENCES `DanhMuc` (`MaDanhMuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục';

CREATE TABLE `SanPham` (
  `MaSanPham` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã sản phẩm',
  `MaDanhMuc` BIGINT UNSIGNED NOT NULL COMMENT 'Mã danh mục',
  `TenSanPham` VARCHAR(255) NOT NULL COMMENT 'Tên sản phẩm',
  `DuongDan` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Đường dẫn',
  `MoTa` TEXT NULL COMMENT 'Mô tả',
  `GiaBan` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá bán',
  `GiaCu` BIGINT UNSIGNED NULL COMMENT 'Giá cũ',
  `Anh` VARCHAR(500) NULL COMMENT 'Ảnh',
  `MaMon` VARCHAR(20) NULL UNIQUE COMMENT 'Mã món',
  `LaCombo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Là combo',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'dang_ban' COMMENT 'Trạng thái',
  `SoPhanCon` INT UNSIGNED NULL COMMENT 'Số phần còn bán',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaSanPham`),
  CONSTRAINT `fk_SanPham_MaDanhMuc` FOREIGN KEY (`MaDanhMuc`) REFERENCES `DanhMuc` (`MaDanhMuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sản phẩm';

CREATE TABLE `NhomLuaChon` (
  `MaNhom` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nhóm',
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `TenNhom` VARCHAR(255) NOT NULL COMMENT 'Tên nhóm',
  `ChonToiThieu` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lựa chọn tối thiểu',
  `ChonToiDa` INT UNSIGNED NOT NULL COMMENT 'Số lựa chọn tối đa',
  PRIMARY KEY (`MaNhom`),
  CONSTRAINT `fk_NhomLuaChon_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhóm lựa chọn';

CREATE TABLE `PhuongAnLuaChon` (
  `MaLuaChon` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lựa chọn',
  `MaNhom` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nhóm',
  `TenLuaChon` VARCHAR(255) NOT NULL COMMENT 'Tên lựa chọn',
  `PhuThu` BIGINT NOT NULL DEFAULT 0 COMMENT 'Khoản chênh lệch giá lựa chọn',
  `ConSuDung` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Còn cho phép lựa chọn',
  PRIMARY KEY (`MaLuaChon`),
  CONSTRAINT `fk_PhuongAnLuaChon_MaNhom` FOREIGN KEY (`MaNhom`) REFERENCES `NhomLuaChon` (`MaNhom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phương án lựa chọn';

CREATE TABLE `NhanSanPham` (
  `MaNhan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nhãn',
  `TenNhan` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Tên nhãn',
  `DuongDan` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Đường dẫn',
  `ThuTu` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Thứ tự',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaNhan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhãn sản phẩm';

CREATE TABLE `GanNhan` (
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `MaNhan` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nhãn',
  PRIMARY KEY (`MaSanPham`, `MaNhan`),
  CONSTRAINT `fk_GanNhan_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`),
  CONSTRAINT `fk_GanNhan_MaNhan` FOREIGN KEY (`MaNhan`) REFERENCES `NhanSanPham` (`MaNhan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Gắn nhãn';

CREATE TABLE `KenhBan` (
  `MaKenh` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã kênh',
  `KyHieu` VARCHAR(40) NOT NULL UNIQUE COMMENT 'Ký hiệu nghiệp vụ',
  `TenKenh` VARCHAR(255) NOT NULL COMMENT 'Tên kênh',
  `Loai` VARCHAR(40) NOT NULL DEFAULT 'rieng' COMMENT 'Loại',
  `TyLePhi` DECIMAL(5,2) NOT NULL COMMENT 'Tỷ lệ phí (%)',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaKenh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kênh bán';

CREATE TABLE `KetNoiSan` (
  `MaKenh` BIGINT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `LoaiKetNoi` VARCHAR(30) NOT NULL COMMENT 'Bộ kết nối dùng cho sàn',
  `KhoaBiMat` VARCHAR(100) NOT NULL COMMENT 'Khoá bí mật',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang bật kết nối',
  `LanNhanCuoi` DATETIME NULL COMMENT 'Thời điểm nhận sự kiện gần nhất',
  `NguoiCapNhat` BIGINT UNSIGNED NULL COMMENT 'Người cập nhật',
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`MaKenh`),
  CONSTRAINT `fk_KetNoiSan_MaKenh` FOREIGN KEY (`MaKenh`) REFERENCES `KenhBan` (`MaKenh`),
  CONSTRAINT `fk_KetNoiSan_NguoiCapNhat` FOREIGN KEY (`NguoiCapNhat`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kết nối sàn';

CREATE TABLE `GiaTheoKenh` (
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `MaKenh` BIGINT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `GiaBan` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá bán',
  PRIMARY KEY (`MaSanPham`, `MaKenh`),
  CONSTRAINT `fk_GiaTheoKenh_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`),
  CONSTRAINT `fk_GiaTheoKenh_MaKenh` FOREIGN KEY (`MaKenh`) REFERENCES `KenhBan` (`MaKenh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giá theo kênh';

CREATE TABLE `DoiChieuSanPham` (
  `MaDoiChieu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi đối chiếu',
  `MaKenh` BIGINT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `MaSanPham` BIGINT UNSIGNED NULL COMMENT 'Mã sản phẩm',
  `MaSanPhamSan` VARCHAR(100) NOT NULL COMMENT 'Mã món trên sàn',
  `TenSanPhamSan` VARCHAR(255) NULL COMMENT 'Tên món trên sàn',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaDoiChieu`),
  UNIQUE KEY `uq_DoiChieuSanPham_1` (`MaKenh`, `MaSanPhamSan`),
  CONSTRAINT `fk_DoiChieuSanPham_MaKenh` FOREIGN KEY (`MaKenh`) REFERENCES `KenhBan` (`MaKenh`),
  CONSTRAINT `fk_DoiChieuSanPham_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đối chiếu sản phẩm';

CREATE TABLE `LanNhapGia` (
  `MaLanNhap` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lần nhập',
  `TenTep` VARCHAR(190) NOT NULL COMMENT 'Tên tệp CSV',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'xem_truoc' COMMENT 'Trạng thái',
  `SoDong` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số dòng đọc được',
  `SoDongDoiGia` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số món có giá mới',
  `SoDongLoi` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số dòng lỗi',
  `DuLieu` MEDIUMTEXT NOT NULL COMMENT 'Các dòng đã đọc',
  `NguoiTao` BIGINT UNSIGNED NULL COMMENT 'Người tải tệp',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayApDung` DATETIME NULL COMMENT 'Thời điểm áp dụng',
  PRIMARY KEY (`MaLanNhap`),
  CONSTRAINT `fk_LanNhapGia_NguoiTao` FOREIGN KEY (`NguoiTao`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lần nhập giá từ tệp';

CREATE TABLE `GioHang` (
  `MaGio` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã giỏ hàng',
  `MaKhachHang` BIGINT UNSIGNED NULL COMMENT 'Mã khách hàng',
  `MaPhienBam` CHAR(64) NULL UNIQUE COMMENT 'Mã phiên hoặc token đã băm',
  `HanSuDung` DATETIME NULL COMMENT 'Hạn sử dụng',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaGio`),
  CONSTRAINT `fk_GioHang_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giỏ hàng';

CREATE TABLE `ChiTietGioHang` (
  `MaDongGio` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng giỏ',
  `MaGio` BIGINT UNSIGNED NOT NULL COMMENT 'Mã giỏ hàng',
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `SoLuong` INT UNSIGNED NOT NULL COMMENT 'Số lượng',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`MaDongGio`),
  CONSTRAINT `fk_ChiTietGioHang_MaGio` FOREIGN KEY (`MaGio`) REFERENCES `GioHang` (`MaGio`),
  CONSTRAINT `fk_ChiTietGioHang_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết giỏ hàng';

CREATE TABLE `LuaChonGioHang` (
  `MaDongGio` BIGINT UNSIGNED NOT NULL COMMENT 'Mã dòng giỏ',
  `MaLuaChon` BIGINT UNSIGNED NOT NULL COMMENT 'Mã lựa chọn',
  PRIMARY KEY (`MaDongGio`, `MaLuaChon`),
  CONSTRAINT `fk_LuaChonGioHang_MaDongGio` FOREIGN KEY (`MaDongGio`) REFERENCES `ChiTietGioHang` (`MaDongGio`),
  CONSTRAINT `fk_LuaChonGioHang_MaLuaChon` FOREIGN KEY (`MaLuaChon`) REFERENCES `PhuongAnLuaChon` (`MaLuaChon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lựa chọn giỏ hàng';

CREATE TABLE `DonHang` (
  `MaDonHang` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã đơn hàng',
  `SoDon` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số đơn',
  `MaKhachHang` BIGINT UNSIGNED NULL COMMENT 'Mã khách hàng',
  `MaNhanVien` BIGINT UNSIGNED NULL COMMENT 'Mã nhân viên',
  `MaKenh` BIGINT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `MaDonSan` VARCHAR(100) NULL COMMENT 'Mã đơn trên sàn',
  `HinhThucNhan` VARCHAR(40) NOT NULL DEFAULT 'giao_tan_noi' COMMENT 'Hình thức nhận hàng',
  `SoBan` VARCHAR(20) NULL COMMENT 'Số bàn',
  `TenNguoiNhan` VARCHAR(255) NULL COMMENT 'Tên người nhận hàng',
  `DienThoaiNhan` VARCHAR(20) NULL COMMENT 'Điện thoại người nhận',
  `DiaChiGiao` VARCHAR(255) NULL COMMENT 'Địa chỉ giao',
  `MaKhuVuc` BIGINT UNSIGNED NULL COMMENT 'Mã khu vực',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `TamTinh` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tạm tính tiền hàng',
  `GiamKhuyenMai` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm theo chương trình',
  `GiamMa` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm giá do mã ưu đãi',
  `GiamHangThanhVien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm giá theo hạng thành viên',
  `PhiGiaoHang` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí giao hàng',
  `GiamPhiGiao` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm phí giao hàng',
  `PhiGiaoPhatSinh` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí giao phát sinh',
  `PhiKenh` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí kênh bán',
  `TongTien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tổng tiền',
  `PhuongThucThanhToan` VARCHAR(40) NOT NULL COMMENT 'Phương thức thanh toán',
  `TrangThaiThanhToan` VARCHAR(40) NOT NULL DEFAULT 'chua_thanh_toan' COMMENT 'Trạng thái thanh toán',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_xac_nhan' COMMENT 'Trạng thái',
  `LyDoHuy` TEXT NULL COMMENT 'Lý do huỷ',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`MaDonHang`),
  UNIQUE KEY `uq_DonHang_1` (`MaKenh`, `MaDonSan`),
  CONSTRAINT `fk_DonHang_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_DonHang_MaNhanVien` FOREIGN KEY (`MaNhanVien`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_DonHang_MaKenh` FOREIGN KEY (`MaKenh`) REFERENCES `KenhBan` (`MaKenh`),
  CONSTRAINT `fk_DonHang_MaKhuVuc` FOREIGN KEY (`MaKhuVuc`) REFERENCES `KhuVucGiaoHang` (`MaKhuVuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đơn hàng';

CREATE TABLE `ChiTietDonHang` (
  `MaDongDon` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng đơn',
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `MaMonSan` VARCHAR(100) NULL COMMENT 'Mã món trên sàn',
  `MaMonGiamGia` BIGINT UNSIGNED NULL COMMENT 'Mã món trong đợt giảm giá',
  `TenSanPham` VARCHAR(255) NOT NULL COMMENT 'Tên sản phẩm',
  `SoLuong` INT UNSIGNED NOT NULL COMMENT 'Số lượng',
  `SoPhanDaGiu` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số phần đã giữ',
  `DonGia` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Đơn giá tại lúc bán',
  `GiaVon` BIGINT UNSIGNED NULL COMMENT 'Giá vốn một phần lúc bán',
  `ThanhTien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Thành tiền dòng hàng',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  PRIMARY KEY (`MaDongDon`),
  CONSTRAINT `fk_ChiTietDonHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_ChiTietDonHang_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`),
  CONSTRAINT `fk_ChiTietDonHang_MaMonGiamGia` FOREIGN KEY (`MaMonGiamGia`) REFERENCES `MonGiamGiaNhanh` (`MaMonGiamGia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết đơn hàng';

CREATE TABLE `LuaChonDonHang` (
  `MaDongLuaChon` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng lựa chọn',
  `MaDongDon` BIGINT UNSIGNED NOT NULL COMMENT 'Mã dòng đơn',
  `MaLuaChon` BIGINT UNSIGNED NULL COMMENT 'Mã lựa chọn',
  `TenNhom` VARCHAR(255) NOT NULL COMMENT 'Tên nhóm',
  `TenLuaChon` VARCHAR(255) NOT NULL COMMENT 'Tên lựa chọn',
  `PhuThu` BIGINT NOT NULL DEFAULT 0 COMMENT 'Khoản chênh lệch giá lựa chọn',
  PRIMARY KEY (`MaDongLuaChon`),
  UNIQUE KEY `uq_LuaChonDonHang_1` (`MaDongDon`, `MaLuaChon`),
  CONSTRAINT `fk_LuaChonDonHang_MaDongDon` FOREIGN KEY (`MaDongDon`) REFERENCES `ChiTietDonHang` (`MaDongDon`),
  CONSTRAINT `fk_LuaChonDonHang_MaLuaChon` FOREIGN KEY (`MaLuaChon`) REFERENCES `PhuongAnLuaChon` (`MaLuaChon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lựa chọn đơn hàng';

CREATE TABLE `LichSuDonHang` (
  `MaLichSu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lịch sử',
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `NguoiThayDoi` BIGINT UNSIGNED NULL COMMENT 'Người thay đổi',
  `TrangThai` VARCHAR(40) NOT NULL COMMENT 'Trạng thái',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaLichSu`),
  CONSTRAINT `fk_LichSuDonHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_LichSuDonHang_NguoiThayDoi` FOREIGN KEY (`NguoiThayDoi`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lịch sử đơn hàng';

CREATE TABLE `SuKienDonSan` (
  `MaSuKien` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã sự kiện',
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `MaKenh` BIGINT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `Chieu` VARCHAR(10) NOT NULL COMMENT 'Chiều sự kiện',
  `Loai` VARCHAR(30) NOT NULL COMMENT 'Loại sự kiện',
  `DaChuyen` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Đã chuyển thành công',
  `GhiChu` VARCHAR(255) NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaSuKien`),
  CONSTRAINT `fk_SuKienDonSan_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_SuKienDonSan_MaKenh` FOREIGN KEY (`MaKenh`) REFERENCES `KenhBan` (`MaKenh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sự kiện đơn sàn';

CREATE TABLE `CaGiaoHang` (
  `MaCa` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã ca',
  `NguoiGiao` BIGINT UNSIGNED NOT NULL COMMENT 'Người giao hàng',
  `BatDau` DATETIME NOT NULL COMMENT 'Thời điểm vào ca',
  `KetThuc` DATETIME NULL COMMENT 'Thời điểm kết thúc ca',
  PRIMARY KEY (`MaCa`),
  CONSTRAINT `fk_CaGiaoHang_NguoiGiao` FOREIGN KEY (`NguoiGiao`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ca giao hàng';

CREATE TABLE `LuotGiaoHang` (
  `MaLuotGiao` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lượt giao',
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `NguoiGiao` BIGINT UNSIGNED NULL COMMENT 'Nhân viên giao hàng',
  `HangVanChuyen` VARCHAR(40) NULL COMMENT 'Hãng tài xế ngoài',
  `TenTaiXe` VARCHAR(100) NULL COMMENT 'Tên tài xế ngoài',
  `DienThoaiTaiXe` VARCHAR(20) NULL COMMENT 'Điện thoại tài xế ngoài',
  `PhiTaiXe` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí trả tài xế ngoài',
  `LanGiao` INT UNSIGNED NOT NULL COMMENT 'Lần giao',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'da_phan_cong' COMMENT 'Trạng thái',
  `NgayPhanCong` DATETIME NULL COMMENT 'Thời điểm phân công',
  `NgayLayHang` DATETIME NULL COMMENT 'Thời điểm lấy hàng',
  `NgayGiao` DATETIME NULL COMMENT 'Thời điểm giao thành công',
  `NgayKetThuc` DATETIME NULL COMMENT 'Thời điểm kết thúc',
  `LyDoThatBai` TEXT NULL COMMENT 'Lý do giao thất bại',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `TienThuHoNhan` BIGINT UNSIGNED NULL COMMENT 'Tiền thu hộ đã nhận từ tài xế ngoài',
  `NguoiNhanTien` BIGINT UNSIGNED NULL COMMENT 'Người nhận tiền thu hộ',
  `NgayNhanTien` DATETIME NULL COMMENT 'Thời điểm nhận tiền thu hộ',
  PRIMARY KEY (`MaLuotGiao`),
  UNIQUE KEY `uq_LuotGiaoHang_1` (`MaDonHang`, `LanGiao`),
  CONSTRAINT `fk_LuotGiaoHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_LuotGiaoHang_NguoiGiao` FOREIGN KEY (`NguoiGiao`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_LuotGiaoHang_NguoiNhanTien` FOREIGN KEY (`NguoiNhanTien`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lượt giao hàng';

CREATE TABLE `BanGiaoThuHo` (
  `MaBanGiao` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bán giao',
  `SoBienBan` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số biên bản',
  `NguoiGiao` BIGINT UNSIGNED NOT NULL COMMENT 'Nhân viên giao hàng',
  `NguoiNhan` BIGINT UNSIGNED NULL COMMENT 'Người nhận tiền',
  `TienThucNhan` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tiền thực nhận',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaBanGiao`),
  CONSTRAINT `fk_BanGiaoThuHo_NguoiGiao` FOREIGN KEY (`NguoiGiao`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_BanGiaoThuHo_NguoiNhan` FOREIGN KEY (`NguoiNhan`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bàn giao thu hộ';

CREATE TABLE `ChiTietBanGiao` (
  `MaBanGiao` BIGINT UNSIGNED NOT NULL COMMENT 'Mã bán giao',
  `MaDonHang` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT 'Mã đơn hàng',
  `SoTien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền',
  PRIMARY KEY (`MaBanGiao`, `MaDonHang`),
  CONSTRAINT `fk_ChiTietBanGiao_MaBanGiao` FOREIGN KEY (`MaBanGiao`) REFERENCES `BanGiaoThuHo` (`MaBanGiao`),
  CONSTRAINT `fk_ChiTietBanGiao_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết bàn giao';

CREATE TABLE `BomHang` (
  `MaBomHang` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lần bom hàng',
  `MaKhachHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khách hàng',
  `MaDonHang` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT 'Mã đơn hàng',
  `LyDo` VARCHAR(255) NOT NULL COMMENT 'Lý do',
  `NguoiGhiNhan` BIGINT UNSIGNED NULL COMMENT 'Người ghi nhận',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaBomHang`),
  CONSTRAINT `fk_BomHang_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_BomHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_BomHang_NguoiGhiNhan` FOREIGN KEY (`NguoiGhiNhan`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bom hàng';

CREATE TABLE `ThanhToan` (
  `MaThanhToan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thanh toán',
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `PhuongThuc` VARCHAR(40) NOT NULL COMMENT 'Phương thức thanh toán',
  `NoiDungChuyenKhoan` VARCHAR(255) NULL COMMENT 'Nội dung chuyển khoản',
  `SoTien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền',
  `TienDaNhan` BIGINT UNSIGNED NULL COMMENT 'Số tiền thực nhận',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_thanh_toan' COMMENT 'Trạng thái',
  `HanSuDung` DATETIME NULL COMMENT 'Hạn sử dụng',
  `NgayThongBao` DATETIME NULL COMMENT 'Thời điểm thông báo',
  `NgayThanhToan` DATETIME NULL COMMENT 'Thời điểm thanh toán',
  `NguoiXacNhan` BIGINT UNSIGNED NULL COMMENT 'Người xác nhận',
  `SoLanGoiCong` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần mở cổng thanh toán',
  `MaGiaoDichCong` VARCHAR(50) NULL COMMENT 'Mã giao dịch của cổng',
  `MaPhanHoiCong` VARCHAR(10) NULL COMMENT 'Mã phản hồi của cổng',
  `LyDoThatBai` VARCHAR(255) NULL COMMENT 'Lý do thất bại',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaThanhToan`),
  CONSTRAINT `fk_ThanhToan_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_ThanhToan_NguoiXacNhan` FOREIGN KEY (`NguoiXacNhan`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thanh toán';

CREATE TABLE `GiaoDichNganHang` (
  `MaGiaoDich` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã giao đích',
  `MaThanhToan` BIGINT UNSIGNED NULL COMMENT 'Mã thanh toán',
  `MaDonHang` BIGINT UNSIGNED NULL COMMENT 'Mã đơn hàng đoán được',
  `LyDoChuaKhop` VARCHAR(40) NULL COMMENT 'Lý do chưa khớp',
  `NhaCungCap` VARCHAR(255) NOT NULL COMMENT 'Nhà cung cấp dịch vụ',
  `MaGiaoDichNgoai` VARCHAR(100) NOT NULL COMMENT 'Mã giao dịch bên ngoài',
  `SoTien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền',
  `NoiDung` TEXT NULL COMMENT 'Nội dung',
  `NgayNhan` DATETIME NOT NULL COMMENT 'Thời điểm nhận',
  `DuLieuGoc` TEXT NULL COMMENT 'Dữ liệu thông báo gốc',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaGiaoDich`),
  UNIQUE KEY `uq_GiaoDichNganHang_1` (`NhaCungCap`, `MaGiaoDichNgoai`),
  CONSTRAINT `fk_GiaoDichNganHang_MaThanhToan` FOREIGN KEY (`MaThanhToan`) REFERENCES `ThanhToan` (`MaThanhToan`),
  CONSTRAINT `fk_GiaoDichNganHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giao dịch ngân hàng';

CREATE TABLE `DoiSoatKenh` (
  `MaDoiSoat` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi đối soát',
  `MaKenh` BIGINT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `NgayDoiSoat` DATE NOT NULL COMMENT 'Ngày đối soát',
  `SoDon` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lượng đơn trên kênh',
  `DoanhThu` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Doanh thu',
  `PhiKenh` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí kênh bán',
  `KhauTruKhac` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Khoản khấu trừ khác',
  `TienThucNhan` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tiền thực nhận',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NguoiLap` BIGINT UNSIGNED NULL COMMENT 'Người lập',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayCapNhat` DATETIME NULL COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`MaDoiSoat`),
  UNIQUE KEY `uq_DoiSoatKenh_1` (`MaKenh`, `NgayDoiSoat`),
  CONSTRAINT `fk_DoiSoatKenh_MaKenh` FOREIGN KEY (`MaKenh`) REFERENCES `KenhBan` (`MaKenh`),
  CONSTRAINT `fk_DoiSoatKenh_NguoiLap` FOREIGN KEY (`NguoiLap`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đối soát kênh';

CREATE TABLE `HoanTien` (
  `MaHoanTien` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã khoản hoàn',
  `SoHoanTien` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Số hiệu khoản hoàn',
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `MaSuCo` BIGINT UNSIGNED NULL COMMENT 'Mã sự cố',
  `SoTien` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền hoàn',
  `PhuongThuc` VARCHAR(40) NOT NULL COMMENT 'Cách hoàn',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'dang_giu' COMMENT 'Trạng thái',
  `GhiChu` VARCHAR(200) NULL COMMENT 'Ghi chú',
  `ThamChieu` VARCHAR(255) NULL COMMENT 'Tham chiếu chứng từ chuyển tiền',
  `NguoiTao` BIGINT UNSIGNED NULL COMMENT 'Người tạo',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NguoiXuLy` BIGINT UNSIGNED NULL COMMENT 'Người hoàn tiền',
  `NgayXuLy` DATETIME NULL COMMENT 'Thời điểm hoàn tiền',
  PRIMARY KEY (`MaHoanTien`),
  CONSTRAINT `fk_HoanTien_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_HoanTien_MaSuCo` FOREIGN KEY (`MaSuCo`) REFERENCES `SuCo` (`MaSuCo`),
  CONSTRAINT `fk_HoanTien_NguoiTao` FOREIGN KEY (`NguoiTao`) REFERENCES `TaiKhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_HoanTien_NguoiXuLy` FOREIGN KEY (`NguoiXuLy`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hoàn tiền';

CREATE TABLE `HangThanhVien` (
  `MaHang` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã hạng thành viên',
  `TenHang` VARCHAR(255) NOT NULL COMMENT 'Tên hạng thành viên',
  `ChiTieuToiThieu` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Chi tiêu tối thiểu',
  `TyLeGiam` DECIMAL(5,2) NOT NULL COMMENT 'Tỷ lệ giảm (%)',
  `GiamToiDa` BIGINT UNSIGNED NULL COMMENT 'Mức giảm tối đa',
  PRIMARY KEY (`MaHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hạng thành viên';

CREATE TABLE `MaGiamGia` (
  `MaUuDai` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã ưu đãi',
  `KyHieu` VARCHAR(40) NOT NULL UNIQUE COMMENT 'Ký hiệu nghiệp vụ',
  `MoTa` TEXT NULL COMMENT 'Mô tả',
  `Loai` VARCHAR(40) NOT NULL COMMENT 'Loại',
  `GiaTri` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền hoặc tỷ lệ giảm theo loại mã',
  `DonToiThieu` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá trị đơn tối thiểu',
  `GiamToiDa` BIGINT UNSIGNED NULL COMMENT 'Mức giảm tối đa',
  `GioiHanLuot` INT UNSIGNED NULL COMMENT 'Giới hạn lượt',
  `LuotMoiKhach` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lượt mỗi khách',
  `ChiKhachMoi` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Chỉ áp dụng khách mới',
  `DiemDoi` INT UNSIGNED NULL COMMENT 'Điểm cần để đổi mã',
  `NgayBatDau` DATETIME NOT NULL COMMENT 'Ngày bắt đầu',
  `NgayKetThuc` DATETIME NOT NULL COMMENT 'Thời điểm kết thúc',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaUuDai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mã giảm giá';

CREATE TABLE `KhuyenMai` (
  `MaKhuyenMai` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã khuyến mãi',
  `TenKhuyenMai` VARCHAR(255) NOT NULL COMMENT 'Tên khuyến mãi',
  `Loai` VARCHAR(40) NOT NULL COMMENT 'Loại',
  `TyLeGiam` DECIMAL(5,2) NOT NULL COMMENT 'Tỷ lệ giảm (%)',
  `DanhMucDich` BIGINT UNSIGNED NOT NULL COMMENT 'Danh mục được giảm',
  `DanhMucDieuKien` BIGINT UNSIGNED NULL COMMENT 'Danh mục điều kiện',
  `GioBatDau` TIME NULL COMMENT 'Giờ bắt đầu',
  `GioKetThuc` TIME NULL COMMENT 'Giờ kết thúc',
  `NgayBatDau` DATETIME NOT NULL COMMENT 'Ngày bắt đầu',
  `NgayKetThuc` DATETIME NOT NULL COMMENT 'Thời điểm kết thúc',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaKhuyenMai`),
  CONSTRAINT `fk_KhuyenMai_DanhMucDich` FOREIGN KEY (`DanhMucDich`) REFERENCES `DanhMuc` (`MaDanhMuc`),
  CONSTRAINT `fk_KhuyenMai_DanhMucDieuKien` FOREIGN KEY (`DanhMucDieuKien`) REFERENCES `DanhMuc` (`MaDanhMuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Khuyến mãi';

CREATE TABLE `CapMaGiamGia` (
  `MaCapMa` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lần cấp mã giảm giá',
  `MaKhachHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khách hàng',
  `MaUuDai` BIGINT UNSIGNED NOT NULL COMMENT 'Mã ưu đãi',
  `Nguon` VARCHAR(40) NOT NULL DEFAULT 'doi_diem' COMMENT 'Nguồn cấp mã',
  `MaTangMa` BIGINT UNSIGNED NULL COMMENT 'Mã lần tặng',
  `RiengKhach` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Mã riêng của khách',
  `GhiChu` VARCHAR(255) NULL COMMENT 'Ghi chú',
  `NgayNangCap` DATETIME NULL COMMENT 'Thời điểm nâng giá trị mã',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaCapMa`),
  CONSTRAINT `fk_CapMaGiamGia_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_CapMaGiamGia_MaUuDai` FOREIGN KEY (`MaUuDai`) REFERENCES `MaGiamGia` (`MaUuDai`),
  CONSTRAINT `fk_CapMaGiamGia_MaTangMa` FOREIGN KEY (`MaTangMa`) REFERENCES `TangMa` (`MaTangMa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cấp mã giảm giá';

CREATE TABLE `TangMa` (
  `MaTangMa` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lần tặng',
  `MaKhachHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khách hàng',
  `Loai` VARCHAR(20) NOT NULL COMMENT 'Loại',
  `TrangThai` VARCHAR(20) NOT NULL DEFAULT 'hoan_tat' COMMENT 'Trạng thái',
  `MaUuDai` BIGINT UNSIGNED NULL COMMENT 'Mã ưu đãi được tặng',
  `MaCapMa` BIGINT UNSIGNED NULL COMMENT 'Mã trong ví được nâng',
  `GiaTri` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá trị tặng',
  `LyDo` VARCHAR(255) NOT NULL COMMENT 'Lý do',
  `NguonPhatSinh` VARCHAR(20) NOT NULL COMMENT 'Nơi phát sinh',
  `MaSuCo` BIGINT UNSIGNED NULL COMMENT 'Mã sự cố',
  `MaDanhGia` BIGINT UNSIGNED NULL COMMENT 'Mã đánh giá',
  `GuiThu` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Gửi email báo khách',
  `NguoiTang` BIGINT UNSIGNED NULL COMMENT 'Người tặng',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaTangMa`),
  CONSTRAINT `fk_TangMa_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_TangMa_MaUuDai` FOREIGN KEY (`MaUuDai`) REFERENCES `MaGiamGia` (`MaUuDai`),
  CONSTRAINT `fk_TangMa_MaCapMa` FOREIGN KEY (`MaCapMa`) REFERENCES `CapMaGiamGia` (`MaCapMa`),
  CONSTRAINT `fk_TangMa_MaSuCo` FOREIGN KEY (`MaSuCo`) REFERENCES `SuCo` (`MaSuCo`),
  CONSTRAINT `fk_TangMa_MaDanhGia` FOREIGN KEY (`MaDanhGia`) REFERENCES `DanhGiaDonHang` (`MaDanhGia`),
  CONSTRAINT `fk_TangMa_NguoiTang` FOREIGN KEY (`NguoiTang`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tặng mã';

CREATE TABLE `SuDungMaGiamGia` (
  `MaLuotDung` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lượt sử dụng',
  `MaUuDai` BIGINT UNSIGNED NOT NULL COMMENT 'Mã ưu đãi',
  `MaCapMa` BIGINT UNSIGNED NULL UNIQUE COMMENT 'Mã lần cấp mã giảm giá',
  `MaDonHang` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT 'Mã đơn hàng',
  `SoTienGiam` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền giảm',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaLuotDung`),
  CONSTRAINT `fk_SuDungMaGiamGia_MaUuDai` FOREIGN KEY (`MaUuDai`) REFERENCES `MaGiamGia` (`MaUuDai`),
  CONSTRAINT `fk_SuDungMaGiamGia_MaCapMa` FOREIGN KEY (`MaCapMa`) REFERENCES `CapMaGiamGia` (`MaCapMa`),
  CONSTRAINT `fk_SuDungMaGiamGia_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sử dụng mã giảm giá';

CREATE TABLE `GiaoDichDiem` (
  `MaGiaoDichDiem` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã giao đích điểm',
  `MaKhachHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khách hàng',
  `MaDonHang` BIGINT UNSIGNED NULL COMMENT 'Mã đơn hàng',
  `MaCapMa` BIGINT UNSIGNED NULL COMMENT 'Mã lần cấp mã giảm giá',
  `SoDiem` INT NOT NULL COMMENT 'Số điểm cộng hoặc trừ',
  `LyDo` TEXT NOT NULL COMMENT 'Lý do',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaGiaoDichDiem`),
  CONSTRAINT `fk_GiaoDichDiem_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_GiaoDichDiem_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_GiaoDichDiem_MaCapMa` FOREIGN KEY (`MaCapMa`) REFERENCES `CapMaGiamGia` (`MaCapMa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giao dịch điểm';

CREATE TABLE `DotGiamGiaNhanh` (
  `MaDot` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã đợt giảm giá nhanh',
  `TenDot` VARCHAR(255) NOT NULL COMMENT 'Tên đợt',
  `NgayBatDau` DATETIME NOT NULL COMMENT 'Ngày bắt đầu',
  `NgayKetThuc` DATETIME NOT NULL COMMENT 'Thời điểm kết thúc',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  `NguoiTao` BIGINT UNSIGNED NULL COMMENT 'Người tạo',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaDot`),
  CONSTRAINT `fk_DotGiamGiaNhanh_NguoiTao` FOREIGN KEY (`NguoiTao`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đợt giảm giá nhanh';

CREATE TABLE `MonGiamGiaNhanh` (
  `MaMonGiamGia` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã món trong đợt giảm giá',
  `MaDot` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đợt giảm giá nhanh',
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `GiaUuDai` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá ưu đãi',
  `HanMuc` INT UNSIGNED NOT NULL COMMENT 'Hạn mức',
  `GioiHanMoiKhach` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giới hạn mỗi khách',
  PRIMARY KEY (`MaMonGiamGia`),
  UNIQUE KEY `uq_MonGiamGiaNhanh_1` (`MaDot`, `MaSanPham`),
  CONSTRAINT `fk_MonGiamGiaNhanh_MaDot` FOREIGN KEY (`MaDot`) REFERENCES `DotGiamGiaNhanh` (`MaDot`),
  CONSTRAINT `fk_MonGiamGiaNhanh_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Món giảm giá nhanh';

CREATE TABLE `ApDungKhuyenMai` (
  `MaDonHang` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đơn hàng',
  `MaKhuyenMai` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khuyến mãi',
  `SoTienGiam` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền giảm',
  PRIMARY KEY (`MaDonHang`, `MaKhuyenMai`),
  CONSTRAINT `fk_ApDungKhuyenMai_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_ApDungKhuyenMai_MaKhuyenMai` FOREIGN KEY (`MaKhuyenMai`) REFERENCES `KhuyenMai` (`MaKhuyenMai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Áp dụng khuyến mãi';

CREATE TABLE `NhaCungCap` (
  `MaNhaCungCap` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nhà cung cấp',
  `TenNhaCungCap` VARCHAR(255) NOT NULL COMMENT 'Tên nhà cung cấp',
  `SoDienThoai` VARCHAR(20) NOT NULL COMMENT 'Số điện thoại',
  `DiaChi` VARCHAR(255) NULL COMMENT 'Địa chỉ',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  PRIMARY KEY (`MaNhaCungCap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhà cung cấp';

CREATE TABLE `NguyenLieu` (
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nguyên liệu',
  `TenNguyenLieu` VARCHAR(255) NOT NULL COMMENT 'Tên nguyên liệu',
  `DonViTinh` VARCHAR(255) NOT NULL COMMENT 'Đơn vị tính',
  `TonToiThieu` DECIMAL(12,3) NOT NULL COMMENT 'Mức tồn tối thiểu',
  PRIMARY KEY (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nguyên liệu';

CREATE TABLE `DinhMucNguyenLieu` (
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `SoLuong` DECIMAL(12,3) NOT NULL COMMENT 'Số lượng',
  PRIMARY KEY (`MaSanPham`, `MaNguyenLieu`),
  CONSTRAINT `fk_DinhMucNguyenLieu_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`),
  CONSTRAINT `fk_DinhMucNguyenLieu_MaNguyenLieu` FOREIGN KEY (`MaNguyenLieu`) REFERENCES `NguyenLieu` (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Định mức nguyên liệu';

CREATE TABLE `YeuCauNhap` (
  `MaYeuCau` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu',
  `SoYeuCau` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số yêu cầu',
  `MaNhaCungCap` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nhà cung cấp',
  `NguoiDeNghi` BIGINT UNSIGNED NOT NULL COMMENT 'Người đề nghị',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_duyet' COMMENT 'Trạng thái',
  `NguoiDuyet` BIGINT UNSIGNED NULL COMMENT 'Người duyệt',
  `NgayDuyet` DATETIME NULL COMMENT 'Ngày duyệt',
  `LyDoTuChoi` TEXT NULL COMMENT 'Lý do từ chối',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaYeuCau`),
  CONSTRAINT `fk_YeuCauNhap_MaNhaCungCap` FOREIGN KEY (`MaNhaCungCap`) REFERENCES `NhaCungCap` (`MaNhaCungCap`),
  CONSTRAINT `fk_YeuCauNhap_NguoiDeNghi` FOREIGN KEY (`NguoiDeNghi`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_YeuCauNhap_NguoiDuyet` FOREIGN KEY (`NguoiDuyet`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yêu cầu nhập';

CREATE TABLE `ChiTietYeuCauNhap` (
  `MaDongYeuCau` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng yêu cầu',
  `MaYeuCau` BIGINT UNSIGNED NOT NULL COMMENT 'Mã yêu cầu',
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `SoLuong` DECIMAL(12,3) NOT NULL COMMENT 'Số lượng',
  `DonGiaNhap` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Đơn giá nhập',
  PRIMARY KEY (`MaDongYeuCau`),
  CONSTRAINT `fk_ChiTietYeuCauNhap_MaYeuCau` FOREIGN KEY (`MaYeuCau`) REFERENCES `YeuCauNhap` (`MaYeuCau`),
  CONSTRAINT `fk_ChiTietYeuCauNhap_MaNguyenLieu` FOREIGN KEY (`MaNguyenLieu`) REFERENCES `NguyenLieu` (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết yêu cầu nhập';

CREATE TABLE `PhieuNhap` (
  `MaPhieuNhap` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã phiếu nhập',
  `SoPhieu` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số phiếu',
  `MaNhaCungCap` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nhà cung cấp',
  `MaYeuCau` BIGINT UNSIGNED NULL COMMENT 'Mã yêu cầu',
  `NguoiLap` BIGINT UNSIGNED NULL COMMENT 'Người lập',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_duyet' COMMENT 'Trạng thái',
  `NguoiDuyet` BIGINT UNSIGNED NULL COMMENT 'Người duyệt',
  `NgayDuyet` DATETIME NULL COMMENT 'Ngày duyệt',
  `LyDoTuChoi` TEXT NULL COMMENT 'Lý do từ chối',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayNhap` DATETIME NOT NULL COMMENT 'Ngày nhập',
  PRIMARY KEY (`MaPhieuNhap`),
  CONSTRAINT `fk_PhieuNhap_MaNhaCungCap` FOREIGN KEY (`MaNhaCungCap`) REFERENCES `NhaCungCap` (`MaNhaCungCap`),
  CONSTRAINT `fk_PhieuNhap_MaYeuCau` FOREIGN KEY (`MaYeuCau`) REFERENCES `YeuCauNhap` (`MaYeuCau`),
  CONSTRAINT `fk_PhieuNhap_NguoiLap` FOREIGN KEY (`NguoiLap`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_PhieuNhap_NguoiDuyet` FOREIGN KEY (`NguoiDuyet`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phiếu nhập';

CREATE TABLE `ChiTietPhieuNhap` (
  `MaDongNhap` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng nhập',
  `MaPhieuNhap` BIGINT UNSIGNED NOT NULL COMMENT 'Mã phiếu nhập',
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `SoLuong` DECIMAL(12,3) NOT NULL COMMENT 'Số lượng',
  `DonGiaNhap` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Đơn giá nhập',
  PRIMARY KEY (`MaDongNhap`),
  CONSTRAINT `fk_ChiTietPhieuNhap_MaPhieuNhap` FOREIGN KEY (`MaPhieuNhap`) REFERENCES `PhieuNhap` (`MaPhieuNhap`),
  CONSTRAINT `fk_ChiTietPhieuNhap_MaNguyenLieu` FOREIGN KEY (`MaNguyenLieu`) REFERENCES `NguyenLieu` (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết phiếu nhập';

CREATE TABLE `PhieuKiemKho` (
  `MaPhieuKiem` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã phiếu kiểm kho',
  `SoPhieu` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số phiếu',
  `NguoiLap` BIGINT UNSIGNED NULL COMMENT 'Người lập',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_duyet' COMMENT 'Trạng thái',
  `NguoiDuyet` BIGINT UNSIGNED NULL COMMENT 'Người duyệt',
  `NgayDuyet` DATETIME NULL COMMENT 'Ngày duyệt',
  `LyDoTuChoi` TEXT NULL COMMENT 'Lý do từ chối',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaPhieuKiem`),
  CONSTRAINT `fk_PhieuKiemKho_NguoiLap` FOREIGN KEY (`NguoiLap`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_PhieuKiemKho_NguoiDuyet` FOREIGN KEY (`NguoiDuyet`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phiếu kiểm kho';

CREATE TABLE `ChiTietKiemKho` (
  `MaDongKiem` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng kiểm kê',
  `MaPhieuKiem` BIGINT UNSIGNED NOT NULL COMMENT 'Mã phiếu kiểm kho',
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `TonSo` DECIMAL(12,3) NOT NULL COMMENT 'Tồn theo sổ tại lúc kiểm',
  `TonThucTe` DECIMAL(12,3) NOT NULL COMMENT 'Tồn thực tế lúc kiểm',
  `LyDo` TEXT NULL COMMENT 'Lý do',
  PRIMARY KEY (`MaDongKiem`),
  UNIQUE KEY `uq_ChiTietKiemKho_1` (`MaPhieuKiem`, `MaNguyenLieu`),
  CONSTRAINT `fk_ChiTietKiemKho_MaPhieuKiem` FOREIGN KEY (`MaPhieuKiem`) REFERENCES `PhieuKiemKho` (`MaPhieuKiem`),
  CONSTRAINT `fk_ChiTietKiemKho_MaNguyenLieu` FOREIGN KEY (`MaNguyenLieu`) REFERENCES `NguyenLieu` (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết kiểm kho';

CREATE TABLE `BienDongKho` (
  `MaBienDong` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã biên động',
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `Loai` VARCHAR(40) NOT NULL COMMENT 'Loại',
  `SoLuong` DECIMAL(12,3) NOT NULL COMMENT 'Lượng biến động có dấu',
  `MaDongNhap` BIGINT UNSIGNED NULL COMMENT 'Mã dòng nhập',
  `MaDongDon` BIGINT UNSIGNED NULL COMMENT 'Mã dòng đơn',
  `MaDongKiem` BIGINT UNSIGNED NULL COMMENT 'Mã dòng kiểm kê',
  `MaNhanVien` BIGINT UNSIGNED NULL COMMENT 'Mã nhân viên',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaBienDong`),
  CONSTRAINT `fk_BienDongKho_MaNguyenLieu` FOREIGN KEY (`MaNguyenLieu`) REFERENCES `NguyenLieu` (`MaNguyenLieu`),
  CONSTRAINT `fk_BienDongKho_MaDongNhap` FOREIGN KEY (`MaDongNhap`) REFERENCES `ChiTietPhieuNhap` (`MaDongNhap`),
  CONSTRAINT `fk_BienDongKho_MaDongDon` FOREIGN KEY (`MaDongDon`) REFERENCES `ChiTietDonHang` (`MaDongDon`),
  CONSTRAINT `fk_BienDongKho_MaDongKiem` FOREIGN KEY (`MaDongKiem`) REFERENCES `ChiTietKiemKho` (`MaDongKiem`),
  CONSTRAINT `fk_BienDongKho_MaNhanVien` FOREIGN KEY (`MaNhanVien`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Biến động kho';

CREATE TABLE `YeuCauDoiDinhMuc` (
  `MaYeuCauDinhMuc` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu đổi định mức',
  `SoYeuCau` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số yêu cầu',
  `NguoiDeNghi` BIGINT UNSIGNED NOT NULL COMMENT 'Người đề nghị',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_duyet' COMMENT 'Trạng thái',
  `NguoiDuyet` BIGINT UNSIGNED NULL COMMENT 'Người duyệt',
  `NgayDuyet` DATETIME NULL COMMENT 'Ngày duyệt',
  `LyDoTuChoi` TEXT NULL COMMENT 'Lý do từ chối',
  `GhiChu` TEXT NULL COMMENT 'Ghi chú',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaYeuCauDinhMuc`),
  CONSTRAINT `fk_YeuCauDoiDinhMuc_NguoiDeNghi` FOREIGN KEY (`NguoiDeNghi`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_YeuCauDoiDinhMuc_NguoiDuyet` FOREIGN KEY (`NguoiDuyet`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yêu cầu đổi định mức';

CREATE TABLE `ChiTietDoiDinhMuc` (
  `MaDongDinhMuc` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng định mức',
  `MaYeuCauDinhMuc` BIGINT UNSIGNED NOT NULL COMMENT 'Mã yêu cầu đổi định mức',
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `MaNguyenLieu` BIGINT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `SoLuongCu` DECIMAL(12,3) NOT NULL COMMENT 'Định mức trước thay đổi',
  `SoLuongMoi` DECIMAL(12,3) NOT NULL COMMENT 'Định mức đề nghị',
  PRIMARY KEY (`MaDongDinhMuc`),
  UNIQUE KEY `uq_ChiTietDoiDinhMuc_1` (`MaYeuCauDinhMuc`, `MaSanPham`, `MaNguyenLieu`),
  CONSTRAINT `fk_ChiTietDoiDinhMuc_MaYeuCauDinhMuc` FOREIGN KEY (`MaYeuCauDinhMuc`) REFERENCES `YeuCauDoiDinhMuc` (`MaYeuCauDinhMuc`),
  CONSTRAINT `fk_ChiTietDoiDinhMuc_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`),
  CONSTRAINT `fk_ChiTietDoiDinhMuc_MaNguyenLieu` FOREIGN KEY (`MaNguyenLieu`) REFERENCES `NguyenLieu` (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chi tiết đổi định mức';

CREATE TABLE `YeuCauThayDoi` (
  `MaYeuCauThayDoi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu',
  `Loai` VARCHAR(20) NOT NULL COMMENT 'Đối tượng thay đổi',
  `HanhDong` VARCHAR(10) NOT NULL COMMENT 'Hành động',
  `MaDoiTuong` BIGINT UNSIGNED NULL COMMENT 'Mã đối tượng',
  `TomTat` VARCHAR(255) NOT NULL COMMENT 'Tóm tắt thay đổi',
  `DuLieuMoi` MEDIUMTEXT NULL COMMENT 'Dữ liệu đề nghị',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'cho_duyet' COMMENT 'Trạng thái',
  `NguoiDeNghi` BIGINT UNSIGNED NOT NULL COMMENT 'Người đề nghị',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NguoiDuyet` BIGINT UNSIGNED NULL COMMENT 'Người duyệt',
  `NgayDuyet` DATETIME NULL COMMENT 'Ngày duyệt',
  `LyDoTuChoi` VARCHAR(200) NULL COMMENT 'Lý do từ chối',
  PRIMARY KEY (`MaYeuCauThayDoi`),
  CONSTRAINT `fk_YeuCauThayDoi_NguoiDeNghi` FOREIGN KEY (`NguoiDeNghi`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_YeuCauThayDoi_NguoiDuyet` FOREIGN KEY (`NguoiDuyet`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yêu cầu thay đổi danh mục kho';

CREATE TABLE `DanhGiaDonHang` (
  `MaDanhGia` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã danh giá',
  `MaDonHang` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT 'Mã đơn hàng',
  `SoSao` INT UNSIGNED NOT NULL COMMENT 'Điểm đánh giá (1–5)',
  `BinhLuan` TEXT NULL COMMENT 'Bình luận',
  `CoTuCam` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Có từ cấm',
  `HienThi` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Cho phép hiển thị',
  `CanXuLy` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Cần xử lý',
  `DiemThuong` INT UNSIGNED NULL COMMENT 'Điểm thưởng',
  `MaUuDaiThuong` BIGINT UNSIGNED NULL COMMENT 'Mã ưu đãi thưởng',
  `NgayCapThuong` DATETIME NULL COMMENT 'Thời điểm cấp thưởng',
  `TrangThaiXuLy` VARCHAR(40) NOT NULL DEFAULT 'khong' COMMENT 'Trạng thái xử lý',
  `NguoiXuLy` BIGINT UNSIGNED NULL COMMENT 'Người xử lý',
  `NgayXuLy` DATETIME NULL COMMENT 'Ngày xử lý',
  `GhiChuXuLy` TEXT NULL COMMENT 'Ghi chú xử lý',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  `NgayXoa` DATETIME NULL COMMENT 'Thời điểm xóa mềm',
  PRIMARY KEY (`MaDanhGia`),
  CONSTRAINT `fk_DanhGiaDonHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_DanhGiaDonHang_MaUuDaiThuong` FOREIGN KEY (`MaUuDaiThuong`) REFERENCES `MaGiamGia` (`MaUuDai`),
  CONSTRAINT `fk_DanhGiaDonHang_NguoiXuLy` FOREIGN KEY (`NguoiXuLy`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đánh giá đơn hàng';

CREATE TABLE `LichSuDanhGia` (
  `MaLichSu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng lịch sử',
  `MaDanhGia` BIGINT UNSIGNED NOT NULL COMMENT 'Mã đánh giá',
  `HanhDong` VARCHAR(20) NOT NULL COMMENT 'Hành động',
  `SoSao` TINYINT UNSIGNED NULL COMMENT 'Số sao tại thời điểm đó',
  `BinhLuan` VARCHAR(1000) NULL COMMENT 'Bình luận tại thời điểm đó',
  `GhiChu` VARCHAR(500) NULL COMMENT 'Ghi chú',
  `NguoiThucHien` BIGINT UNSIGNED NULL COMMENT 'Người thực hiện',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaLichSu`),
  CONSTRAINT `fk_LichSuDanhGia_MaDanhGia` FOREIGN KEY (`MaDanhGia`) REFERENCES `DanhGiaDonHang` (`MaDanhGia`),
  CONSTRAINT `fk_LichSuDanhGia_NguoiThucHien` FOREIGN KEY (`NguoiThucHien`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lịch sử đánh giá';

CREATE TABLE `DanhGiaSanPham` (
  `MaDanhGiaMon` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã đánh giá món',
  `MaDanhGia` BIGINT UNSIGNED NULL COMMENT 'Mã danh giá',
  `MaSanPham` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sản phẩm',
  `MaDonCu` BIGINT UNSIGNED NULL COMMENT 'Mã đơn dữ liệu cũ',
  `MaKhachCu` BIGINT UNSIGNED NULL COMMENT 'Mã khách dữ liệu cũ',
  `SoSaoCu` INT UNSIGNED NULL COMMENT 'Điểm đánh giá dữ liệu cũ',
  `BinhLuanCu` TEXT NULL COMMENT 'Bình luận dữ liệu cũ',
  `HienThi` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Cho phép hiển thị',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaDanhGiaMon`),
  UNIQUE KEY `uq_DanhGiaSanPham_1` (`MaDanhGia`, `MaSanPham`),
  CONSTRAINT `fk_DanhGiaSanPham_MaDanhGia` FOREIGN KEY (`MaDanhGia`) REFERENCES `DanhGiaDonHang` (`MaDanhGia`),
  CONSTRAINT `fk_DanhGiaSanPham_MaSanPham` FOREIGN KEY (`MaSanPham`) REFERENCES `SanPham` (`MaSanPham`),
  CONSTRAINT `fk_DanhGiaSanPham_MaDonCu` FOREIGN KEY (`MaDonCu`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_DanhGiaSanPham_MaKhachCu` FOREIGN KEY (`MaKhachCu`) REFERENCES `KhachHang` (`MaKhachHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đánh giá sản phẩm';

CREATE TABLE `SuCo` (
  `MaSuCo` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã sự cố',
  `SoSuCo` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số hiệu sự cố',
  `MaDonHang` BIGINT UNSIGNED NULL COMMENT 'Mã đơn hàng',
  `MaLuotGiao` BIGINT UNSIGNED NULL COMMENT 'Mã lượt giao',
  `MaKhachHang` BIGINT UNSIGNED NULL COMMENT 'Mã khách hàng',
  `Loai` VARCHAR(40) NOT NULL COMMENT 'Loại',
  `Nguon` VARCHAR(40) NOT NULL DEFAULT 'nhan_vien' COMMENT 'Nguồn',
  `MoTa` TEXT NOT NULL COMMENT 'Mô tả',
  `AnhMinhChung` VARCHAR(500) NULL COMMENT 'Ảnh minh chứng',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'moi' COMMENT 'Trạng thái',
  `KetQuaXuLy` TEXT NULL COMMENT 'Kết quả xử lý',
  `TienXuLy` BIGINT UNSIGNED NULL COMMENT 'Số tiền xử lý sự cố',
  `GhiChuXuLy` TEXT NULL COMMENT 'Ghi chú xử lý',
  `NguoiTao` BIGINT UNSIGNED NULL COMMENT 'Người tạo',
  `NguoiXuLy` BIGINT UNSIGNED NULL COMMENT 'Người xử lý',
  `NguoiDong` BIGINT UNSIGNED NULL COMMENT 'Người đóng sự cố',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  `NgayDong` DATETIME NULL COMMENT 'Thời điểm đóng',
  PRIMARY KEY (`MaSuCo`),
  CONSTRAINT `fk_SuCo_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_SuCo_MaLuotGiao` FOREIGN KEY (`MaLuotGiao`) REFERENCES `LuotGiaoHang` (`MaLuotGiao`),
  CONSTRAINT `fk_SuCo_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_SuCo_NguoiTao` FOREIGN KEY (`NguoiTao`) REFERENCES `TaiKhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_SuCo_NguoiXuLy` FOREIGN KEY (`NguoiXuLy`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_SuCo_NguoiDong` FOREIGN KEY (`NguoiDong`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sự cố';

CREATE TABLE `DienBienSuCo` (
  `MaDienBien` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã diễn biến',
  `MaSuCo` BIGINT UNSIGNED NOT NULL COMMENT 'Mã sự cố',
  `Loai` VARCHAR(20) NOT NULL COMMENT 'Loại diễn biến',
  `GhiChu` VARCHAR(1000) NOT NULL COMMENT 'Nội dung',
  `CongKhai` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Khách được xem',
  `NguoiThucHien` BIGINT UNSIGNED NULL COMMENT 'Người thực hiện',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaDienBien`),
  CONSTRAINT `fk_DienBienSuCo_MaSuCo` FOREIGN KEY (`MaSuCo`) REFERENCES `SuCo` (`MaSuCo`),
  CONSTRAINT `fk_DienBienSuCo_NguoiThucHien` FOREIGN KEY (`NguoiThucHien`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Diễn biến sự cố';

CREATE TABLE `BaiViet` (
  `MaBaiViet` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bại viet',
  `ChuDe` VARCHAR(255) NOT NULL COMMENT 'Chủ đề',
  `TieuDe` VARCHAR(255) NOT NULL COMMENT 'Tiêu đề',
  `DuongDan` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Đường dẫn',
  `AnhDaiDien` VARCHAR(500) NULL COMMENT 'Ảnh đại diện',
  `TomTat` TEXT NULL COMMENT 'Tóm tắt',
  `NoiDung` TEXT NOT NULL COMMENT 'Nội dung',
  `TacGia` BIGINT UNSIGNED NULL COMMENT 'Tác giả',
  `DaDang` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Đã công bố',
  `NgayDang` DATETIME NULL COMMENT 'Ngày đăng',
  PRIMARY KEY (`MaBaiViet`),
  CONSTRAINT `fk_BaiViet_TacGia` FOREIGN KEY (`TacGia`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bài viết';

CREATE TABLE `BinhLuanBaiViet` (
  `MaBinhLuan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bình luận',
  `MaBaiViet` BIGINT UNSIGNED NOT NULL COMMENT 'Mã bại viet',
  `MaTaiKhoan` BIGINT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `NoiDung` TEXT NOT NULL COMMENT 'Nội dung',
  `TrangThai` VARCHAR(20) NOT NULL DEFAULT 'hien_thi' COMMENT 'Trạng thái kiểm duyệt',
  `TuCamPhatHien` VARCHAR(255) NULL COMMENT 'Từ cấm phát hiện được',
  `LyDoAn` VARCHAR(255) NULL COMMENT 'Lý do ẩn',
  `NguoiDuyet` BIGINT UNSIGNED NULL COMMENT 'Người kiểm duyệt',
  `NgayDuyet` DATETIME NULL COMMENT 'Thời điểm kiểm duyệt',
  `SoLanSua` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần sửa',
  `NgaySua` DATETIME NULL COMMENT 'Thời điểm sửa gần nhất',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayXoa` DATETIME NULL COMMENT 'Thời điểm xoá mềm',
  `NguoiXoa` BIGINT UNSIGNED NULL COMMENT 'Người xoá',
  PRIMARY KEY (`MaBinhLuan`),
  CONSTRAINT `fk_BinhLuanBaiViet_MaBaiViet` FOREIGN KEY (`MaBaiViet`) REFERENCES `BaiViet` (`MaBaiViet`),
  CONSTRAINT `fk_BinhLuanBaiViet_MaTaiKhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `TaiKhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_BinhLuanBaiViet_NguoiDuyet` FOREIGN KEY (`NguoiDuyet`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_BinhLuanBaiViet_NguoiXoa` FOREIGN KEY (`NguoiXoa`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bình luận bài viết';

CREATE TABLE `TraLoiBinhLuan` (
  `MaTraLoi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã trả lời',
  `MaBinhLuan` BIGINT UNSIGNED NOT NULL COMMENT 'Mã bình luận',
  `MaNhanVien` BIGINT UNSIGNED NULL COMMENT 'Nhân viên trả lời',
  `NoiDung` VARCHAR(1000) NOT NULL COMMENT 'Nội dung',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayCapNhat` DATETIME NULL COMMENT 'Thời điểm sửa',
  `NgayXoa` DATETIME NULL COMMENT 'Thời điểm xoá mềm',
  `NguoiXoa` BIGINT UNSIGNED NULL COMMENT 'Người xoá',
  PRIMARY KEY (`MaTraLoi`),
  CONSTRAINT `fk_TraLoiBinhLuan_MaBinhLuan` FOREIGN KEY (`MaBinhLuan`) REFERENCES `BinhLuanBaiViet` (`MaBinhLuan`),
  CONSTRAINT `fk_TraLoiBinhLuan_MaNhanVien` FOREIGN KEY (`MaNhanVien`) REFERENCES `NhanVien` (`MaNhanVien`),
  CONSTRAINT `fk_TraLoiBinhLuan_NguoiXoa` FOREIGN KEY (`NguoiXoa`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Trả lời bình luận';

CREATE TABLE `LichSuBinhLuan` (
  `MaLichSu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng lịch sử',
  `MaBinhLuan` BIGINT UNSIGNED NOT NULL COMMENT 'Mã bình luận',
  `HanhDong` VARCHAR(20) NOT NULL COMMENT 'Hành động',
  `NoiDung` VARCHAR(1000) NULL COMMENT 'Nội dung tại thời điểm đó',
  `GhiChu` VARCHAR(255) NULL COMMENT 'Ghi chú',
  `NguoiThucHien` BIGINT UNSIGNED NULL COMMENT 'Người thực hiện',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaLichSu`),
  CONSTRAINT `fk_LichSuBinhLuan_MaBinhLuan` FOREIGN KEY (`MaBinhLuan`) REFERENCES `BinhLuanBaiViet` (`MaBinhLuan`),
  CONSTRAINT `fk_LichSuBinhLuan_NguoiThucHien` FOREIGN KEY (`NguoiThucHien`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lịch sử bình luận';

CREATE TABLE `AnhQuangCao` (
  `MaAnhQuangCao` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã ảnh quảng cáo',
  `Loai` VARCHAR(40) NOT NULL COMMENT 'Loại',
  `TieuDe` VARCHAR(255) NOT NULL COMMENT 'Tiêu đề',
  `Anh` VARCHAR(500) NOT NULL COMMENT 'Ảnh',
  `LienKet` VARCHAR(500) NULL COMMENT 'Đường dẫn liên kết',
  `ThuTu` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Thứ tự',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  PRIMARY KEY (`MaAnhQuangCao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ảnh quảng cáo';

CREATE TABLE `TrangThongTin` (
  `MaTrang` VARCHAR(60) NOT NULL COMMENT 'Mã trang',
  `TieuDe` VARCHAR(150) NULL COMMENT 'Tiêu đề trang',
  `MoTaTimKiem` VARCHAR(300) NULL COMMENT 'Mô tả cho máy tìm kiếm',
  `NoiDung` MEDIUMTEXT NULL COMMENT 'Nội dung HTML đã lọc an toàn',
  `NguoiCapNhat` BIGINT UNSIGNED NULL COMMENT 'Người cập nhật',
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`MaTrang`),
  CONSTRAINT `fk_TrangThongTin_NguoiCapNhat` FOREIGN KEY (`NguoiCapNhat`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Trang thông tin';

CREATE TABLE `LienHe` (
  `MaLienHe` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã liên hệ',
  `MaTaiKhoan` BIGINT UNSIGNED NULL COMMENT 'Tài khoản gửi',
  `HoTen` VARCHAR(255) NOT NULL COMMENT 'Họ và tên',
  `ThuDienTu` VARCHAR(150) NOT NULL COMMENT 'Địa chỉ thư điện tử',
  `SoDienThoai` VARCHAR(20) NULL COMMENT 'Số điện thoại',
  `SoDonHang` VARCHAR(100) NULL COMMENT 'Số đơn khách nhắc tới',
  `NoiDung` TEXT NOT NULL COMMENT 'Nội dung',
  `TrangThai` VARCHAR(40) NOT NULL DEFAULT 'moi' COMMENT 'Trạng thái',
  `NguoiXuLy` BIGINT UNSIGNED NULL COMMENT 'Người xử lý',
  `NgayXuLy` DATETIME NULL COMMENT 'Thời điểm xử lý',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaLienHe`),
  CONSTRAINT `fk_LienHe_MaTaiKhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `TaiKhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_LienHe_NguoiXuLy` FOREIGN KEY (`NguoiXuLy`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Liên hệ';

CREATE TABLE `ThuCSKH` (
  `MaThu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thư',
  `Nguon` VARCHAR(20) NOT NULL COMMENT 'Nơi soạn thư',
  `MaLienHe` BIGINT UNSIGNED NULL COMMENT 'Mã liên hệ',
  `MaDonHang` BIGINT UNSIGNED NULL COMMENT 'Mã đơn hàng',
  `MaKhachHang` BIGINT UNSIGNED NULL COMMENT 'Mã khách hàng',
  `MaSuCo` BIGINT UNSIGNED NULL COMMENT 'Mã sự cố',
  `ThuDen` VARCHAR(150) NOT NULL COMMENT 'Email người nhận',
  `TenNguoiNhan` VARCHAR(100) NOT NULL COMMENT 'Tên người nhận',
  `TieuDe` VARCHAR(150) NOT NULL COMMENT 'Tiêu đề',
  `NoiDung` TEXT NOT NULL COMMENT 'Nội dung',
  `TrangThai` VARCHAR(20) NOT NULL DEFAULT 'nhap' COMMENT 'Trạng thái',
  `Loi` VARCHAR(500) NULL COMMENT 'Lỗi khi gửi',
  `NguoiGui` BIGINT UNSIGNED NULL COMMENT 'Người gửi',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayGui` DATETIME NULL COMMENT 'Thời điểm gửi',
  PRIMARY KEY (`MaThu`),
  CONSTRAINT `fk_ThuCSKH_MaLienHe` FOREIGN KEY (`MaLienHe`) REFERENCES `LienHe` (`MaLienHe`),
  CONSTRAINT `fk_ThuCSKH_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`),
  CONSTRAINT `fk_ThuCSKH_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaKhachHang`),
  CONSTRAINT `fk_ThuCSKH_MaSuCo` FOREIGN KEY (`MaSuCo`) REFERENCES `SuCo` (`MaSuCo`),
  CONSTRAINT `fk_ThuCSKH_NguoiGui` FOREIGN KEY (`NguoiGui`) REFERENCES `NhanVien` (`MaNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thư chăm sóc khách hàng';

CREATE TABLE `TuCam` (
  `MaTuCam` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã từ cấm',
  `TuNgu` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Từ ngữ bị cấm',
  `HoatDong` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hoạt động',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaTuCam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Từ cấm';

CREATE TABLE `DinhDanhNgoai` (
  `MaDinhDanh` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã liên kết định danh',
  `MaTaiKhoan` BIGINT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `NhaCungCap` VARCHAR(255) NOT NULL COMMENT 'Nhà cung cấp dịch vụ',
  `MaDinhDanhNgoai` VARCHAR(100) NOT NULL COMMENT 'Mã định danh bên ngoài',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaDinhDanh`),
  UNIQUE KEY `uq_DinhDanhNgoai_1` (`NhaCungCap`, `MaDinhDanhNgoai`),
  CONSTRAINT `fk_DinhDanhNgoai_MaTaiKhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Định danh ngoài';

CREATE TABLE `DatLaiMatKhau` (
  `MaYeuCauMatKhau` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu đặt lại mật khẩu',
  `MaTaiKhoan` BIGINT UNSIGNED NULL COMMENT 'Mã tài khoản',
  `ThuDienTu` VARCHAR(150) NOT NULL COMMENT 'Email yêu cầu đặt lại',
  `MaXacThucBam` CHAR(64) NOT NULL COMMENT 'Mã xác thực đã băm',
  `SoLanThu` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần thử',
  `HanSuDung` DATETIME NOT NULL COMMENT 'Hạn sử dụng',
  `NgaySuDung` DATETIME NULL COMMENT 'Ngày sử dụng',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaYeuCauMatKhau`),
  CONSTRAINT `fk_DatLaiMatKhau_MaTaiKhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đặt lại mật khẩu';

CREATE TABLE `LanDangNhapSai` (
  `MaLanThu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lần đăng nhập sai',
  `ThuDienTu` VARCHAR(150) NOT NULL COMMENT 'Địa chỉ thư điện tử',
  `DiaChiIP` VARCHAR(45) NOT NULL COMMENT 'Địa chỉ IP',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaLanThu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lần đăng nhập sai';

CREATE TABLE `DangKyCho` (
  `MaDangKy` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã đăng ký',
  `HoTen` VARCHAR(255) NOT NULL COMMENT 'Họ và tên',
  `ThuDienTu` VARCHAR(150) NOT NULL COMMENT 'Địa chỉ thư điện tử',
  `SoDienThoai` VARCHAR(20) NOT NULL COMMENT 'Số điện thoại',
  `MatKhauBam` VARCHAR(255) NOT NULL COMMENT 'Mật khẩu đã băm',
  `MaPhienBam` CHAR(64) NOT NULL UNIQUE COMMENT 'Mã phiên hoặc token đã băm',
  `SoLanGui` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần gửi',
  `NgayBatDauCuaSo` DATETIME NOT NULL COMMENT 'Bắt đầu cửa sổ đếm thư',
  `HanSuDung` DATETIME NOT NULL COMMENT 'Hạn sử dụng',
  `NgaySuDung` DATETIME NULL COMMENT 'Ngày sử dụng',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaDangKy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đăng ký chờ';

CREATE TABLE `NhatKyHoatDong` (
  `MaNhatKy` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nhật ký',
  `MaTaiKhoan` BIGINT UNSIGNED NULL COMMENT 'Mã tài khoản',
  `HanhDong` VARCHAR(255) NOT NULL COMMENT 'Hành động',
  `DoiTuong` VARCHAR(255) NOT NULL COMMENT 'Loại đối tượng trong nhật ký',
  `MaDoiTuong` VARCHAR(100) NULL COMMENT 'Mã đối tượng trong nhật ký',
  `ChiTiet` TEXT NULL COMMENT 'Chi tiết',
  `DiaChiIP` VARCHAR(45) NULL COMMENT 'Địa chỉ IP',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaNhatKy`),
  CONSTRAINT `fk_NhatKyHoatDong_MaTaiKhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhật ký hoạt động';

CREATE TABLE `CauHinh` (
  `KhoaCauHinh` VARCHAR(100) NOT NULL COMMENT 'Khóa cấu hình',
  `GiaTriCauHinh` TEXT NOT NULL COMMENT 'Giá trị cấu hình',
  PRIMARY KEY (`KhoaCauHinh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cấu hình';

CREATE TABLE `KhoaTichHop` (
  `MaKhoa` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã khóa tích hợp',
  `TenKhoa` VARCHAR(255) NOT NULL COMMENT 'Tên khóa tích hợp',
  `MaPhienBam` CHAR(64) NOT NULL UNIQUE COMMENT 'Mã phiên hoặc token đã băm',
  `NgayDungCuoi` DATETIME NULL COMMENT 'Lần sử dụng cuối',
  `HanSuDung` DATETIME NULL COMMENT 'Hạn sử dụng',
  `NgayThuHoi` DATETIME NULL COMMENT 'Thời điểm thu hồi',
  `NguoiTao` BIGINT UNSIGNED NOT NULL COMMENT 'Người tạo',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaKhoa`),
  CONSTRAINT `fk_KhoaTichHop_NguoiTao` FOREIGN KEY (`NguoiTao`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Khoá tích hợp';

CREATE TABLE `QuyenTichHop` (
  `MaKhoa` BIGINT UNSIGNED NOT NULL COMMENT 'Mã khóa tích hợp',
  `PhamViQuyen` VARCHAR(100) NOT NULL COMMENT 'Phạm vi quyền API',
  PRIMARY KEY (`MaKhoa`, `PhamViQuyen`),
  CONSTRAINT `fk_QuyenTichHop_MaKhoa` FOREIGN KEY (`MaKhoa`) REFERENCES `KhoaTichHop` (`MaKhoa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Quyền tích hợp';

CREATE TABLE `ThongBaoNoiBo` (
  `MaThongBao` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thông báo',
  `MaTaiKhoan` BIGINT UNSIGNED NOT NULL COMMENT 'Người nhận',
  `Loai` VARCHAR(60) NOT NULL COMMENT 'Loại thông báo',
  `TieuDe` VARCHAR(150) NOT NULL COMMENT 'Tiêu đề',
  `NoiDung` VARCHAR(500) NULL COMMENT 'Nội dung ngắn',
  `LienKet` VARCHAR(255) NULL COMMENT 'Đường dẫn mở khi bấm',
  `NgayDoc` DATETIME NULL COMMENT 'Thời điểm đọc',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`MaThongBao`),
  CONSTRAINT `fk_ThongBaoNoiBo_MaTaiKhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `TaiKhoan` (`MaTaiKhoan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thông báo nội bộ';

CREATE TABLE `HangDoiThu` (
  `MaThu` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thư',
  `Loai` VARCHAR(40) NOT NULL COMMENT 'Loại thư',
  `KhoaChongTrung` VARCHAR(100) NULL UNIQUE COMMENT 'Khoá chống gửi trùng',
  `MaDonHang` BIGINT UNSIGNED NULL COMMENT 'Mã đơn hàng',
  `DuLieu` TEXT NULL COMMENT 'Dữ liệu dựng thư',
  `TrangThai` VARCHAR(20) NOT NULL DEFAULT 'cho_gui' COMMENT 'Trạng thái',
  `SoLanThu` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần thử gửi',
  `LoiCuoi` VARCHAR(500) NULL COMMENT 'Lỗi gần nhất',
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `NgayXuLy` DATETIME NULL COMMENT 'Thời điểm gửi xong',
  PRIMARY KEY (`MaThu`),
  CONSTRAINT `fk_HangDoiThu_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaDonHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hàng đợi thư';

SET FOREIGN_KEY_CHECKS = 1;
