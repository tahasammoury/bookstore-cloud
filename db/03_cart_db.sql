-- Cart Service Database Schema (`cart_db`)
-- Owns: `cart`, `wishlist`

CREATE DATABASE IF NOT EXISTS `cart_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `cart_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pro_id` int(11) NOT NULL,
  `pro_name` varchar(200) NOT NULL,
  `pro_image` varchar(200) NOT NULL,
  `pro_price` int(11) NOT NULL,
  `pro_amount` int(11) NOT NULL,
  `pro_file` varchar(200) NOT NULL,
  `user_id` int(11) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cart_user_pro` (`user_id`, `pro_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `cart` (`id`, `pro_id`, `pro_name`, `pro_image`, `pro_price`, `pro_amount`, `pro_file`, `user_id`, `create_at`) VALUES
(184, 1, 'Node Basics', 'node.png', 20, 1, 'node.pdf', 6, '2025-12-17 07:26:19')
ON DUPLICATE KEY UPDATE `pro_amount` = VALUES(`pro_amount`);

CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pro_id` int(11) NOT NULL,
  `pro_name` varchar(200) NOT NULL,
  `pro_image` varchar(200) NOT NULL,
  `pro_price` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wishlist_user_pro` (`user_id`, `pro_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
