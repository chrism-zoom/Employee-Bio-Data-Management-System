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
