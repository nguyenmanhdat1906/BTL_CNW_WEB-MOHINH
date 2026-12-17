-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 06, 2026 lúc 08:55 AM
-- Phiên bản máy phục vụ: 10.11.16-MariaDB
-- Phiên bản PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `web_mohinh`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `parent_id` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `code`, `name`, `parent_id`) VALUES
(1, 'HG', 'High Grade (HG 1/144)', 0),
(2, 'RG', 'Real Grade (RG 1/144)', 0),
(3, 'MG', 'Master Grade (MG 1/100)', 0),
(4, 'PG', 'Perfect Grade (PG 1/60)', 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `total_price` int(11) NOT NULL,
  `status` varchar(50) DEFAULT 'Chờ xác nhận',
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `grade` varchar(20) NOT NULL,
  `series` varchar(150) NOT NULL,
  `price` int(11) NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `name`, `grade`, `series`, `price`, `image`) VALUES
(1, 'MGEX Strike Freedom Gundam', 'MG', 'Mobile Suit Gundam SEED Destiny', 3450000, 'images/1796287457_gundam-wings-sword-hd-wallpaper-uhdpaper.com-2@5@a.jpg'),
(2, 'RG RX-93ff Nu Gundam', 'RG', 'Char\'s Counterattack', 1150000, 'images/1796287296_nu.jpg'),
(3, 'PG RX-0 Unicorn Gundam', 'PG', 'Mobile Suit Gundam Unicorn', 4800000, 'images/1796287117_unicorn.jpg'),
(4, 'HG Gundam Aerial Rebuild', 'HG', 'The Witch from Mercury', 480000, 'images/1796287014_aerial.jpg'),
(5, 'MG ASW-G-08 Gundam Barbatos', 'MG', 'Iron-Blooded Orphans', 1250000, 'images/1796286815_barbatos.jpg'),
(6, 'RG MSN-04 Sazabi', 'RG', 'Char\'s Counterattack', 1100000, 'images/1796286594_sabi.jpg');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `role` varchar(20) DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `role`) VALUES
(1, 'danguyen', 'nguyenmanhdat1906@gmail.com', '$2y$12$ICheTPG4zh4sJFSdyRpnteIUMRstotmykYoiLu.ZSc2LHl8qL2dd.', '2026-11-17 04:12:12', 'user'),
(2, 'admin', 'admin@gunplahub.vn', '$2y$12$jvHcBVvANR89/Scy3C4mp.6D7x6reydGpN5bNvCXoLDts33Qehhdm', '2026-11-26 06:50:16', 'admin');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

-- --------------------------------------------------------

--
-- Cấu trúc các bảng phân quyền RBAC
--

CREATE TABLE `roles` (
  `code` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `code` varchar(60) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_code` varchar(30) NOT NULL,
  `permission_code` varchar(60) NOT NULL,
  PRIMARY KEY (`role_code`, `permission_code`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_code`)
    REFERENCES `roles` (`code`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_permissions_permission` FOREIGN KEY (`permission_code`)
    REFERENCES `permissions` (`code`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_permissions` (
  `user_id` int(11) NOT NULL,
  `permission_code` varchar(60) NOT NULL,
  `is_granted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `permission_code`),
  CONSTRAINT `fk_user_permissions_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_permissions_permission` FOREIGN KEY (`permission_code`)
    REFERENCES `permissions` (`code`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dữ liệu mặc định cho các bảng phân quyền
--

INSERT INTO `roles` (`code`, `name`) VALUES
  ('admin', 'Quản trị viên'),
  ('staff', 'Nhân viên'),
  ('user', 'Khách hàng');

INSERT INTO `permissions` (`code`, `name`, `description`) VALUES
  ('order.view', 'Xem đơn hàng của tôi', 'Xem lịch sử đơn hàng cá nhân'),
  ('order.create', 'Tạo đơn hàng', 'Đặt hàng từ cửa hàng'),
  ('product.manage', 'Quản lý sản phẩm', 'Thêm, sửa và xóa sản phẩm'),
  ('category.manage', 'Quản lý danh mục', 'Thêm và xóa danh mục sản phẩm'),
  ('order.manage', 'Quản lý đơn hàng', 'Xem và cập nhật trạng thái đơn hàng'),
  ('user.manage', 'Quản lý tài khoản', 'Tạo, sửa, xóa tài khoản và vai trò'),
  ('permission.manage', 'Phân quyền', 'Cấp quyền cho các vai trò');

INSERT INTO `role_permissions` (`role_code`, `permission_code`) VALUES
  ('staff', 'product.manage'),
  ('staff', 'category.manage'),
  ('staff', 'order.manage'),
  ('staff', 'order.view'),
  ('staff', 'order.create'),
  ('user', 'order.view'),
  ('user', 'order.create');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
