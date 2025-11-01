<?php
// FILE: db_connect.php
// Purpose: Establishes the PDO database connection.

// Database configuration
$host = '127.0.0.1';
$dbname = 'garage_management_system'; // The name you created in phpMyAdmin
$user = 'root';
$password = ''; // Your MySQL root password (empty if you reset it)
$port = '3307'; // Your stable XAMPP port

try {
    // Attempt to create the PDO connection instance
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $password);
    
    // Set PDO attributes to throw exceptions on error (good for debugging)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // If the connection fails, display a fatal error message and stop execution
    die("Database Connection Failed: " . $e->getMessage());
}
?>