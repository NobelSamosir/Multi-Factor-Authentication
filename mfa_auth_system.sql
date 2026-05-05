-- Script SQL untuk membuat database dan tabel secara manual (jika tidak menggunakan setup_db.php)

-- 1. Buat Database
CREATE DATABASE IF NOT EXISTS mfa_auth_system;
USE mfa_auth_system;

-- 2. Buat Tabel Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    mfa_secret VARCHAR(255) DEFAULT NULL,
    backup_codes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
