-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1:3306
-- Thời gian đã tạo: Th12 11, 2026 lúc 01:04 AM
-- Phiên bản máy phục vụ: 8.3.0
-- Phiên bản PHP: 8.2.18

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `dtd_shop_en`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` varchar(150) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `description` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `slug`, `is_visible`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Apple', 'apple', 1, NULL, '2026-11-21 07:03:14', NULL),
(2, 'Samsung', 'samsung', 1, NULL, '2026-11-21 07:03:14', NULL),
(3, 'Xiaomi', 'xiaomi', 1, NULL, '2026-11-21 07:03:14', NULL),
(4, 'OPPO', 'oppo', 1, NULL, '2026-11-21 07:03:14', NULL),
(5, 'Google', 'google', 1, 'điện thoại androi', '2026-11-21 07:03:14', '2026-11-27 15:12:35'),
(6, 'Google Pixel', 'google-pixel', 1, 'điện thoại xịn nhất của google', '2026-11-27 14:43:06', '2026-11-27 15:12:24');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `order_code` varchar(50) NOT NULL,
  `recipient_name` varchar(150) NOT NULL,
  `recipient_phone` varchar(20) NOT NULL,
  `shipping_address` text NOT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` varchar(40) NOT NULL DEFAULT 'cho_xac_nhan',
  `ordered_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `note` text,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `order_code` (`order_code`),
  KEY `fk_orders_users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `order_code`, `recipient_name`, `recipient_phone`, `shipping_address`, `total_amount`, `status`, `ordered_at`, `note`, `updated_at`) VALUES
