-- Procedural PHP + MySQL Database Schema for XAMPP
-- Import via phpMyAdmin or let include/db_connection.php auto-initialize on first load.

CREATE DATABASE IF NOT EXISTS `bidding` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bidding`;

CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `ppic` VARCHAR(255) DEFAULT 'admin_1756818621.jpg',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(50) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product` VARCHAR(200) NOT NULL UNIQUE,
  `description` TEXT NOT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `deadline` DATETIME NOT NULL,
  `category_id` INT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `bids` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `current_price` DECIMAL(12,2) NOT NULL,
  `bid_price` DECIMAL(12,2) NOT NULL,
  `fullname` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_bids_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default admin (username: admin, password: 1234)
INSERT IGNORE INTO `admin` (`id`, `username`, `email`, `password`, `ppic`) VALUES
(1, 'admin', 'admin@example.com', '$2y$10$OQJq7BySjyMv/ihAr49LiepNYQerUjr1mVrpG9TkxhYGB0LTNteVK', 'admin_1756818621.jpg');

-- Seed demo bidder (email: user@example.com, password: user123)
INSERT IGNORE INTO `users` (`id`, `fullname`, `email`, `phone`, `username`, `password`) VALUES
(1, 'Demo Bidder', 'user@example.com', '+1 555-0100', 'demobidder', '$2y$10$8iEo988tNd7Z8kNgK7UNNeNRHvk0ewDlxKDGKt8y/Nf/xf.SXEeTy');

-- Seed categories
INSERT IGNORE INTO `categories` (`id`, `name`) VALUES
(1, 'Electronics'),
(2, 'Vehicles'),
(3, 'Furniture'),
(4, 'Real Estate'),
(5, 'Art');

-- Seed active auction items with future deadlines
INSERT IGNORE INTO `products` (`id`, `product`, `description`, `price`, `deadline`, `category_id`, `image`) VALUES
(1, 'iPhone 14 Pro', 'Latest iPhone model with 256GB storage', 999.00, DATE_ADD(NOW(), INTERVAL 5 DAY), 1, 'prod_68b2b01691a863.68063407.jpg'),
(2, 'Toyota Corolla 2021', 'Used car in great condition', 12000.00, DATE_ADD(NOW(), INTERVAL 7 DAY), 2, 'prod_68b38345cb6030.20103640.jpg'),
(3, 'Vintage Accent Chair', 'Mid-century modern wooden armchair in mint condition', 350.00, DATE_ADD(NOW(), INTERVAL 10 DAY), 3, 'prod_68b6f9e6b1af72.38649819.jpg');

-- Seed initial leading bid for Demo Bidder
INSERT IGNORE INTO `bids` (`id`, `product_id`, `product_name`, `current_price`, `bid_price`, `fullname`, `email`, `phone`) VALUES
(1, 3, 'Vintage Accent Chair', 350.00, 420.00, 'Demo Bidder', 'user@example.com', '+1 555-0100');
