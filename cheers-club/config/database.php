<?php
// Database Configuration
$host = 'localhost';
$dbname = 'cheers_club';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

define('BASE_URL', 'http://localhost/cheers-club/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/products/');
define('REPORT_PATH', __DIR__ . '/../reports/');

function getDB() {
    global $pdo;
    return $pdo;
}
