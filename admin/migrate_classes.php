<?php
require_once '../config/db.php';

try {
    echo "<h3>Fixing Database Columns...</h3>";

    // Function to check if a column exists
    function columnExists($conn, $table, $column) {
        $stmt = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $stmt->rowCount() > 0;
    }

    // 1. Update flights table
    echo "Checking flights table...<br>";
    $flightCols = [
        'economy_price' => "DECIMAL(10, 2) DEFAULT 0",
        'business_price' => "DECIMAL(10, 2) DEFAULT 0",
        'first_class_price' => "DECIMAL(10, 2) DEFAULT 0",
        'economy_seats' => "INT DEFAULT 80",
        'business_seats' => "INT DEFAULT 15",
        'first_class_seats' => "INT DEFAULT 5",
        'economy_available' => "INT DEFAULT 80",
        'business_available' => "INT DEFAULT 15",
        'first_class_available' => "INT DEFAULT 5"
    ];

    foreach ($flightCols as $col => $def) {
        if (!columnExists($conn, 'flights', $col)) {
            $conn->exec("ALTER TABLE flights ADD COLUMN $col $def");
            echo "Added $col to flights.<br>";
        }
    }

    // Migrate old price data if it exists
    if (columnExists($conn, 'flights', 'price')) {
        $conn->exec("UPDATE flights SET economy_price = price, business_price = price * 2, first_class_price = price * 3 WHERE economy_price = 0");
        $conn->exec("UPDATE flights SET economy_available = available_seats, business_available = 15, first_class_available = 5");
        echo "Data migrated successfully from old columns.<br>";
    }

    // 2. Update flights_template table
    echo "Checking flights_template table...<br>";
    $tplCols = [
        'economy_price' => "DECIMAL(10, 2) DEFAULT 0",
        'business_price' => "DECIMAL(10, 2) DEFAULT 0",
        'first_class_price' => "DECIMAL(10, 2) DEFAULT 0",
        'economy_seats' => "INT DEFAULT 80",
        'business_seats' => "INT DEFAULT 15",
        'first_class_seats' => "INT DEFAULT 5"
    ];

    foreach ($tplCols as $col => $def) {
        if (!columnExists($conn, 'flights_template', $col)) {
            $conn->exec("ALTER TABLE flights_template ADD COLUMN $col $def");
            echo "Added $col to flights_template.<br>";
        }
    }

    // 3. Update bookings table
    echo "Checking bookings table...<br>";
    if (!columnExists($conn, 'bookings', 'class')) {
        $conn->exec("ALTER TABLE bookings ADD COLUMN class ENUM('Economy', 'Business', 'First Class') DEFAULT 'Economy'");
        echo "Added class to bookings.<br>";
    }
    if (!columnExists($conn, 'bookings', 'price_paid')) {
        $conn->exec("ALTER TABLE bookings ADD COLUMN price_paid DECIMAL(10, 2) DEFAULT 0");
        echo "Added price_paid to bookings.<br>";
    }

    echo "<h4 style='color:green;'>All database columns checked and fixed successfully!</h4>";
    echo "<p><a href='../index.php'>Go back to Home</a></p>";

} catch (PDOException $e) {
    echo "<h4 style='color:red;'>Error during fix:</h4> " . $e->getMessage();
}
?>
