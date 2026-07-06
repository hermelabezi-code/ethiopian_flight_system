<?php
require_once 'config/db.php';

try {
    $conn->exec("ALTER TABLE bookings ADD COLUMN pnr VARCHAR(10) UNIQUE AFTER id, ADD COLUMN payment_status ENUM('pending', 'paid') DEFAULT 'pending' AFTER price_paid");
    echo "Migration successful! 'pnr' and 'payment_status' columns added to 'bookings' table.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Migration already applied or columns already exist.\n";
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}
?>
