<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$message = "";
$type = "info";

if (isset($_POST['cleanup'])) {
    try {
        // Delete flights where date is older than 7 days AND either cancelled or completed (if we add 'completed' to status later)
        $stmt = $conn->prepare("DELETE FROM flights 
            WHERE departure_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
            AND status = 'cancelled'");
        $stmt->execute();
        $count = $stmt->rowCount();
        
        $message = "Cleanup complete. $count old cancelled flights were deleted.";
        $type = "success";
    } catch (PDOException $e) {
        $message = "Error during cleanup: " . $e->getMessage();
        $type = "danger";
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-header bg-danger text-white">
            <h4 class="mb-0">System Cleanup</h4>
        </div>
        <div class="card-body text-center p-4">
            <?php if ($message): ?>
                <div class="alert alert-<?= $type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <p class="mb-4">Delete cancelled flights that are older than 7 days to keep the database clean.</p>
            
            <form method="POST">
                <button type="submit" name="cleanup" class="btn btn-danger btn-lg px-5">Run Cleanup Now</button>
            </form>
            
            <div class="mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
