-- Hostel Management System — Database Setup & Seed Data
-- Run this in phpMyAdmin SQL tab or via MySQL command line

CREATE DATABASE IF NOT EXISTS hostel_db;
USE hostel_db;

-- 1. Admin login
CREATE TABLE users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(100) NOT NULL,
    email    VARCHAR(100) UNIQUE NOT NULL,
    phone    VARCHAR(20) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role     ENUM('admin','user') NOT NULL DEFAULT 'user'
);

-- 2. Rooms
CREATE TABLE rooms (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    room_no VARCHAR(10) UNIQUE NOT NULL,
    type    ENUM('single','double','triple') NOT NULL,
    rent    DECIMAL(8,2) NOT NULL,
    status  ENUM('available','occupied') DEFAULT 'available'
);

-- 3. Tenants
CREATE TABLE tenants (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    phone      VARCHAR(20)  NOT NULL,
    cnic       VARCHAR(20),
    room_id    INT,
    user_id    INT DEFAULT NULL,
    check_in   DATE NOT NULL,
    booked_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status     ENUM('active','checked_out') DEFAULT 'active',
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================
-- SEED DATA
-- ============================

-- Admin user (password: admin123)
INSERT INTO users (name, email, phone, password, role) VALUES
('Admin', 'admin@hostel.com', NULL, '$2y$12$lRe0159Lp6EHkdaK./zG9uzfXo3lqek89ERot099vQmESLfpOVF0q', 'admin');

-- Rooms
INSERT INTO rooms (room_no, type, rent) VALUES
('101', 'single', 5000.00),
('102', 'single', 5000.00),
('201', 'double', 8000.00),
('202', 'double', 8000.00);

-- Tenants
INSERT INTO tenants (name, phone, cnic, room_id, check_in, status) VALUES
('Ali Khan', '03001234567', '42101-1234567-1', 201, '2025-09-01', 'active'),
('Ahmed Raza', '03009876543', '42101-7654321-2', 202, '2025-09-15', 'active');
