<?php
require_once 'config/db.php';

try {
    $conn->exec("ALTER TABLE flights DROP COLUMN price");
    echo "Successfully removed the obsolete 'price' column from 'flights' table.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Can't DROP 'price'") !== false || strpos($e->getMessage(), "check that column/key exists") !== false) {
        echo "Column 'price' already removed or does not exist.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>
