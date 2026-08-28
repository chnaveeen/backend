-- Online Bookstore Management System Database Schema
-- Database: bookstore_management

CREATE DATABASE IF NOT EXISTS `bookstore_management` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookstore_management`;

-- Drop tables in reverse dependency order to prevent foreign key checks issues
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `categories`;

-- 1. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('Admin', 'User') NOT NULL DEFAULT 'User',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Books Table
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `stock` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_books_title` (`title`),
    INDEX `idx_books_author` (`author`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `total_price` DECIMAL(10,2) NOT NULL,
    `shipping_address` TEXT NOT NULL,
    `status` ENUM('Pending', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Order Items Table
CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Categories
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Fiction & Literature', 'Novels, drama, romance, poetry, and narrative works.'),
(2, 'Science & Technology', 'Physics, chemistry, computer coding, engineering, and digital frontiers.'),
(3, 'Self-Help & Mindset', 'Motivational guidance, finance planning, time management, and habits.'),
(4, 'Biography & History', 'Historical event analysis, personal diaries, and leader biographies.'),
(5, 'Mystery & Thriller', 'Suspense novels, detective logs, thriller stories, and dark investigations.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Seed Users
-- Admin Password: Admin@12345
-- User Password: User@12345
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`) VALUES
(1, 'Bookstore Admin', 'admin@bookstore.com', '$2y$10$3VhVD9/sKw2LS4FOP6vS2uMA3qDJv916fys841KbFpV0bEYdE71pS', 'Admin'),
(2, 'Jordan Reader', 'user@bookstore.com', '$2y$10$vmPC1io2IgCbq/AF2/z.r.miaG0xvjOmeBSSbwmVm2kRouIgVZuCe', 'User')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

-- Seed Books with high quality unsplash links
INSERT INTO `books` (`id`, `category_id`, `title`, `author`, `description`, `price`, `cover_image`, `stock`) VALUES
(1, 1, 'The Midnight Library', 'Matt Haig', 'Between life and death there is a library, and within that library, the shelves go on forever. Every book provides a chance to try another life you could have lived.', 14.99, 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400&auto=format&fit=crop&q=80', 12),
(2, 1, 'Klara and the Sun', 'Kazuo Ishiguro', 'A magnificent novel that offers a look at our changing world through the eyes of an unforgettable narrator, Klara, an Artificial Friend.', 16.50, 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=400&auto=format&fit=crop&q=80', 8),
(3, 2, 'Clean Code', 'Robert C. Martin', 'Even bad code can function. But if code isn\'t clean, it can bring a development organization to its knees. Learn to write clean software code.', 39.99, 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?w=400&auto=format&fit=crop&q=80', 15),
(4, 2, 'A Brief History of Time', 'Stephen Hawking', 'A landmark volume in science writing by one of the great minds of our time. Explores the frontiers of physics and the origin of the cosmos.', 18.75, 'https://images.unsplash.com/photo-1506880018603-83d5b814b5a6?w=400&auto=format&fit=crop&q=80', 5),
(5, 3, 'Atomic Habits', 'James Clear', 'No matter your goals, Atomic Habits offers a proven framework for improving every day. James Clear is one of the world\'s leading experts on habit formation.', 21.99, 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=400&auto=format&fit=crop&q=80', 25),
(6, 3, 'Thinking, Fast and Slow', 'Daniel Kahneman', 'A fascinating intellectual journey that explains the two systems that drive the way we think: System 1 (fast/emotional) and System 2 (slow/logical).', 19.99, 'https://images.unsplash.com/photo-1476275466078-4007374efbbe?w=400&auto=format&fit=crop&q=80', 10),
(7, 4, 'Elon Musk', 'Walter Isaacson', 'The astonishingly intimate story of the most fascinating and controversial innovator of our era—a creative visionary who broke rules.', 28.00, 'https://images.unsplash.com/photo-1589829085413-56de8ae18c73?w=400&auto=format&fit=crop&q=80', 14),
(8, 4, 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 'Explores how biological, cognitive, and scientific revolutions have shaped our species from ancient times to modern days.', 22.50, 'https://images.unsplash.com/photo-1461360370896-922624d12aa1?w=400&auto=format&fit=crop&q=80', 18),
(9, 5, 'The Silent Patient', 'Alex Michaelides', 'A shocking psychological thriller about a woman\'s act of violence against her husband, and the therapist obsessed with uncovering her motive.', 15.99, 'https://images.unsplash.com/photo-1509021436665-8f37da187925?w=400&auto=format&fit=crop&q=80', 9),
(10, 5, 'Gone Girl', 'Gillian Flynn', 'A masterpiece thriller exploring the dark undercurrents of a marriage gone sour when a husband becomes the prime suspect in his wife\'s disappearance.', 12.99, 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=400&auto=format&fit=crop&q=80', 6)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);
