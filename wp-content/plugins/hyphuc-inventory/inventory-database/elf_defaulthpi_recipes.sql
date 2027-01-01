-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 31, 2026 lúc 05:56 PM
-- Phiên bản máy phục vụ: 10.11.20-MariaDB
-- Phiên bản PHP: 8.6.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `trahyphuc_local`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `elf_defaulthpi_recipes`
--

CREATE TABLE `elf_defaulthpi_recipes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variation_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `size_code` varchar(50) NOT NULL DEFAULT '',
  `product_type` varchar(50) NOT NULL DEFAULT 'drink',
  `warning_threshold` int(11) UNSIGNED NOT NULL DEFAULT 10,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Đang đổ dữ liệu cho bảng `elf_defaulthpi_recipes`
--

INSERT INTO `elf_defaulthpi_recipes` (`id`, `product_id`, `variation_id`, `size_code`, `product_type`, `warning_threshold`, `is_active`, `created_at`) VALUES
(2, 91, 0, '', 'drink', 10, 1, '2026-12-29 00:27:03'),
(3, 104, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(4, 159, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(5, 171, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(6, 167, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(7, 51, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(8, 52, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(9, 53, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(10, 50, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(11, 85, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(12, 88, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(13, 174, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11'),
(14, 313, 0, '', 'drink', 10, 1, '2026-12-29 01:21:11');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `elf_defaulthpi_recipes`
--
ALTER TABLE `elf_defaulthpi_recipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_recipe` (`product_id`,`variation_id`,`size_code`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `elf_defaulthpi_recipes`
--
ALTER TABLE `elf_defaulthpi_recipes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
