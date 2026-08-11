-- User Management System Database Schema
-- Database: user_management

CREATE DATABASE IF NOT EXISTS `user_management` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `user_management`;

-- 1. Roles Table (Normalized Roles)
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `profile_picture` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indexes for performance
CREATE INDEX `idx_users_email` ON `users` (`email`);
CREATE INDEX `idx_users_role` ON `users` (`role_id`);

-- Seed Roles
INSERT INTO `roles` (`id`, `role_name`) VALUES
(1, 'Admin'),
(2, 'User')
ON DUPLICATE KEY UPDATE `role_name` = VALUES(`role_name`);

-- Seed Users with Hashed Passwords
-- Admin Password: Admin@12345
-- User Password: User@12345
INSERT INTO `users` (`role_id`, `name`, `email`, `password_hash`, `phone`, `profile_picture`) VALUES
(1, 'System Admin', 'admin@nightshift.com', '$2y$10$3VhVD9/sKw2LS4FOP6vS2uMA3qDJv916fys841KbFpV0bEYdE71pS', '+15550199', NULL),
(2, 'Jordan Lee', 'user@nightshift.com', '$2y$10$vmPC1io2IgCbq/AF2/z.r.miaG0xvjOmeBSSbwmVm2kRouIgVZuCe', '+15550100', NULL)
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);
