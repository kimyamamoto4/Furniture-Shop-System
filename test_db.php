<?php
// test_db.php
// Small script to test both PDO and mysqli connections using the project's DB credentials.
// Usage (PowerShell): php -f "D:\Systems\Romero Furniture Shop\test_db.php"

$host = 'localhost';
$dbname = 'romero_furniture';
$username = 'root';
$password = '';

echo "Running DB connection tests for $username@$host/$dbname" . PHP_EOL . PHP_EOL;

// Test PDO
echo "Testing PDO..." . PHP_EOL;
try {
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "PDO: connected successfully" . PHP_EOL;
} catch (Exception $e) {
    echo "PDO: connection failed: " . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . "Testing mysqli..." . PHP_EOL;
$mysqli = @new mysqli($host, $username, $password, $dbname);
if ($mysqli->connect_errno) {
    echo "mysqli: connection failed: (" . $mysqli->connect_errno . ") " . $mysqli->connect_error . PHP_EOL;
} else {
    echo "mysqli: connected successfully" . PHP_EOL;
    $mysqli->close();
}

echo PHP_EOL . "Finished tests." . PHP_EOL;

?>
