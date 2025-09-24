<?php
// Database configuration
$host = "localhost";   // or "localhost"
$dbname = "romero_furniture";
$username = "root";    // default in Laragon
$password = "";        // default in Laragon (no password)

// DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

try {
    // Create PDO instance
    $pdo = new PDO($dsn, $username, $password);

    // Set PDO error mode to exception (good for debugging)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Optional: default fetch mode
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // echo "Connected successfully"; // Uncomment to test
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
