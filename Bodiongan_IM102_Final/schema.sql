CREATE DATABASE IF NOT EXISTS phone_accessories_shop;
USE phone_accessories_shop;

-- Users table for authentication and role management
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Products table for inventory management
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('tempered_glass', 'jelly_case', 'other') NOT NULL,
    brand VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Transactions table for sales records
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Transaction items table for individual sale items
CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sample data: Users (password is 'password123' hashed)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$rb263z49o.V4pqpo88NVs.LX5xFoqhup4KNCtmeUoL9mruI0Qt0N2', 'Juan Dela Cruz', 'admin'),
('staff1', '$2y$10$rb263z49o.V4pqpo88NVs.LX5xFoqhup4KNCtmeUoL9mruI0Qt0N2', 'Maria Santos', 'staff'),
('staff2', '$2y$10$rb263z49o.V4pqpo88NVs.LX5xFoqhup4KNCtmeUoL9mruI0Qt0N2', 'Pedro Reyes', 'staff');

-- Sample data: Products
INSERT INTO products (name, category, brand, price, stock) VALUES
('Anti-Blue Light Tempered Glass iPhone 15', 'tempered_glass', 'Nillkin', 199.00, 25),
('Privacy Tempered Glass Samsung S24', 'tempered_glass', 'Spigen', 249.00, 20),
('9H Hardness Tempered Glass Vivo Y27', 'tempered_glass', 'Baseus', 149.00, 30),
('Ultra Clear Tempered Glass OPPO Reno 11', 'tempered_glass', 'Nillkin', 179.00, 15),
('Liquid Silicone Jelly Case iPhone 15', 'jelly_case', 'Ringke', 299.00, 20),
('Clear Shockproof Jelly Case Samsung S24', 'jelly_case', 'Spigen', 249.00, 18),
('Transparent Soft Jelly Case Vivo Y27', 'jelly_case', 'Baseus', 99.00, 35),
('Magnetic Jelly Case iPhone 15 Pro', 'jelly_case', 'Nillkin', 349.00, 12),
('USB-C Fast Charging Cable 2M', 'other', 'Baseus', 199.00, 40),
('Wireless Charger 15W', 'other', 'Baseus', 599.00, 10),
('Phone Ring Holder Pop Socket', 'other', 'Generic', 79.00, 50),
('Screen Cleaning Kit', 'other', 'Nillkin', 129.00, 15);

-- Sample data: Transactions
INSERT INTO transactions (user_id, customer_name, total_amount, transaction_date) VALUES
(1, 'Alice Mendoza', 498.00, '2026-06-01 10:30:00'),
(2, 'Benito Ramos', 448.00, '2026-06-02 14:15:00'),
(1, 'Catherine Lim', 299.00, '2026-06-03 09:45:00'),
(2, 'Daniel Tan', 597.00, '2026-06-04 16:20:00'),
(3, 'Elena Garcia', 179.00, '2026-06-05 11:00:00'),
(1, 'Francisco Cruz', 698.00, '2026-06-06 13:30:00'),
(2, 'Gloria Santos', 198.00, '2026-06-07 15:45:00'),
(3, 'Henry Co', 278.00, '2026-06-08 10:15:00'),
(1, 'Isabela Reyes', 448.00, '2026-06-09 14:00:00'),
(2, 'Jose Villanueva', 597.00, '2026-06-10 17:30:00'),
(1, 'Alice Mendoza', 698.00, '2026-06-11 11:30:00'),
(3, 'Catherine Lim', 398.00, '2026-06-12 09:00:00');

-- Sample data: Transaction Items
INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES
(1, 1, 1, 199.00, 199.00),
(1, 7, 3, 99.00, 299.00),
(2, 2, 1, 249.00, 249.00),
(2, 11, 2, 99.00, 199.00),
(3, 5, 1, 299.00, 299.00),
(4, 3, 2, 149.00, 298.00),
(4, 11, 1, 299.00, 299.00),
(5, 4, 1, 179.00, 179.00),
(6, 6, 2, 249.00, 498.00),
(6, 12, 2, 100.00, 200.00),
(7, 1, 1, 199.00, 198.00),
(8, 7, 2, 99.00, 198.00),
(8, 11, 1, 80.00, 80.00),
(9, 2, 1, 249.00, 249.00),
(9, 11, 2, 99.00, 199.00),
(10, 3, 3, 149.00, 447.00),
(10, 10, 1, 150.00, 150.00),
(11, 8, 2, 349.00, 698.00),
(12, 5, 1, 299.00, 299.00),
(12, 11, 1, 99.00, 99.00);
