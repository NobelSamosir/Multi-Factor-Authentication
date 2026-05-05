<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'mfa_auth_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed. Please ensure the database exists and credentials are correct. Error: " . $e->getMessage());
}

// Master encryption key for storing MFA secrets securely
// In a real application, this should be stored securely (e.g., environment variable)
define('ENCRYPTION_KEY', 'x1k3b9a7Z8lQp2mW5oR4vY6cE9sT0uN1'); 

/**
 * Encrypt a string using AES-256-CBC
 */
function encrypt_data($data) {
    if (empty($data)) return null;
    $method = 'aes-256-cbc';
    $ivLength = openssl_cipher_iv_length($method);
    $iv = openssl_random_pseudo_bytes($ivLength);
    $encrypted = openssl_encrypt($data, $method, ENCRYPTION_KEY, 0, $iv);
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt a string using AES-256-CBC
 */
function decrypt_data($data) {
    if (empty($data)) return null;
    $data = base64_decode($data);
    $method = 'aes-256-cbc';
    $ivLength = openssl_cipher_iv_length($method);
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    return openssl_decrypt($encrypted, $method, ENCRYPTION_KEY, 0, $iv);
}
?>
