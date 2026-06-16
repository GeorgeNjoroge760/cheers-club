-- Cheers Club & Bar Management System - Database Schema

CREATE DATABASE IF NOT EXISTS cheers_club;
USE cheers_club;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','waiter','counter') NOT NULL DEFAULT 'waiter',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT 'default.png',
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    minimum_stock INT NOT NULL DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL,
    waiter_id INT DEFAULT NULL,
    status ENUM('Pending','Claimed by Waiter','Preparing','Ready for Pickup','Picked Up','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (waiter_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Order Items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Receipts table
CREATE TABLE receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_number VARCHAR(20) NOT NULL UNIQUE,
    order_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    payment_method ENUM('Cash','M-Pesa','Card','Bank Transfer') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    transaction_reference VARCHAR(100) DEFAULT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sales table
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_number VARCHAR(20) NOT NULL UNIQUE,
    order_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inventory Logs table
CREATE TABLE inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    quantity_changed INT NOT NULL,
    change_type ENUM('incoming','outgoing','adjustment') NOT NULL,
    user_id INT DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Daily Reports table
CREATE TABLE daily_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_date DATE NOT NULL,
    total_revenue DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_orders INT NOT NULL DEFAULT 0,
    report_file VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    user_id INT DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default users (password: password)
INSERT INTO users (full_name, username, email, password, role) VALUES
('System Admin', 'admin', 'admin@cheersclub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Waiter', 'waiter1', 'waiter1@cheersclub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'waiter'),
('Counter Attendant', 'counter1', 'counter1@cheersclub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'counter');

-- Sample Products
INSERT INTO products (name, category, description, image, price, stock_quantity, minimum_stock) VALUES
('Tusker Lager', 'Beer', 'Classic Kenyan lager beer', 'tusker.jpg', 2.50, 100, 10),
('White Cap', 'Beer', 'Premium Kenyan beer', 'whitecap.jpg', 2.50, 80, 10),
('Johnnie Walker Black Label', 'Whisky', 'Premium blended Scotch whisky', 'jwblack.jpg', 15.00, 30, 5),
('Jameson Irish Whiskey', 'Whisky', 'Smooth Irish whiskey', 'jameson.jpg', 12.00, 25, 5),
('Smirnoff Vodka', 'Vodka', 'Premium vodka', 'smirnoff.jpg', 10.00, 40, 5),
('Absolute Vodka', 'Vodka', 'Swedish vodka', 'absolut.jpg', 12.00, 35, 5),
('Gordon\'s Gin', 'Gin', 'London dry gin', 'gordons.jpg', 8.00, 30, 5),
('Tanqueray Gin', 'Gin', 'Premium gin', 'tanqueray.jpg', 12.00, 20, 5),
('Coca Cola', 'Soft Drink', 'Classic cola', 'coke.jpg', 1.50, 200, 20),
('Sprite', 'Soft Drink', 'Lemon-lime soda', 'sprite.jpg', 1.50, 200, 20),
('Red Bull', 'Energy Drink', 'Energy drink', 'redbull.jpg', 3.00, 100, 10),
('Monster Energy', 'Energy Drink', 'Energy drink', 'monster.jpg', 3.00, 80, 10),
('Kenya Cane', 'Spirit', 'Kenyan cane spirit', 'kenyacane.jpg', 5.00, 50, 10),
('Chrome Vodka', 'Spirit', 'Chrome vodka', 'chrome.jpg', 6.00, 45, 10),
('Baileys Irish Cream', 'Liqueur', 'Irish cream liqueur', 'baileys.jpg', 14.00, 20, 5),
('Amarula Cream', 'Liqueur', 'African cream liqueur', 'amarula.jpg', 12.00, 20, 5);
