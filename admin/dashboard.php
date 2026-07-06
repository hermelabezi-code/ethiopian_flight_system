<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Fetch statistics
$totalFlights = $conn->query("SELECT COUNT(*) FROM flights")->fetchColumn();
$totalBookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalUsers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <h2 class="text-center mb-4">Admin Dashboard</h2>
    <div class="row">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body text-center">
                    <h5 class="card-title">Total Flights</h5>
                    <p class="card-text display-4"><?php echo $totalFlights; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-body text-center">
                    <h5 class="card-title">Total Bookings</h5>
                    <p class="card-text display-4"><?php echo $totalBookings; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-info mb-3">
                <div class="card-body text-center">
                    <h5 class="card-title">Total Users</h5>
                    <p class="card-text display-4"><?php echo $totalUsers; ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-12 text-center">
            <a href="manage_flights.php" class="btn btn-primary btn-lg m-2">Manage Flights</a>
            <a href="generate_flights.php" class="btn btn-secondary btn-lg m-2">Generate Flights</a>
            <a href="send_reminders.php" class="btn btn-info btn-lg m-2 text-white">Send Reminders</a>
            <a href="delete_old_flights.php" class="btn btn-danger btn-lg m-2">System Cleanup</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
