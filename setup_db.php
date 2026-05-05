<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without a specific database to create it
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS mfa_auth_system");
    echo "Database 'mfa_auth_system' created or already exists.<br>";

    // Connect to the specific database
    $pdo->exec("USE mfa_auth_system");

    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        mfa_secret VARCHAR(255) DEFAULT NULL,
        backup_codes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'users' created or already exists.<br>";

    echo "<br><strong>Database setup completed successfully!</strong>";
    echo "<br><a href='register.php'>Go to Registration</a>";

} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>
