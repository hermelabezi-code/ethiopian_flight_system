<?php
require_once 'config/db.php';

try {
    $conn->exec("ALTER TABLE bookings ADD COLUMN checked_in BOOLEAN DEFAULT FALSE AFTER payment_status");
    echo "Migration successful! 'checked_in' column added to 'bookings' table.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Migration already applied or column already exists.\n";
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}
?>
