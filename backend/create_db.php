<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', '');
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `rk_photography` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
    echo "Database created successfully.\n";
}
catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
    echo "Is XAMPP MySQL running?\n";
}
