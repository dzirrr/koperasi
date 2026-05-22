CREATE DATABASE IF NOT EXISTS kopdoskar_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE kopdoskar_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS kasir_transaction_items;
DROP TABLE IF EXISTS kasir_transactions;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS product_categories;
DROP TABLE IF EXISTS inventory_movements;
DROP TABLE IF EXISTS inventory_items;
DROP TABLE IF EXISTS inventory_categories;
DROP TABLE IF EXISTS loan_installments;
DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS savings;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE members (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_number VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    identity_number VARCHAR(50) NOT NULL UNIQUE,
    position VARCHAR(100) NULL,
    address TEXT NULL,
    phone VARCHAR(30) NULL,
    photo VARCHAR(255) NULL,
    joined_date DATE NOT NULL,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_members_name (name),
    INDEX idx_members_status (status)
) ENGINE=InnoDB;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_users_member FOREIGN KEY (member_id) REFERENCES members(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE savings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id BIGINT UNSIGNED NOT NULL,
    transaction_code VARCHAR(40) NOT NULL UNIQUE,
    saving_type ENUM('pokok', 'wajib', 'sukarela') NOT NULL,
    transaction_type ENUM('deposit', 'withdrawal') NOT NULL DEFAULT 'deposit',
    amount DECIMAL(15,2) NOT NULL,
    transaction_date DATE NOT NULL,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_savings_member FOREIGN KEY (member_id) REFERENCES members(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_savings_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_savings_member_date (member_id, transaction_date),
    INDEX idx_savings_type (saving_type)
) ENGINE=InnoDB;

CREATE TABLE loans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id BIGINT UNSIGNED NOT NULL,
    loan_code VARCHAR(40) NOT NULL UNIQUE,
    principal_amount DECIMAL(15,2) NOT NULL,
    interest_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    tenor_months INT UNSIGNED NOT NULL,
    monthly_installment DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    remaining_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    application_date DATE NOT NULL,
    approved_date DATE NULL,
    status ENUM('pending', 'approved', 'rejected', 'ongoing', 'paid') NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    approved_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_loans_member FOREIGN KEY (member_id) REFERENCES members(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_loans_approved_by FOREIGN KEY (approved_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_loans_member_status (member_id, status)
) ENGINE=InnoDB;

CREATE TABLE loan_installments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    installment_code VARCHAR(40) NOT NULL UNIQUE,
    installment_number INT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    paid_date DATE NOT NULL,
    payment_method ENUM('cash', 'transfer', 'salary_deduction') NOT NULL DEFAULT 'cash',
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_installments_loan FOREIGN KEY (loan_id) REFERENCES loans(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_installments_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_installments_loan (loan_id, installment_number)
) ENGINE=InnoDB;

CREATE TABLE inventory_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE inventory_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    item_code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    condition_status ENUM('good', 'maintenance', 'damaged') NOT NULL DEFAULT 'good',
    stock INT NOT NULL DEFAULT 0,
    minimum_stock INT NOT NULL DEFAULT 1,
    location VARCHAR(150) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inventory_category FOREIGN KEY (category_id) REFERENCES inventory_categories(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_inventory_stock (stock, minimum_stock)
) ENGINE=InnoDB;

CREATE TABLE inventory_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    movement_code VARCHAR(40) NOT NULL UNIQUE,
    movement_type ENUM('in', 'out', 'usage', 'return') NOT NULL,
    quantity INT NOT NULL,
    movement_date DATE NOT NULL,
    used_by VARCHAR(150) NULL,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inventory_movement_item FOREIGN KEY (item_id) REFERENCES inventory_items(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_inventory_movement_user FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_inventory_movements_item_date (item_id, movement_date)
) ENGINE=InnoDB;

CREATE TABLE product_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    product_code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    minimum_stock INT NOT NULL DEFAULT 1,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_products_status_featured (status, is_featured),
    INDEX idx_products_stock (stock, minimum_stock)
) ENGINE=InnoDB;

CREATE TABLE cart_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_cart_user_product (user_id, product_id)
) ENGINE=InnoDB;

CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    order_code VARCHAR(40) NOT NULL UNIQUE,
    order_date DATETIME NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'paid', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    payment_method ENUM('cash', 'transfer', 'salary_deduction') NOT NULL DEFAULT 'cash',
    notes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_member FOREIGN KEY (member_id) REFERENCES members(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_orders_date_status (order_date, status)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE kasir_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cashier_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    transaction_code VARCHAR(40) NOT NULL UNIQUE,
    transaction_date DATETIME NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    change_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    payment_method ENUM('cash', 'transfer', 'qris', 'salary_deduction') NOT NULL DEFAULT 'cash',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_kasir_cashier FOREIGN KEY (cashier_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_kasir_member FOREIGN KEY (member_id) REFERENCES members(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_kasir_date (transaction_date)
) ENGINE=InnoDB;

CREATE TABLE kasir_transaction_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kasir_items_transaction FOREIGN KEY (transaction_id) REFERENCES kasir_transactions(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_kasir_items_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO roles (id, name, display_name) VALUES
(1, 'admin', 'Admin'),
(2, 'petugas', 'Petugas'),
(3, 'anggota', 'Anggota');

INSERT INTO members (
    id,
    member_number,
    name,
    identity_number,
    position,
    address,
    phone,
    joined_date,
    status
) VALUES
(1, 'AGT-2026-0001', 'Anggota Demo', '198001012006041001', 'Dosen', 'Jl. Tamansari No. 1 Bandung', '081234567890', '2026-05-22', 'active');

INSERT INTO users (id, role_id, member_id, name, email, password, status) VALUES
(1, 1, NULL, 'Administrator KOPDOSKAR', 'admin@kopdoskar.local', '$2y$10$VItfGnck2tWO8VglcOdKxuTtDZkN5pJfL5joNz4QSPGSn0/CBJFTi', 'active'),
(2, 2, NULL, 'Petugas KOPDOSKAR', 'petugas@kopdoskar.local', '$2y$10$tuiFu5YmRYkhefSlqbgJSONwGTa.RFOm3ZGZhr11tlwqkt5zaw2l6', 'active'),
(3, 3, 1, 'Anggota Demo', 'anggota@kopdoskar.local', '$2y$10$gugkHzcU7a5THgxKOKk9hefnLlRKbZFDp.xGn5OTIxDduMmL9A8dS', 'active');

INSERT INTO inventory_categories (id, name, description) VALUES
(1, 'Elektronik', 'Barang elektronik koperasi'),
(2, 'Perlengkapan Kantor', 'Peralatan operasional kantor');

INSERT INTO product_categories (id, name, description) VALUES
(1, 'Sembako', 'Produk kebutuhan pokok'),
(2, 'ATK', 'Alat tulis kantor'),
(3, 'Merchandise', 'Produk merchandise koperasi');

INSERT INTO products (
    id,
    category_id,
    product_code,
    name,
    description,
    price,
    discount_percent,
    stock,
    minimum_stock,
    is_featured,
    status
) VALUES
(1, 1, 'PRD-0001', 'Beras Premium 5kg', 'Beras premium untuk anggota koperasi', 75000.00, 0.00, 20, 5, 1, 'active'),
(2, 2, 'PRD-0002', 'Pulpen Gel Hitam', 'Pulpen gel untuk kebutuhan kantor', 5000.00, 0.00, 100, 20, 0, 'active');
