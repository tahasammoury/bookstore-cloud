-- Order Service Database Schema (`order_db`)
-- Owns: `orders`

CREATE DATABASE IF NOT EXISTS `order_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `order_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(200) NOT NULL,
  `username` varchar(200) NOT NULL,
  `fname` varchar(200) NOT NULL,
  `lname` varchar(200) NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `zip_code` varchar(20) NOT NULL,
  `price` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `orders` (`id`, `email`, `username`, `fname`, `lname`, `address`, `city`, `zip_code`, `price`, `user_id`, `create_at`) VALUES
(66, 'taha@gmail.com', 'taha', 'taha', 'sammoury', 'afaf', 'khaldeh', '1234', '100.00', 6, '2025-12-15 16:31:08'),
(67, 'taha@gmail.com', 'taha', 'taha', 'sammoury', 'afaf', 'khaldeh', '1234', '20.00', 6, '2025-12-15 18:09:38'),
(68, 'taha@gmail.com', 'firstuser', 'taha', 'sammoury', 'afaf', 'khaldeh', '1234', '60.00', 9, '2025-12-17 06:58:53'),
(69, 'taha@gmail.com', 'firstuser', 'taha', 'sammoury', 'afaf', 'khaldeh', '1234', '60.00', 9, '2025-12-17 07:00:58'),
(70, 'taha@gmail.com', 'firstuser', 'taha', 'sammoury', 'afaf', 'khaldeh', '1234', '60.00', 9, '2025-12-17 07:01:06'),
(71, 'taha@gmail.com', 'firstuser', 'taha', 'sammoury', 'afaf', 'khaldeh', '1234', '60.00', 9, '2025-12-17 07:02:02')
ON DUPLICATE KEY UPDATE `price` = VALUES(`price`);
