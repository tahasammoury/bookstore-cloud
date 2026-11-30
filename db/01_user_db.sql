-- User Service Database Schema (`user_db`)
-- Owns: `users`, `admins`

CREATE DATABASE IF NOT EXISTS `user_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `user_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(200) NOT NULL,
  `adminname` varchar(200) NOT NULL,
  `mypassword` varchar(200) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admins` (`id`, `email`, `adminname`, `mypassword`, `created_at`) VALUES
(3, 'taha@gmail.com', 'taha', '$2y$10$t3GuCX3s.2YAr8Bbtq1Oe.4NCBUeP9eAVjQxK4KmbwoboR73hSFbi', '2025-12-13 20:27:54'),
(4, 'jad@gmail.com', 'jad', '$2y$10$3Ze2txwKGqVGBBMluctA2..sO83s8kNoQfth/Tmi0BFoMGYtAWHQm', '2025-12-14 07:33:03'),
(5, 'toufik@gmail.com', 'toufik', '$2y$10$F.DVp3UJ.aYngc4iXCBI3e9t2G6ewSeN92eKww1xL7YKCbPOdGaRu', '2025-12-14 07:33:38'),
(6, 'mhmd@gmail.com', 'mhmd', '$2y$10$IE.KjjcAAFmrk.0C8oRT..DGyB3kQYvmfKGxmpeZ.Omk9adCEz.Cy', '2025-12-14 07:34:02'),
(7, 'admin@bookstore.local', 'admin', '$2y$10$gVkmJWL7R7d0tt6T6Q8dxuMrZ0jiXOy2H/X51mYHjg5rlXl8Ms.ge', '2026-11-30 00:00:00')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(200) NOT NULL,
  `email` varchar(200) NOT NULL,
  `mypassword` varchar(200) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `username`, `email`, `mypassword`, `created_at`) VALUES
(6, 'taha', 'taha@gmail.com', '$2y$10$1QBkbxVN4xTd2mXqRKS7Ju1y3P.AUA.jnZzrCyYTmMmuUbOOM0Pfi', '2025-12-14 08:10:52'),
(7, 'jad@gmail.com', 'jad@gmail.com', '$2y$10$bohC9O8FaOjUNZd0If0tu.Sag5tzjVWBIiz/p6wpWZsORH6MjERLK', '2025-12-14 08:11:14'),
(8, 'mhmd@gmail.com', 'mhmd@gmail.com', '$2y$10$xfrH1d2A16tzspzLnOV8eevEmgiq8E1fm/w9J8vFC2mfZAmLo5uzC', '2025-12-14 08:11:37'),
(9, 'toufik@gmail.com', 'toufik@gmail.com', '$2y$10$nQqJEOnb./lS3f6YXym3uOjAScZBq3ezGHWEcuhzqJ1HINuV/3yMO', '2025-12-14 08:11:57')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);
