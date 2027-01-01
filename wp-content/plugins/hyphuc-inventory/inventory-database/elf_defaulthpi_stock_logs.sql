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
-- Cấu trúc bảng cho bảng `elf_defaulthpi_stock_logs`
--

CREATE TABLE `elf_defaulthpi_stock_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ingredient_id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `quantity_change` decimal(15,3) NOT NULL,
  `quantity_before` decimal(15,3) NOT NULL,
  `quantity_after` decimal(15,3) NOT NULL,
  `event_key` varchar(150) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Đang đổ dữ liệu cho bảng `elf_defaulthpi_stock_logs`
--

INSERT INTO `elf_defaulthpi_stock_logs` (`id`, `ingredient_id`, `batch_id`, `order_id`, `user_id`, `action_type`, `quantity_change`, `quantity_before`, `quantity_after`, `event_key`, `note`, `created_at`) VALUES
(1, 1, 1, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_1', 'Nhập 1 Bịch, quy đổi 250 g/Bịch. ', '2026-12-28 00:23:04'),
(2, 2, 2, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_2', 'Nhập 1 Túi, quy đổi 250 g/Túi. ', '2026-12-28 00:23:46'),
(3, 3, 3, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_3', 'Nhập 1 Túi, quy đổi 100 g/Túi. ', '2026-12-28 00:24:15'),
(4, 4, 4, NULL, 1, 'stock_in', 200.000, 0.000, 200.000, 'stock_in_4', 'Nhập 1 Túi, quy đổi 200 g/Túi. ', '2026-12-28 00:24:31'),
(5, 5, 5, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_5', 'Nhập 1 Bịch, quy đổi 250 g/Bịch. ', '2026-12-28 00:24:50'),
(6, 6, 6, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_6', 'Nhập 1 Bịch, quy đổi 500 g/Bịch. ', '2026-12-28 00:25:26'),
(7, 7, 7, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_7', 'Nhập lô đầu · 1 Túi × 50 g', '2026-12-29 01:39:19'),
(8, 8, 8, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_8', 'Nhập lô đầu · 1 Túi × 50 g', '2026-12-29 01:39:19'),
(9, 9, 9, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_9', 'Nhập lô đầu · 1 Túi × 100 g', '2026-12-29 01:39:19'),
(10, 10, 10, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_10', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(11, 11, 11, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_11', 'Nhập lô đầu · 1 Túi × 100 g', '2026-12-29 01:39:19'),
(12, 12, 12, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_12', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(13, 13, 13, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_13', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(14, 14, 14, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_14', 'Nhập lô đầu · 1 Túi × 100 g', '2026-12-29 01:39:19'),
(15, 15, 15, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_15', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(16, 16, 16, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_16', 'Nhập lô đầu · 1 Chai × 250 ml', '2026-12-29 01:39:19'),
(17, 17, 17, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_17', 'Nhập lô đầu · 1 Túi × 100 g', '2026-12-29 01:39:19'),
(18, 18, 18, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_18', 'Nhập lô đầu · 1 Túi × 50 g', '2026-12-29 01:39:19'),
(19, 19, 19, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_19', 'Nhập lô đầu · 1 Túi × 100 g', '2026-12-29 01:39:19'),
(20, 20, 20, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_20', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(21, 21, 21, NULL, 1, 'stock_in', 380.000, 0.000, 380.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_21', 'Nhập lô đầu · 1 Hộp × 380 g', '2026-12-29 01:39:19'),
(22, 22, 22, NULL, 1, 'stock_in', 1000.000, 0.000, 1000.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_22', 'Nhập lô đầu · 1 Hộp × 1000 ml', '2026-12-29 01:39:19'),
(23, 23, 23, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_23', 'Nhập lô đầu · 1 Túi × 500 g', '2026-12-29 01:39:19'),
(24, 24, 24, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_24', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(25, 25, 25, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_25', 'Nhập lô đầu · 1 Chai × 250 ml', '2026-12-29 01:39:19'),
(26, 26, 26, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_26', 'Nhập lô đầu · 1 Hộp × 500 ml', '2026-12-29 01:39:19'),
(27, 27, 27, NULL, 1, 'stock_in', 100.000, 0.000, 100.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_27', 'Nhập lô đầu · 1 Túi × 100 g', '2026-12-29 01:39:19'),
(28, 28, 28, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_28', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(29, 29, 29, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_29', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(30, 30, 30, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_30', 'Nhập lô đầu · 1 Túi × 50 g', '2026-12-29 01:39:19'),
(31, 31, 31, NULL, 1, 'stock_in', 20000.000, 0.000, 20000.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_31', 'Nhập lô đầu · 1 Can × 20000 ml', '2026-12-29 01:39:19'),
(32, 32, 32, NULL, 1, 'stock_in', 5000.000, 0.000, 5000.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_32', 'Nhập lô đầu · 1 Bịch × 5000 g', '2026-12-29 01:39:19'),
(33, 39, 33, NULL, 1, 'stock_in', 1000.000, 0.000, 1000.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_39', 'Nhập lô đầu · 1 Bịch × 1000 g', '2026-12-29 01:39:19'),
(34, 62, 34, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_62', 'Nhập lô đầu · 1 Túi × 500 g', '2026-12-29 01:39:19'),
(35, 70, 35, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_70', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(36, 71, 36, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_71', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(37, 72, 37, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_72', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(38, 73, 38, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_73', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(39, 74, 39, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_74', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(40, 75, 40, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_75', 'Nhập lô đầu · 1 Hũ × 500 g', '2026-12-29 01:39:19'),
(41, 76, 41, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_76', 'Nhập lô đầu · 1 Bịch × 500 g', '2026-12-29 01:39:19'),
(42, 77, 42, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_77', 'Nhập lô đầu · 1 Bịch × 500 g', '2026-12-29 01:39:19'),
(43, 78, 43, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_78', 'Nhập lô đầu · 1 Hộp × 250 g', '2026-12-29 01:39:19'),
(44, 79, 44, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_79', 'Nhập lô đầu · 1 Hộp × 250 g', '2026-12-29 01:39:19'),
(45, 80, 45, NULL, 1, 'stock_in', 250.000, 0.000, 250.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_80', 'Nhập lô đầu · 1 Túi × 250 g', '2026-12-29 01:39:19'),
(46, 81, 46, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_81', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(47, 82, 47, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_82', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(48, 83, 48, NULL, 1, 'stock_in', 500.000, 0.000, 500.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_83', 'Nhập lô đầu · 1 Hộp × 500 g', '2026-12-29 01:39:19'),
(49, 84, 49, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_84', 'Nhập lô đầu · 50 Hộp × 1 hộp', '2026-12-29 01:39:19'),
(50, 85, 50, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_85', 'Nhập lô đầu · 50 Hộp × 1 hộp', '2026-12-29 01:39:19'),
(51, 86, 51, NULL, 1, 'stock_in', 50.000, 0.000, 50.000, 'stock_in_bulk_6e6592d7-da75-4877-81a0-3fac910ef372_86', 'Nhập lô đầu · 50 Hộp × 1 hộp', '2026-12-29 01:39:19'),
(52, 1, 1, 695, 1, 'hpi_out', -10.000, 250.000, 240.000, 'hpi:695:0:1', 'LO-TRA-001 -10 g', '2026-12-29 01:47:01'),
(53, 2, 2, 695, 1, 'hpi_out', -18.000, 250.000, 232.000, 'hpi:695:0:2', 'LO-TD-001 -18 g', '2026-12-29 01:47:01'),
(54, 3, 3, 695, 1, 'hpi_out', -8.000, 100.000, 92.000, 'hpi:695:0:3', 'LO-KT-001 -8 g', '2026-12-29 01:47:01'),
(55, 4, 4, 695, 1, 'hpi_out', -12.000, 200.000, 188.000, 'hpi:695:0:4', 'LO-LN-001 -12 g', '2026-12-29 01:47:01'),
(56, 5, 5, 695, 1, 'hpi_out', -20.000, 250.000, 230.000, 'hpi:695:0:5', 'LO-HS-001 -20 g', '2026-12-29 01:47:01'),
(57, 6, 6, 695, 1, 'hpi_out', -30.000, 500.000, 470.000, 'hpi:695:0:6', 'LO-DP-001 -30 g', '2026-12-29 01:47:01'),
(58, 1, 1, 695, 1, 'hpi_back', 10.000, 240.000, 250.000, 'hpi:695:6:1', 'LO-TRA-001 10 g', '2026-12-29 01:49:52'),
(59, 2, 2, 695, 1, 'hpi_back', 18.000, 232.000, 250.000, 'hpi:695:6:2', 'LO-TD-001 18 g', '2026-12-29 01:49:52'),
(60, 3, 3, 695, 1, 'hpi_back', 8.000, 92.000, 100.000, 'hpi:695:6:3', 'LO-KT-001 8 g', '2026-12-29 01:49:52'),
(61, 4, 4, 695, 1, 'hpi_back', 12.000, 188.000, 200.000, 'hpi:695:6:4', 'LO-LN-001 12 g', '2026-12-29 01:49:52'),
(62, 5, 5, 695, 1, 'hpi_back', 20.000, 230.000, 250.000, 'hpi:695:6:5', 'LO-HS-001 20 g', '2026-12-29 01:49:52'),
(63, 6, 6, 695, 1, 'hpi_back', 30.000, 470.000, 500.000, 'hpi:695:6:6', 'LO-DP-001 30 g', '2026-12-29 01:49:52'),
(64, 1, 1, 696, 1, 'hpi_out', -7.500, 250.000, 242.500, 'hpi:696:0:1', 'LO-TRA-001 -7.5 g', '2026-12-29 01:52:08'),
(65, 2, 2, 696, 1, 'hpi_out', -15.000, 250.000, 235.000, 'hpi:696:0:2', 'LO-TD-001 -15 g', '2026-12-29 01:52:08'),
(66, 3, 3, 696, 1, 'hpi_out', -6.000, 100.000, 94.000, 'hpi:696:0:3', 'LO-KT-001 -6 g', '2026-12-29 01:52:08'),
(67, 4, 4, 696, 1, 'hpi_out', -9.000, 200.000, 191.000, 'hpi:696:0:4', 'LO-LN-001 -9 g', '2026-12-29 01:52:08'),
(68, 5, 5, 696, 1, 'hpi_out', -16.000, 250.000, 234.000, 'hpi:696:0:5', 'LO-HS-001 -16 g', '2026-12-29 01:52:08'),
(69, 6, 6, 696, 1, 'hpi_out', -22.500, 500.000, 477.500, 'hpi:696:0:6', 'LO-DP-001 -22.5 g', '2026-12-29 01:52:08'),
(70, 74, 39, 696, 1, 'hpi_out', -35.000, 500.000, 465.000, 'hpi:696:0:39', 'LO-TP-SUONGSAO-05 -35 g', '2026-12-29 01:52:08'),
(71, 1, 1, 697, 1, 'hpi_out', -10.000, 242.500, 232.500, 'hpi:697:0:1', 'LO-TRA-001 -10 g', '2026-12-31 21:27:45'),
(72, 2, 2, 697, 1, 'hpi_out', -18.000, 235.000, 217.000, 'hpi:697:0:2', 'LO-TD-001 -18 g', '2026-12-31 21:27:45'),
(73, 3, 3, 697, 1, 'hpi_out', -8.000, 94.000, 86.000, 'hpi:697:0:3', 'LO-KT-001 -8 g', '2026-12-31 21:27:45'),
(74, 4, 4, 697, 1, 'hpi_out', -12.000, 191.000, 179.000, 'hpi:697:0:4', 'LO-LN-001 -12 g', '2026-12-31 21:27:45'),
(75, 5, 5, 697, 1, 'hpi_out', -20.000, 234.000, 214.000, 'hpi:697:0:5', 'LO-HS-001 -20 g', '2026-12-31 21:27:45'),
(76, 6, 6, 697, 1, 'hpi_out', -30.000, 477.500, 447.500, 'hpi:697:0:6', 'LO-DP-001 -30 g', '2026-12-31 21:27:45'),
(77, 1, 1, 697, 1, 'hpi_back', 10.000, 232.500, 242.500, 'hpi:697:6:1', 'LO-TRA-001 10 g', '2026-12-31 22:41:36'),
(78, 2, 2, 697, 1, 'hpi_back', 18.000, 217.000, 235.000, 'hpi:697:6:2', 'LO-TD-001 18 g', '2026-12-31 22:41:36'),
(79, 3, 3, 697, 1, 'hpi_back', 8.000, 86.000, 94.000, 'hpi:697:6:3', 'LO-KT-001 8 g', '2026-12-31 22:41:36'),
(80, 4, 4, 697, 1, 'hpi_back', 12.000, 179.000, 191.000, 'hpi:697:6:4', 'LO-LN-001 12 g', '2026-12-31 22:41:36'),
(81, 5, 5, 697, 1, 'hpi_back', 20.000, 214.000, 234.000, 'hpi:697:6:5', 'LO-HS-001 20 g', '2026-12-31 22:41:36'),
(82, 6, 6, 697, 1, 'hpi_back', 30.000, 447.500, 477.500, 'hpi:697:6:6', 'LO-DP-001 30 g', '2026-12-31 22:41:36'),
(83, 6, 52, NULL, 1, 'stock_in', 20.000, 477.500, 497.500, 'stock_in_fcaf6ca2-1f76-4eee-9900-7b0d0d8692f1', 'Nhập 0.2 Túi, quy đổi 100 g/Túi. Kiểm thử FEFO', '2026-12-31 23:04:26');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `elf_defaulthpi_stock_logs`
--
ALTER TABLE `elf_defaulthpi_stock_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `event_key` (`event_key`),
  ADD KEY `ingredient_id` (`ingredient_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `batch_id` (`batch_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `elf_defaulthpi_stock_logs`
--
ALTER TABLE `elf_defaulthpi_stock_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
