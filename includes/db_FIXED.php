<?php
/**
 * Database Connection - PDO Only (FIXED VERSION)
 * 
 * PERUBAHAN:
 * - Removed MySQLi connection (using PDO only)
 * - Better error handling
 * - Improved connection reliability
 * 
 * Date: November 2025
 */

// Database Configuration
$host = 'sql311.infinityfree.com';
$dbname = 'if0_40176150_moment';
$username = 'if0_40176150';
$password = 'Imc20051999';

// Create PDO Connection
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
    
    // Set charset explicitly
    $pdo->exec("SET CHARACTER SET utf8mb4");
    
} catch(PDOException $e) {
    // Log error ke file (tidak ditampilkan ke user)
    error_log("Database Connection Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // User-friendly error message
    die("Database connection failed. Please contact administrator. [" . date('Y-m-d H:i:s') . "]");
}

// Verify connection
if (!$pdo) {
    die("PDO connection failed - unknown error");
}

// Optional: Test query untuk verify connection
// $stmt = $pdo->query("SELECT 1");
// echo "Database OK";

?>
