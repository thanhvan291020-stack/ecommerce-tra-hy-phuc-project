-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 31, 2026 lúc 05:57 PM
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
-- Cấu trúc bảng cho bảng `elf_defaulthpi_recipe_items`
--

CREATE TABLE `elf_defaulthpi_recipe_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipe_id` bigint(20) UNSIGNED NOT NULL,
  `ingredient_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `portion_sample` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Đang đổ dữ liệu cho bảng `elf_defaulthpi_recipe_items`
--

INSERT INTO `elf_defaulthpi_recipe_items` (`id`, `recipe_id`, `ingredient_id`, `quantity`, `portion_sample`) VALUES
(7, 2, 1, 5.000, NULL),
(8, 2, 2, 9.000, '{\"amount\":\"3\",\"mode\":\"mieng\",\"pieces\":\"3\",\"grams\":\"9\"}'),
(9, 2, 3, 4.000, '{\"amount\":\"8\",\"mode\":\"hat\",\"pieces\":\"8\",\"grams\":\"4\"}'),
(10, 2, 4, 6.000, '{\"amount\":\"2\",\"mode\":\"cai\",\"pieces\":\"2\",\"grams\":\"6\"}'),
(11, 2, 5, 10.000, '{\"amount\":\"5\",\"mode\":\"hat\",\"pieces\":\"5\",\"grams\":\"10\"}'),
(12, 2, 6, 15.000, NULL),
(13, 3, 1, 4.000, NULL),
(14, 3, 7, 2.000, NULL),
(15, 3, 8, 1.000, NULL),
(16, 3, 2, 6.000, '{\"amount\":\"2\",\"mode\":\"mieng\",\"pieces\":\"1\",\"grams\":\"3\"}'),
(17, 3, 6, 12.000, NULL),
(18, 3, 31, 200.000, NULL),
(19, 3, 32, 100.000, NULL),
(20, 4, 1, 4.000, NULL),
(21, 4, 9, 3.000, NULL),
(22, 4, 2, 9.000, '{\"amount\":\"3\",\"mode\":\"mieng\",\"pieces\":\"1\",\"grams\":\"3\"}'),
(23, 4, 3, 3.000, '{\"amount\":\"6\",\"mode\":\"hat\",\"pieces\":\"1\",\"grams\":\"0.5\"}'),
(24, 4, 6, 12.000, NULL),
(25, 4, 31, 200.000, NULL),
(26, 4, 32, 100.000, NULL),
(27, 5, 10, 8.000, NULL),
(28, 5, 11, 3.000, NULL),
(29, 5, 12, 6.000, NULL),
(30, 5, 13, 6.000, NULL),
(31, 5, 14, 4.000, '{\"amount\":\"2\",\"mode\":\"qua\",\"pieces\":\"1\",\"grams\":\"2\"}'),
(32, 5, 6, 12.000, NULL),
(33, 5, 31, 200.000, NULL),
(34, 5, 32, 100.000, NULL),
(35, 6, 1, 5.000, NULL),
(36, 6, 15, 40.000, '{\"amount\":\"4\",\"mode\":\"mieng\",\"pieces\":\"1\",\"grams\":\"10\"}'),
(37, 6, 6, 12.000, NULL),
(38, 6, 31, 200.000, NULL),
(39, 6, 32, 100.000, NULL),
(40, 7, 1, 5.000, NULL),
(41, 7, 16, 20.000, NULL),
(42, 7, 17, 10.000, '{\"amount\":\"40\",\"mode\":\"hat\",\"pieces\":\"1\",\"grams\":\"0.25\"}'),
(43, 7, 6, 8.000, NULL),
(44, 7, 31, 200.000, NULL),
(45, 7, 32, 100.000, NULL),
(46, 8, 1, 5.000, NULL),
(47, 8, 18, 2.000, NULL),
(48, 8, 6, 12.000, NULL),
(49, 8, 31, 200.000, NULL),
(50, 8, 32, 100.000, NULL),
(51, 9, 19, 15.000, NULL),
(52, 9, 20, 15.000, '{\"amount\":\"1\",\"mode\":\"qua\",\"pieces\":\"1\",\"grams\":\"15\"}'),
(53, 9, 6, 15.000, NULL),
(54, 9, 31, 200.000, NULL),
(55, 9, 32, 100.000, NULL),
(56, 10, 1, 5.000, NULL),
(57, 10, 20, 30.000, '{\"amount\":\"2\",\"mode\":\"qua\",\"pieces\":\"1\",\"grams\":\"15\"}'),
(58, 10, 6, 15.000, NULL),
(59, 10, 31, 200.000, NULL),
(60, 10, 32, 100.000, NULL),
(61, 11, 1, 5.000, NULL),
(62, 11, 7, 1.000, NULL),
(63, 11, 23, 15.000, NULL),
(64, 11, 21, 15.000, NULL),
(65, 11, 31, 160.000, NULL),
(66, 11, 32, 100.000, NULL),
(67, 12, 1, 6.000, NULL),
(68, 12, 23, 20.000, NULL),
(69, 12, 21, 20.000, NULL),
(70, 12, 39, 35.000, NULL),
(71, 12, 31, 160.000, NULL),
(72, 12, 32, 100.000, NULL),
(73, 13, 1, 4.000, NULL),
(74, 13, 23, 10.000, NULL),
(75, 13, 22, 50.000, NULL),
(76, 13, 21, 10.000, NULL),
(77, 13, 31, 160.000, NULL),
(78, 13, 32, 100.000, NULL),
(79, 14, 1, 5.000, NULL),
(80, 14, 24, 30.000, '{\"amount\":\"6\",\"mode\":\"mieng\",\"pieces\":\"1\",\"grams\":\"5\"}'),
(81, 14, 25, 15.000, NULL),
(82, 14, 31, 200.000, NULL),
(83, 14, 32, 100.000, NULL);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `elf_defaulthpi_recipe_items`
--
ALTER TABLE `elf_defaulthpi_recipe_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `recipe_ingredient` (`recipe_id`,`ingredient_id`),
  ADD KEY `ingredient_id` (`ingredient_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `elf_defaulthpi_recipe_items`
--
ALTER TABLE `elf_defaulthpi_recipe_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
