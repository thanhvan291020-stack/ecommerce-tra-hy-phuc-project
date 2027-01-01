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
-- Cấu trúc bảng cho bảng `elf_defaulthpi_ingredients`
--

CREATE TABLE `elf_defaulthpi_ingredients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sku` varchar(100) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `unit` varchar(30) NOT NULL,
  `package_unit` varchar(30) DEFAULT NULL,
  `conversion_rate` decimal(15,3) DEFAULT NULL,
  `min_stock` decimal(15,3) NOT NULL DEFAULT 0.000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Đang đổ dữ liệu cho bảng `elf_defaulthpi_ingredients`
--

INSERT INTO `elf_defaulthpi_ingredients` (`id`, `sku`, `name`, `category`, `unit`, `package_unit`, `conversion_rate`, `min_stock`, `is_active`, `created_at`) VALUES
(1, 'NL-TRA-001', 'Trà nền', 'Trà nền', 'g', 'Bịch', 250.000, 50.000, 1, '2026-12-28 00:18:47'),
(2, 'NL-TD-001', 'Táo đỏ', 'Thảo mộc', 'g', 'Túi', 250.000, 50.000, 1, '2026-12-28 00:19:12'),
(3, 'NL-KT-001', 'Kỷ tử', 'Thảo mộc', 'g', 'Túi', 100.000, 20.000, 1, '2026-12-28 00:19:40'),
(4, 'NL-LN-001', 'Long nhãn', 'Thảo mộc', 'g', 'Túi', 200.000, 50.000, 1, '2026-12-28 00:20:17'),
(5, 'NL-HS-001', 'Hạt sen', 'Thảo mộc', 'g', 'Bịch', 250.000, 50.000, 1, '2026-12-28 00:20:54'),
(6, 'NL-DP-001', 'Đường phèn', 'Đường và chất tạo ngọt', 'g', 'Bịch', 500.000, 100.000, 1, '2026-12-28 00:21:31'),
(7, 'NL-CU-001', 'Hoa cúc', 'Hoa, lá và gia vị', 'g', 'Túi', 50.000, 0.000, 1, '2026-12-29 01:21:11'),
(8, 'NL-TS-001', 'Tâm sen', 'Hoa, lá và gia vị', 'g', 'Túi', 50.000, 0.000, 1, '2026-12-29 01:21:11'),
(9, 'NL-G-001', 'Gừng', 'Hoa, lá và gia vị', 'g', 'Túi', 100.000, 0.000, 1, '2026-12-29 01:21:11'),
(10, 'NL-DD-001', 'Đậu đen', 'Hạt và ngũ cốc', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(11, 'NL-MD-001', 'Mè đen', 'Hạt và ngũ cốc', 'g', 'Túi', 100.000, 0.000, 1, '2026-12-29 01:21:11'),
(12, 'NL-GN-001', 'Gạo nếp cẩm', 'Hạt và ngũ cốc', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(13, 'NL-OD-001', 'Đậu nành đen', 'Hạt và ngũ cốc', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(14, 'NL-DT-001', 'Dâu tằm khô', 'Trái cây khô', 'g', 'Túi', 100.000, 0.000, 1, '2026-12-29 01:21:11'),
(15, 'NL-DAO-001', 'Đào cắt miếng', 'Trái cây tươi', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(16, 'NL-SL-001', 'Siro lựu', 'Đường, siro và chất tạo ngọt', 'ml', 'Chai', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(17, 'NL-LU-001', 'Hạt lựu', 'Trái cây tươi', 'g', 'Túi', 100.000, 0.000, 1, '2026-12-29 01:21:11'),
(18, 'NL-QH-001', 'Quế hoa', 'Hoa, lá và gia vị', 'g', 'Túi', 50.000, 0.000, 1, '2026-12-29 01:21:11'),
(19, 'NL-TT-001', 'Lá tía tô', 'Hoa, lá và gia vị', 'g', 'Túi', 100.000, 0.000, 1, '2026-12-29 01:21:11'),
(20, 'NL-TAC-001', 'Tắc', 'Trái cây tươi', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(21, 'NL-SD-001', 'Sữa đặc', 'Sữa và kem', 'g', 'Hộp', 380.000, 0.000, 1, '2026-12-29 01:21:11'),
(22, 'NL-ST-001', 'Sữa tươi', 'Sữa và kem', 'ml', 'Hộp', 1000.000, 0.000, 1, '2026-12-29 01:21:11'),
(23, 'NL-BS-001', 'Bột sữa', 'Sữa và kem', 'g', 'Túi', 500.000, 0.000, 1, '2026-12-29 01:21:11'),
(24, 'NL-DAU-001', 'Dâu tây', 'Trái cây tươi', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(25, 'NL-SDA-001', 'Siro dâu', 'Đường, siro và chất tạo ngọt', 'ml', 'Chai', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(26, 'NL-K-001', 'Kem sữa', 'Sữa và kem', 'ml', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:21:11'),
(27, 'NL-O-001', 'Bánh Oreo vụn', 'Nguyên liệu khác', 'g', 'Túi', 100.000, 0.000, 1, '2026-12-29 01:21:11'),
(28, 'NL-DL-001', 'Dưa lưới', 'Trái cây tươi', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(29, 'NL-TH-001', 'Thơm', 'Trái cây tươi', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:21:11'),
(30, 'NL-GE-001', 'Gelatin', 'Nguyên liệu khác', 'g', 'Túi', 50.000, 0.000, 1, '2026-12-29 01:21:11'),
(31, 'NL-N-001', 'Nước lọc', 'Nguyên liệu khác', 'ml', 'Can', 20000.000, 0.000, 1, '2026-12-29 01:21:11'),
(32, 'NL-DA-001', 'Đá viên', 'Nguyên liệu khác', 'g', 'Bịch', 5000.000, 0.000, 1, '2026-12-29 01:21:11'),
(39, 'TP-TRANCHAU3Q-07', 'Trân châu trắng 3Q', 'Topping chế biến sẵn', 'g', 'Bịch', 1000.000, 0.000, 1, '2026-12-29 01:21:11'),
(62, 'TP-HATSEN-12', 'Hạt sen', 'Topping chế biến sẵn', 'g', 'Túi', 500.000, 0.000, 1, '2026-12-29 01:28:39'),
(70, 'TP-PHOMCAIPHE-01', 'Thạch phomai cà phê', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(71, 'TP-QUEHOA-02', 'Thạch quế hoa', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(72, 'TP-LUUDO-03', 'Thạch lựu đỏ', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(73, 'TP-DAUBIEC-04', 'Thạch hoa đậu biếc', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(74, 'TP-SUONGSAO-05', 'Thạch sương sáo', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(75, 'TP-HATNO-06', 'Hạt nổ củ năng', 'Topping chế biến sẵn', 'g', 'Hũ', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(76, 'TP-TRANCHAUOL-08', 'Trân châu olong', 'Topping chế biến sẵn', 'g', 'Bịch', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(77, 'TP-KIMCUONG-09', 'Trân châu kim cương phô mai', 'Topping chế biến sẵn', 'g', 'Bịch', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(78, 'TP-KHUCBATCHA-10', 'Khúc bạch matcha', 'Topping chế biến sẵn', 'g', 'Hộp', 250.000, 0.000, 1, '2026-12-29 01:34:31'),
(79, 'TP-KHUCBPHMAI-11', 'Khúc bạch phomai', 'Topping chế biến sẵn', 'g', 'Hộp', 250.000, 0.000, 1, '2026-12-29 01:34:31'),
(80, 'TP-TAOTAU-13', 'Táo tàu - Kỷ tử', 'Topping chế biến sẵn', 'g', 'Túi', 250.000, 0.000, 1, '2026-12-29 01:34:31'),
(81, 'TP-THACHDAU-14', 'Thạch dâu', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(82, 'TP-SAMDUA-15', 'Thạch sâm dứa', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(83, 'TP-THACHTRAI-16', 'Thạch trái cây', 'Topping chế biến sẵn', 'g', 'Hộp', 500.000, 0.000, 1, '2026-12-29 01:34:31'),
(84, 'TK-CHANHSA-01', 'Trà Chanh Sả Gừng Lá Dứa', 'Trà khô túi lọc', 'hộp', 'Hộp', 1.000, 0.000, 1, '2026-12-29 01:34:31'),
(85, 'TK-GAOLUT8VI-02', 'Trà Gạo Lứt Thảo Mộc 8 Vị', 'Trà khô túi lọc', 'hộp', 'Hộp', 1.000, 0.000, 1, '2026-12-29 01:34:31'),
(86, 'TK-GUNGNAU-03', 'Trà Gừng Đường Nâu Thảo Mộc', 'Trà khô túi lọc', 'hộp', 'Hộp', 1.000, 0.000, 1, '2026-12-29 01:34:31');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `elf_defaulthpi_ingredients`
--
ALTER TABLE `elf_defaulthpi_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `elf_defaulthpi_ingredients`
--
ALTER TABLE `elf_defaulthpi_ingredients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
