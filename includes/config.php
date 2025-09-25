<?php
// Database configuration for SafeTrac Booking App

define('DB_HOST', 'localhost');
define('DB_NAME', 'safetrac_db');
define('DB_USER', 'root');        // change this accordingly
define('DB_PASS', '');            // change this accordingly

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Enable exceptions for errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Fetch results as associative arrays
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // PDO connection string
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        $options
    );
} catch (PDOException $e) {
    // Handle connection error - in production do not expose error details directly
    error_log("Database connection error: " . $e->getMessage());
    exit('Database connection failed. Please try again later.');
}
?>
