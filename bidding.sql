-- Create Database
CREATE DATABASE IF NOT EXISTS bidding;
USE bidding;

-- -----------------------------------------------------
-- Table: admin
-- -----------------------------------------------------
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    ppic VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- Table: users
-- -----------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- Table: categories
-- -----------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- Table: products
-- -----------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    deadline DATETIME NOT NULL,
    category_id INT,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- -----------------------------------------------------
-- Table: bids
-- -----------------------------------------------------
CREATE TABLE bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    current_price DECIMAL(10,2) NOT NULL,
    bid_price DECIMAL(10,2) NOT NULL,
    fullname VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- -----------------------------------------------------
-- Default Admin Account (optional)
-- -----------------------------------------------------
INSERT INTO admin (username, email, password)
VALUES ('Admin', 'admin@example.com', 'admin123');

-- -----------------------------------------------------
-- Sample Categories (optional)
-- -----------------------------------------------------
INSERT INTO categories (name) VALUES 
('Electronics'),
('Vehicles'),
('Furniture'),
('Real Estate'),
('Art');

-- -----------------------------------------------------
-- Sample Products (optional)
-- -----------------------------------------------------
INSERT INTO products (product, description, price, deadline, category_id, image)
VALUES 
('iPhone 14 Pro', 'Latest iPhone model with 256GB storage', 999.00, '2025-12-31 23:59:59', 1, NULL),
('Toyota Corolla 2021', 'Used car in great condition', 12000.00, '2025-12-25 23:59:59', 2, NULL);
