<?php
$host = "127.0.0.1";
$port = "3306";
$dbname = "ethiopian_flight";
$user = "root";
$pass = "61067338Ae";

try {
    $conn = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