(1, 4, 'ORD-20261204-001', 'Phạm Khách Hàng A', '0988111222', 'Số 15 Phố Huế, Hai Bà Trưng, Hà Nội', 29490000.00, 'confirmed', '2026-12-04 08:30:00', 'Giao hàng trong giờ hành chính', '2026-12-07 09:15:36'),
(2, 5, 'ORD-20261204-002', 'Hoàng Khách Hàng B', '0977333444', 'Số 220 Nguyễn Trãi, Thanh Xuân, Hà Nội', 36980000.00, 'delivered', '2026-12-04 10:15:00', 'Gọi điện trước khi giao 15 phút', '2026-12-10 21:06:03'),
(3, 6, 'ORD-20261204-003', 'Nguyễn Văn Dân', '0966935765', '271 P Lê Thánh Tông', 33990000.00, 'cancelled', '2026-12-04 13:00:00', NULL, '2026-12-10 21:32:34'),
(4, 4, 'DTD20261207002059DDB5B4', 'Phạm Khách Hàng A', '0988111222', 'Số 15 Phố Huế, Hai Bà Trưng, Hà Nội', 33990000.00, 'delivered', '2026-12-07 07:20:59', 'dannihongon5', '2026-12-07 09:32:04'),
(14, 1, 'DTD20261209125351043585', 'Nguyễn Quản Trị', '0901000001', 'Trụ sở chính DTD Shop, Hà Nội', 4690000.00, 'delivered', '2026-12-09 19:53:51', '', '2026-12-09 21:02:56'),
(15, 1, 'DTD202612101338312BD49D', 'Nguyễn Quản Trị', '0901000001', 'Trụ sở chính DTD Shop, Hà Nội', 1234.00, 'cancelled', '2026-12-10 20:38:31', NULL, '2026-12-10 21:59:58'),
(16, 1, 'DTD202612101514586F06AB', 'Nguyễn Quản Trị', '0901000001', 'Trụ sở chính DTD Shop, Hà Nội', 15990000.00, 'delivered', '2026-12-10 22:14:58', 'tôi muốn có thêm ưu đãi', '2026-12-11 07:34:46'),
(17, 1, 'DTD20261211003227E239EC', 'Nguyễn Quản Trị', '0901000001', 'Trụ sở chính DTD Shop, Hà Nội', 4690000.00, 'delivered', '2026-12-11 07:32:27', NULL, '2026-12-11 07:34:10'),
(18, 1, 'DTD20261211003723984152', 'Nguyễn Quản Trị', '0901000001', 'Trụ sở chính DTD Shop, Hà Nội', 20680000.00, 'cancelled', '2026-12-11 07:37:23', NULL, '2026-12-11 07:39:02');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_assignments`
--

DROP TABLE IF EXISTS `order_assignments`;
CREATE TABLE IF NOT EXISTS `order_assignments` (
  `assignment_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int UNSIGNED NOT NULL,
  `employee_id` int UNSIGNED NOT NULL,
  `assigned_by_id` int UNSIGNED NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at` datetime DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'dang_xu_ly',
  `note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`assignment_id`),
  UNIQUE KEY `uq_active_order_assignment` (((case when (`status` = _utf8mb4'dang_xu_ly') then `order_id` else NULL end))),
  KEY `fk_order_assignments_orders` (`order_id`),
  KEY `fk_assignments_employee` (`employee_id`),
  KEY `fk_assignments_assigned_by` (`assigned_by_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `order_assignments`
--

INSERT INTO `order_assignments` (`assignment_id`, `order_id`, `employee_id`, `assigned_by_id`, `assigned_at`, `ended_at`, `status`, `note`) VALUES
(1, 1, 2, 1, '2026-12-04 09:00:00', NULL, 'dang_xu_ly', 'Giao Trần Nhân Viên 1 xử lý đơn khu vực Hai Bà Trưng'),
(2, 2, 3, 1, '2026-12-04 10:30:00', '2026-12-10 21:06:03', 'ket_thuc', 'Giao Lê Nhân Viên 2 kiểm tra kho và đóng gói'),
(3, 4, 3, 1, '2026-12-07 09:08:52', '2026-12-07 09:32:04', 'ket_thuc', NULL),
(8, 14, 3, 1, '2026-12-09 19:54:35', '2026-12-09 21:02:56', 'ket_thuc', NULL),
(9, 15, 3, 1, '2026-12-10 20:39:02', '2026-12-10 21:03:48', 'ket_thuc', NULL),
(10, 15, 2, 1, '2026-12-10 21:03:48', '2026-12-10 21:59:58', 'ket_thuc', 'tai vi ban dep trai'),
(11, 16, 3, 1, '2026-12-10 22:15:52', '2026-12-11 07:34:46', 'ket_thuc', NULL),
(12, 17, 3, 1, '2026-12-11 07:32:58', '2026-12-11 07:34:10', 'ket_thuc', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_details`
--

DROP TABLE IF EXISTS `order_details`;
CREATE TABLE IF NOT EXISTS `order_details` (
  `order_detail_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int UNSIGNED NOT NULL,
  `variant_id` int UNSIGNED NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `configuration` varchar(255) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `category_name` varchar(150) DEFAULT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `line_total` decimal(25,2) GENERATED ALWAYS AS ((`unit_price` * `quantity`)) STORED,
  PRIMARY KEY (`order_detail_id`),
  KEY `fk_order_details_orders` (`order_id`),
  KEY `fk_order_details_variants` (`variant_id`)
) ;

--
-- Đang đổ dữ liệu cho bảng `order_details`
--

INSERT INTO `order_details` (`order_detail_id`, `order_id`, `variant_id`, `product_name`, `configuration`, `unit_price`, `quantity`, `category_name`, `product_image`) VALUES
(1, 4, 28, 'iPhone 17 Pro Max', '8 256 Cam vu tru', 33990000.00, 1, 'Google', 'assets/uploads/products/d91b8b636d12e2901b1ab1c6efe67b6c.png'),
(9, 14, 8, 'Xiaomi Redmi Note 14', '6 128 Xanh lá', 4690000.00, 1, 'Xiaomi', 'assets/images/products/phone-8.webp'),
(10, 15, 30, 'iPhone 17 Pro Max', '13GB / 256GB / dark', 1234.00, 1, 'Google', 'assets/uploads/products/d91b8b636d12e2901b1ab1c6efe67b6c.png'),
(11, 16, 7, 'Google Pixel 9', '12GB / 128GB / Đen', 15990000.00, 1, 'Google', 'assets/images/products/phone-7.webp'),
(12, 17, 8, 'Xiaomi Redmi Note 14', '6GB / 128GB / Xanh lá', 4690000.00, 1, 'Xiaomi', 'assets/images/products/phone-8.webp'),
(13, 18, 7, 'Google Pixel 9', '12GB / 128GB / Đen', 15990000.00, 1, 'Google', 'assets/images/products/phone-7.webp'),
(14, 18, 8, 'Xiaomi Redmi Note 14', '6GB / 128GB / Xanh lá', 4690000.00, 1, 'Xiaomi', 'assets/images/products/phone-8.webp');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_status_history`
--

DROP TABLE IF EXISTS `order_status_history`;
CREATE TABLE IF NOT EXISTS `order_status_history` (
  `history_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int UNSIGNED NOT NULL,
  `updated_by_id` int UNSIGNED NOT NULL,
  `old_status` varchar(40) DEFAULT NULL,
  `new_status` varchar(40) NOT NULL,
  `note` text,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `fk_order_status_history_orders` (`order_id`),
  KEY `fk_order_history_updated_by` (`updated_by_id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `order_status_history`
--

INSERT INTO `order_status_history` (`history_id`, `order_id`, `updated_by_id`, `old_status`, `new_status`, `note`, `updated_at`) VALUES
(1, 4, 1, 'pending', 'confirmed', NULL, '2026-12-07 09:32:01'),
(2, 4, 1, 'confirmed', 'delivered', NULL, '2026-12-07 09:32:04'),
(18, 14, 1, 'cho_xac_nhan', 'confirmed', NULL, '2026-12-09 19:54:15'),
(19, 14, 3, 'confirmed', 'delivered', 'Nhân viên cập nhật tiến độ xử lý đơn hàng', '2026-12-09 21:02:56'),
(20, 15, 1, NULL, 'pending', 'Khách hàng đặt đơn mới', '2026-12-10 20:38:31'),
(21, 15, 1, 'pending', 'confirmed', 'Admin cập nhật trạng thái', '2026-12-10 21:03:03'),
(22, 2, 3, 'confirmed', 'delivered', 'Nhân viên cập nhật tiến độ xử lý', '2026-12-10 21:06:03'),
(23, 3, 1, 'pending', 'shipping', 'Admin cập nhật trạng thái', '2026-12-10 21:32:28'),
(24, 3, 1, 'shipping', 'cancelled', 'Admin cập nhật trạng thái', '2026-12-10 21:32:34'),
(25, 15, 1, 'confirmed', 'cancelled', 'Admin cập nhật trạng thái', '2026-12-10 21:59:58'),
(26, 16, 1, NULL, 'pending', 'Khách hàng đặt đơn mới', '2026-12-10 22:14:58'),
(27, 16, 1, 'pending', 'confirmed', 'Admin cập nhật trạng thái', '2026-12-10 22:15:38'),
(28, 17, 1, NULL, 'pending', 'Khách hàng đặt đơn mới', '2026-12-11 07:32:27'),
(29, 17, 1, 'pending', 'confirmed', 'Admin cập nhật trạng thái', '2026-12-11 07:32:50'),
(30, 17, 3, 'confirmed', 'shipping', 'Nhân viên cập nhật tiến độ xử lý', '2026-12-11 07:33:48'),
(31, 17, 3, 'shipping', 'delivered', 'Nhân viên cập nhật tiến độ xử lý', '2026-12-11 07:34:10'),
(32, 16, 3, 'confirmed', 'shipping', 'Nhân viên cập nhật tiến độ xử lý', '2026-12-11 07:34:41'),
(33, 16, 3, 'shipping', 'delivered', 'Nhân viên cập nhật tiến độ xử lý', '2026-12-11 07:34:46'),
(34, 18, 1, NULL, 'pending', 'Khách hàng đặt đơn mới', '2026-12-11 07:37:23'),
(35, 18, 1, 'pending', 'cancelled', 'Khách hàng tự hủy đơn hàng', '2026-12-11 07:39:02');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `payment_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int UNSIGNED NOT NULL,
  `method` varchar(30) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'cho_thanh_toan',
  `qr_content` text,
  `transaction_code` varchar(150) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `is_simulated` tinyint(1) NOT NULL DEFAULT '0',
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `transaction_code` (`transaction_code`),
  KEY `fk_payments_orders` (`order_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `payments`
--

INSERT INTO `payments` (`payment_id`, `order_id`, `method`, `amount`, `status`, `qr_content`, `transaction_code`, `paid_at`, `is_simulated`, `note`, `created_at`, `updated_at`) VALUES
(1, 4, 'qr_simulation', 33990000.00, 'paid', 'DTD DTD20261207002059DDB5B4', NULL, '2026-12-07 08:03:26', 1, 'Thanh toán QR mô phỏng', '2026-12-07 07:20:59', '2026-12-07 08:03:26'),
(10, 14, 'cod', 4690000.00, 'cho_thanh_toan', NULL, NULL, NULL, 0, NULL, '2026-12-09 19:53:51', NULL),
(11, 15, 'cod', 1234.00, 'unpaid', NULL, NULL, NULL, 0, NULL, '2026-12-10 20:38:31', NULL),
(12, 16, 'cod', 15990000.00, 'unpaid', NULL, NULL, NULL, 0, NULL, '2026-12-10 22:14:58', NULL),
(13, 17, 'cod', 4690000.00, 'paid', NULL, NULL, '2026-12-11 07:38:02', 0, 'Admin xác nhận đã thu tiền COD', '2026-12-11 07:32:27', '2026-12-11 07:38:02'),
(14, 18, 'cod', 20680000.00, 'unpaid', NULL, NULL, NULL, 0, NULL, '2026-12-11 07:37:23', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int UNSIGNED NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `brand` varchar(120) NOT NULL,
  `description` text,
  `image_list` json DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'dang_ban',
  `added_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `list_price` decimal(15,2) DEFAULT NULL,
  `old_price` decimal(15,2) DEFAULT NULL,
  `screen` varchar(50) DEFAULT NULL,
  `chip` varchar(100) DEFAULT NULL,
  `promotion_label` varchar(80) DEFAULT NULL,
  `slug` varchar(220) DEFAULT NULL,
  `technical_specs` text,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `fk_products_categories` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `brand`, `description`, `image_list`, `status`, `added_at`, `list_price`, `old_price`, `screen`, `chip`, `promotion_label`, `slug`, `technical_specs`, `is_featured`, `updated_at`) VALUES
(1, 1, 'iPhone 16 Pro Max', 'Apple', 'Sản phẩm iPhone 16 Pro Max chính hãng, màn hình 6,9″, vi xử lý A18 Pro. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-1.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 29490000.00, 34990000.00, '6,9″', 'A18 Pro', 'Bán chạy', 'iphone-16-pro-max-1', NULL, 0, NULL),
(2, 2, 'Samsung Galaxy S25 Ultra', 'Samsung', 'Sản phẩm Samsung Galaxy S25 Ultra chính hãng, màn hình 6,9″, vi xử lý Snapdragon 8 Elite. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-2.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 27990000.00, 33990000.00, '6,9″', 'Snapdragon 8 Elite', 'Giảm 17%', 'samsung-galaxy-s25-ultra-2', NULL, 0, NULL),
(3, 1, 'iPhone 16', 'Apple', 'Sản phẩm iPhone 16 chính hãng, màn hình 6,1″, vi xử lý A18. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-3.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 19490000.00, 22990000.00, '6,1″', 'A18', '', 'iphone-16-3', NULL, 0, NULL),
(4, 2, 'Samsung Galaxy A56 5G', 'Samsung', 'Sản phẩm Samsung Galaxy A56 5G chính hãng, màn hình 6,7″, vi xử lý Exynos 1580. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-4.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 8990000.00, 9990000.00, '6,7″', 'Exynos 1580', 'Trả góp 0%', 'samsung-galaxy-a56-5g-4', NULL, 0, NULL),
(5, 3, 'Xiaomi 15', 'Xiaomi', 'Sản phẩm Xiaomi 15 chính hãng, màn hình 6,36″, vi xử lý Snapdragon 8 Elite. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-5.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 19990000.00, 22990000.00, '6,36″', 'Snapdragon 8 Elite', '', 'xiaomi-15-5', NULL, 1, '2026-12-03 09:05:53'),
(6, 4, 'OPPO Reno13 5G', 'OPPO', 'Sản phẩm OPPO Reno13 5G chính hãng, màn hình 6,59″, vi xử lý Dimensity 8350. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-6.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 13490000.00, 15990000.00, '6,59″', 'Dimensity 8350', '', 'oppo-reno13-5g-6', NULL, 1, '2026-12-03 09:05:25'),
(7, 5, 'Google Pixel 9', 'Google', 'Sản phẩm Google Pixel 9 chính hãng, màn hình 6,3″, vi xử lý Google Tensor G4. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-7.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 15990000.00, 18990000.00, '6,3″', 'Google Tensor G4', '', 'google-pixel-9-7', NULL, 1, '2026-12-03 09:05:18'),
(8, 3, 'Xiaomi Redmi Note 14', 'Xiaomi', 'Sản phẩm Xiaomi Redmi Note 14 chính hãng, màn hình 6,67″, vi xử lý Helio G99-Ultra. Bảo hành 12 tháng tại hệ thống XSHOP toàn quốc.', '[\"phone-8.webp\"]', 'dang_ban', '2026-11-18 13:19:37', 4690000.00, 5290000.00, '6,67″', 'Helio G99-Ultra', '', 'xiaomi-redmi-note-14-8', NULL, 1, '2026-12-03 09:05:13'),
(11, 1, 'iphone duo', 'Apple', '123', '[\"uploads/7b144db29a7482f7dcff9668620f6dbe.png\"]', 'ngung_ban', '2026-11-18 13:32:28', 50000000.00, 60000000.00, '7.6', 'a18', 'bán chạy', 'iphone-duo-11', NULL, 1, '2026-12-03 09:05:07'),
(15, 5, 'iPhone 17 Pro Max', 'Google', '1235', '[\"assets/uploads/products/d91b8b636d12e2901b1ab1c6efe67b6c.png\", \"assets/uploads/products/c553070120c6bca3813dbfdb33ca662e.png\", \"assets/uploads/products/72552c0813842d080837a6f3383d2d3d.png\"]', 'dang_ban', '2026-11-23 18:27:34', 34990000.00, 37990000.00, '', 'A19 Pro', 'Hàng mới', NULL, NULL, 0, '2026-12-07 09:33:58');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_variants`
--

DROP TABLE IF EXISTS `product_variants`;
CREATE TABLE IF NOT EXISTS `product_variants` (
  `variant_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` int UNSIGNED NOT NULL,
  `sku` varchar(100) NOT NULL,
  `ram` int UNSIGNED NOT NULL,
  `storage` int UNSIGNED NOT NULL,
  `color` varchar(80) NOT NULL,
  `sale_price` decimal(15,2) NOT NULL,
  `stock_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `is_on_sale` tinyint(1) NOT NULL DEFAULT '1',
  `discount_price` decimal(15,2) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`variant_id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `fk_product_variants_products` (`product_id`)
) ;

--
-- Đang đổ dữ liệu cho bảng `product_variants`
--

INSERT INTO `product_variants` (`variant_id`, `product_id`, `sku`, `ram`, `storage`, `color`, `sale_price`, `stock_quantity`, `is_on_sale`, `discount_price`, `created_at`, `updated_at`) VALUES
(1, 1, 'SKU-1-1', 8, 256, 'Titan đen', 29490000.00, 14, 1, NULL, '2026-11-21 07:03:14', '2026-12-09 15:42:52'),
(2, 2, 'SKU-2-1', 12, 256, 'Titan xám', 27990000.00, 10, 1, NULL, '2026-11-21 07:03:14', NULL),
(3, 3, 'SKU-3-1', 8, 128, 'Xanh lưu ly', 19490000.00, 11, 1, NULL, '2026-11-21 07:03:14', NULL),
(4, 4, 'SKU-4-1', 8, 128, 'Xanh bạc hà', 8990000.00, 16, 1, NULL, '2026-11-21 07:03:14', NULL),
(5, 5, 'SKU-5-1', 12, 256, 'Trắng', 19990000.00, 7, 1, NULL, '2026-11-21 07:03:14', NULL),
(6, 6, 'SKU-6-1', 12, 256, 'Tím', 13490000.00, 9, 1, NULL, '2026-11-21 07:03:14', NULL),
(7, 7, 'SKU-7-1', 12, 128, 'Đen', 15990000.00, 4, 1, NULL, '2026-11-21 07:03:14', '2026-12-11 07:39:02'),
(8, 8, 'SKU-8-1', 6, 128, 'Xanh lá', 4690000.00, 16, 1, NULL, '2026-11-21 07:03:14', '2026-12-11 07:39:02'),
(9, 1, 'SKU-1-37c8cf', 8, 256, 'Titan đen', 29490000.00, 14, 1, NULL, '2026-11-21 07:03:14', NULL),
(10, 1, 'SKU-1-6686f3', 8, 512, 'Trắng', 31290000.00, 5, 1, NULL, '2026-11-21 07:03:14', NULL),
(11, 2, 'SKU-2-9aff96', 12, 256, 'Titan xám', 27990000.00, 10, 1, NULL, '2026-11-21 07:03:14', NULL),
(12, 2, 'SKU-2-7d3093', 12, 512, 'Đen', 29790000.00, 5, 1, NULL, '2026-11-21 07:03:14', NULL),
(13, 3, 'SKU-3-fee42b', 8, 128, 'Xanh lưu ly', 19490000.00, 11, 1, NULL, '2026-11-21 07:03:14', NULL),
(14, 3, 'SKU-3-b6826d', 8, 256, 'Trắng', 21290000.00, 5, 1, NULL, '2026-11-21 07:03:14', NULL),
(15, 4, 'SKU-4-dcc243', 8, 128, 'Xanh bạc hà', 8990000.00, 16, 1, NULL, '2026-11-21 07:03:14', NULL),
(16, 4, 'SKU-4-0acace', 8, 256, 'Đen', 10790000.00, 5, 1, NULL, '2026-11-21 07:03:14', NULL),
(17, 5, 'SKU-5-a731bf', 12, 256, 'Trắng', 19990000.00, 7, 1, NULL, '2026-11-21 07:03:14', NULL),
(18, 6, 'SKU-6-477e73', 12, 256, 'Tím', 13490000.00, 9, 1, NULL, '2026-11-21 07:03:14', NULL),
(19, 7, 'SKU-7-a3fb42', 12, 128, 'Đen', 15990000.00, 5, 1, NULL, '2026-11-21 07:03:14', NULL),
(20, 8, 'SKU-8-da7cb8', 6, 128, 'Xanh lá', 4690000.00, 17, 1, NULL, '2026-11-21 07:03:14', NULL),
(23, 11, 'SKU-11-1', 8, 128, 'Tiêu chuẩn', 50000000.00, 20, 0, NULL, '2026-11-21 07:03:14', NULL),
(28, 15, 'IP17PM-256-orange', 8, 256, 'Cam vu tru', 33990000.00, 10, 1, NULL, '2026-11-25 15:21:45', NULL),
(30, 15, 'IP17PM-256-dark', 12, 256, 'Dark', 40000000.00, 7, 1, NULL, '2026-12-07 09:35:09', '2026-12-10 22:13:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `review_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `product_id` int UNSIGNED NOT NULL,
  `order_detail_id` int UNSIGNED DEFAULT NULL,
  `rating` int NOT NULL,
  `content` text,
  `status` varchar(40) NOT NULL DEFAULT 'cho_duyet',
  `reviewed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `reply_content` text,
  `replied_by_id` int UNSIGNED DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_user_product_review` (`user_id`,`product_id`),
  KEY `fk_reviews_users` (`user_id`),
  KEY `fk_reviews_products` (`product_id`),
  KEY `fk_reviews_order_detail` (`order_detail_id`),
  KEY `fk_reviews_replied_by` (`replied_by_id`)
) ;

--
-- Đang đổ dữ liệu cho bảng `reviews`
--

INSERT INTO `reviews` (`review_id`, `user_id`, `product_id`, `order_detail_id`, `rating`, `content`, `status`, `reviewed_at`, `updated_at`, `reply_content`, `replied_by_id`, `replied_at`) VALUES
(6, 1, 8, 9, 1, 'ship quá lâu', '1', '2026-12-10 22:17:28', '2026-12-10 22:50:52', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `description` text,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'admin', 'Quản trị viên hệ thống, toàn quyền quản lý'),
(2, 'employee', 'Nhân viên xử lý đơn hàng và chăm sóc khách hàng'),
(3, 'customer', 'Khách hàng mua sắm trên hệ thống');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` int UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'hoat_dong',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `address` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_users_roles` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `full_name`, `email`, `password_hash`, `phone`, `status`, `created_at`, `address`, `updated_at`) VALUES
(1, 1, 'Nguyễn Quản Trị', 'admin@dtdshop.vn', '$2y$10$SX5zHbainzEHb9fTvUSde.e5YtyilxD2FNyJ/47bm.YrPIeLnh0nG', '0901000001', '1', '2026-11-29 19:08:17', 'Trụ sở chính DTD Shop, Hà Nội', '2026-12-09 19:53:26'),
(2, 2, 'Trần Nhân Viên 1', 'nv1@dtdshop.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0902000002', '1', '2026-11-29 19:08:17', 'Cơ sở 1, Quận Cầu Giấy, Hà Nội', '2026-11-29 20:58:23'),
(3, 2, 'Lê Nhân Viên 2', 'nv2@dtdshop.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0902000003', '1', '2026-11-29 19:08:17', 'Cơ sở 2, Quận 1, TP.HCM', '2026-11-29 20:58:23'),
(4, 3, 'Phạm Khách Hàng A', 'khachhang1@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0988111222', '1', '2026-11-29 19:08:17', 'Số 15 Phố Huế, Hai Bà Trưng, Hà Nội', '2026-11-29 20:58:23'),
(5, 3, 'Hoàng Khách Hàng B', 'khachhang2@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0977333444', '1', '2026-11-29 19:08:17', 'Số 220 Nguyễn Trãi, Thanh Xuân, Hà Nội', '2026-12-02 10:28:34'),
(6, 3, 'Nguyễn Văn Dân', 'danrua7@gmail.com', '$2y$10$W3QZluGweKlawrb7PjgjmOjow4LtChqYbSnY9tIYqHJDzBsw1nPfC', '0966935765', '1', '2026-12-02 11:18:55', '271 P Lê Thánh Tông', '2026-12-02 23:09:59');

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Các ràng buộc cho bảng `order_assignments`
--
ALTER TABLE `order_assignments`
  ADD CONSTRAINT `fk_assignments_assigned_by` FOREIGN KEY (`assigned_by_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_assignments_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_order_assignments_orders` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

--
-- Các ràng buộc cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `fk_order_details_orders` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `fk_order_details_variants` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`);

--
-- Các ràng buộc cho bảng `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD CONSTRAINT `fk_order_history_updated_by` FOREIGN KEY (`updated_by_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_order_status_history_orders` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

--
-- Các ràng buộc cho bảng `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_orders` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_categories` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Các ràng buộc cho bảng `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_product_variants_products` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Các ràng buộc cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_order_detail` FOREIGN KEY (`order_detail_id`) REFERENCES `order_details` (`order_detail_id`),
  ADD CONSTRAINT `fk_reviews_products` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `fk_reviews_replied_by` FOREIGN KEY (`replied_by_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_reviews_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Các ràng buộc cho bảng `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_roles` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
