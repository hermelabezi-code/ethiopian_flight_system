<?php
require_once 'config/db.php';

try {
    // Update the ENUM to include 'staff'
    $conn->exec("ALTER TABLE users MODIFY COLUMN role ENUM('user', 'admin', 'staff') DEFAULT 'user'");
    echo "Migration successful! 'staff' role added to 'users' table enum.\n";
    
    // Create a sample staff user
    $pass = password_hash('staff123', PASSWORD_BCRYPT);
    $check = $conn->prepare("SELECT id FROM users WHERE email = 'staff@ethiopian.com'");
    $check->execute();
    if ($check->rowCount() == 0) {
        $conn->prepare("INSERT INTO users (name, email, password, role) VALUES ('Gate Agent', 'staff@ethiopian.com', ?, 'staff')")->execute([$pass]);
        echo "Sample staff user created: staff@ethiopian.com / staff123\n";
    }
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
