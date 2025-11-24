<?php
/**
 * Database Configuration - PDO Only
 * InfinityFree MySQL
 */

// Host InfinityFree
$host = 'sql311.infinityfree.com';

// Database & User
$dbname = 'if0_40176150_moment';
$username = 'if0_40176150';
$password = 'Imc20051999';

// ✅ PDO Connection (Primary)
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Error: Database connection failed. Please contact administrator.");
}
?>
