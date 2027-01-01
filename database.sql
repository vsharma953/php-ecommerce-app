-- E-Commerce Web Application Database Schema
CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- Users Table (Role-based access: admin / user)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT DEFAULT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(500) DEFAULT 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80',
    featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('COD', 'UPI', 'Credit/Debit Card', 'Net Banking', 'Wallet') NOT NULL DEFAULT 'COD',
    payment_status ENUM('Pending', 'Paid', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
    transaction_id VARCHAR(100) DEFAULT NULL,
    order_status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
    shipping_address TEXT NOT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Order Tracking History Table
CREATE TABLE IF NOT EXISTS order_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    remarks VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Default Admin & Demo User (Password for both: admin123 / user123)
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Store Admin', 'admin@shop.com', '$2y$10$Axquy5vQfqVo3dPMnvQ5dujPAuVcrw9AaFlh3p15E0QsbDZiKeEgC', 'admin', '+91 9876543210', '101 Admin Tower, Tech Park, Rajkot, Gujarat'),
('Demo Customer', 'user@shop.com', '$2y$10$gU1b25QOmLzcUQHskejtZ.jyS2ehpgSWz5uh5TEWckt.7me3ZD7PC', 'user', '+91 9123456780', '42MG Road, Navrangpura, Ahmedabad, Gujarat');
-- Passwords: admin123 / user123

-- Sample Categories
INSERT INTO categories (name, description) VALUES
('Electronics', 'Smartphones, audio gear, smartwatches, and accessories'),
('Fashion & Apparel', 'Everyday wear, footwear, and lifestyle bags'),
('Home & Workspace', 'Desk accessories, lighting, and ergonomic essentials');

-- Sample Products
INSERT INTO products (category_id, name, description, price, stock, image_url, featured) VALUES
(1, 'Noise-Cancelling Wireless Headphones', 'Over-ear studio headphones with 40-hour battery life, active noise cancellation, and deep bass drivers.', 129.99, 35, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=600&q=80', 1),
(1, 'ChronoFit Smart Watch Pro', 'AMOLED fitness smartwatch with heart-rate monitor, GPS tracking, and 7-day battery endurance.', 179.50, 22, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80', 1),
(1, 'Mechanical Keychron-Style Keyboard', '75% wireless mechanical keyboard with tactile switches, aluminum frame, and customizable RGB backlight.', 94.00, 18, 'https://images.unsplash.com/photo-1511467687858-23d96c32e4ae?auto=format&fit=crop&w=600&q=80', 1),
(2, 'Urban Commuter Backpack', 'Water-resistant 24L laptop backpack with anti-theft compartments and padded shoulder straps.', 59.99, 40, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=600&q=80', 0),
(2, 'Classic Minimalist Sneakers', 'Breathable lightweight everyday sneakers with cushioned memory-foam insoles.', 74.00, 28, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80', 1),
(3, 'Architect LED Desk Lamp', 'Adjustable aluminum task lamp with 5 color temperature modes and built-in USB-C charging port.', 45.00, 50, 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=600&q=80', 0);
