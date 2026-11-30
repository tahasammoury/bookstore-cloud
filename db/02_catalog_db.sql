-- Catalog Service Database Schema (`catalog_db`)
-- Owns: `categories`, `products`

CREATE DATABASE IF NOT EXISTS `catalog_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `catalog_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(200) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categories` (`id`, `name`, `description`, `image`, `created_at`) VALUES
(1, 'Design', 'Assertively embrace best-of-breed markets through stand-alone value. Credibly promote adaptive "outside the box" thinkin', 'web-design.jpg', '2022-11-24 11:02:32'),
(3, 'Programming', 'Assertively embrace best-of-breed markets through stand-alone value. Credibly promote adaptive "outside the box" thinkin', 'images.jpg', '2022-11-24 11:02:32')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `image` varchar(200) NOT NULL,
  `price` int(11) NOT NULL,
  `file` text NOT NULL,
  `description` text NOT NULL,
  `status` int(1) NOT NULL DEFAULT 1,
  `category_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_products_category_status` (`category_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `products` (`id`, `name`, `image`, `price`, `file`, `description`, `status`, `category_id`, `created_at`) VALUES
(1, 'Node Basics', 'node.png', 20, 'node.pdf', 'Completely reintermediate cost effective scenarios for global web-readiness. Globally syndicate go forward potentialities for integrated leadership. Distinctively deliver excellent outsourcing before next-generation convergence. Enthusiastically ', 1, 3, '2022-11-21 11:14:13'),
(2, 'Django Basics', 'django.png', 10, 'django.pdf', 'Uniquely impact quality best practices without plug-and-play e-business. Assertively promote interoperable niches via multidisciplinary manufactured products. Assertively plagiarize team building processes with unique experiences. ', 1, 3, '2022-11-21 11:14:13'),
(4, 'web design basics', 'image.png', 20, 'file.pdf', 'Assertively embrace best-of-breed markets through stand-alone value. Credibly promote adaptive "outside the box" thinking after value-added expertise. Efficiently reinvent performance based ', 1, 1, '2022-11-24 12:34:00'),
(7, 'Flutter', 'flutter.webp', 20, 'PHP_Chapter8_Eng_Files.pdf', 'learn mobile developement with fluter', 1, 3, '2025-12-13 16:49:54')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
