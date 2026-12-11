CREATE DATABASE IF NOT EXISTS garment_shop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE garment_shop_db;

-- 1. Users & Role-Based Access Control
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'garment_manager', 'shop_cashier') NOT NULL DEFAULT 'shop_cashier',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Scalable Workers Roster (Garment & Shop)
CREATE TABLE workers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    unit ENUM('garment', 'shop') NOT NULL,
    position VARCHAR(80) NOT NULL,
    pay_type ENUM('monthly', 'daily', 'piece_rate') NOT NULL DEFAULT 'daily',
    base_rate DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    ot_hourly_rate DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    joined_date DATE NOT NULL
);

-- 3. Daily Hours, Off Days & Overtime Logs
CREATE TABLE attendance_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    worker_id INT NOT NULL,
    work_date DATE NOT NULL,
    status ENUM('present', 'off', 'paid_leave', 'unpaid_leave') NOT NULL DEFAULT 'present',
    regular_hours DECIMAL(4, 2) NOT NULL DEFAULT 0.00,
    ot_hours DECIMAL(4, 2) NOT NULL DEFAULT 0.00,
    pieces_completed INT NOT NULL DEFAULT 0,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE
);

-- 4. Ladies' Garment & Shop Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(80) NOT NULL,
    size ENUM('XS', 'S', 'M', 'L', 'XL', 'XXL', 'Free') NOT NULL DEFAULT 'Free',
    source_type ENUM('in_house_garment', 'external_supplier') NOT NULL DEFAULT 'in_house_garment',
    production_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    retail_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    garment_stock INT NOT NULL DEFAULT 0,
    shop_stock INT NOT NULL DEFAULT 0
);

-- 5. Atomic Stock Transfers (Garment -> Shop)
CREATE TABLE stock_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_transfer_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    transfer_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes VARCHAR(255),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- 6. Multi-Channel Income & Outcome
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit ENUM('garment', 'shop', 'shared') NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    category VARCHAR(80) NOT NULL,
    sales_channel ENUM('shop_pos', 'direct_buyer', 'social_media', 'website', 'internal_expense') NOT NULL DEFAULT 'internal_expense',
    amount DECIMAL(12, 2) NOT NULL,
    transaction_date DATE NOT NULL,
    description VARCHAR(255),
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 7. Separate Utility Bills (Garment Elec vs Shop Elec & Water)
CREATE TABLE utility_bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit ENUM('garment', 'shop') NOT NULL,
    bill_type ENUM('electricity', 'water') NOT NULL,
    billing_month VARCHAR(7) NOT NULL, -- Format: YYYY-MM
    units_consumed DECIMAL(10, 2) DEFAULT 0.00,
    amount DECIMAL(10, 2) NOT NULL,
    paid_status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    paid_date DATE NULL
);

-- 8. Security Audit Trail
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    target_table VARCHAR(50) NOT NULL,
    record_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Seed Default Admin User (Username: admin | Password: ChangeMe@123)
INSERT INTO users (username, password_hash, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');