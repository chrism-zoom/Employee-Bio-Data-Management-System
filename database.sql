CREATE DATABASE IF NOT EXISTS biodata
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE biodata;

CREATE TABLE IF NOT EXISTS EmployeeTable (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone_number VARCHAR(10) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    membership_duration ENUM('1 Year', '3 Years', '5 Years') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_employee_email (email),
    UNIQUE KEY uq_employee_phone (phone_number)
);

CREATE TABLE IF NOT EXISTS StockItems (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    item_code VARCHAR(40) NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    category ENUM('Paper', 'Writing', 'Files', 'Other') NOT NULL,
    unit_price DECIMAL(10, 2) NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_level INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_item_code (item_code),
    KEY idx_stock_item_name (item_name),
    KEY idx_stock_reorder (quantity, reorder_level)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS StockUsers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(60) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('owner', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS StockSettings (
    setting_id TINYINT UNSIGNED NOT NULL,
    setup_complete TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (setting_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO StockSettings (setting_id, setup_complete) VALUES (1, 0);

INSERT IGNORE INTO StockItems
    (item_code, item_name, category, unit_price, quantity, reorder_level)
VALUES
    ('PAPER-A4-001', 'A4 Paper Ream', 'Paper', NULL, 40, 20),
    ('PEN-BP-001', 'Ballpoint Pens Box', 'Writing', NULL, 12, 15),
    ('FILE-BOX-001', 'Box File', 'Files', NULL, 8, 10),
    ('STAPLER-001', 'Stapler', 'Other', NULL, 25, 5),
    ('MARKER-SET-001', 'Marker Pens Set', 'Writing', NULL, 6, 10);
