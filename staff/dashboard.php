<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../index.php");
    exit();
}

// Fetch today's and tomorrow's flights for the gate agent
try {
    $stmt = $conn->query("
        SELECT *, 
        (SELECT COUNT(*) FROM bookings WHERE flight_id = flights.id AND payment_status = 'paid') as paid_passengers,
        (SELECT COUNT(*) FROM bookings WHERE flight_id = flights.id AND checked_in = TRUE) as checked_in_count
        FROM flights 
        WHERE departure_date >= CURDATE() 
        ORDER BY departure_date, departure_time
    ");
    $flights = $stmt->fetchAll();
} catch (PDOException $e) {
    $flights = [];
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Gate Agent Dashboard</h2>
        <span class="badge bg-success p-2">Logged in as Staff</span>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Upcoming Flight Monitoring</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Flight ID</th>
                            <th>Route</th>
                            <th>Departure</th>
                            <th>Paid</th>
                            <th>Checked In</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flights as $f): ?>
                            <tr>
                                <td>#<?= $f['id'] ?></td>
                                <td><strong><?= htmlspecialchars($f['from_location']) ?> → <?= htmlspecialchars($f['to_location']) ?></strong></td>
                                <td><?= htmlspecialchars($f['departure_date']) ?> at <?= htmlspecialchars($f['departure_time']) ?></td>
                                <td><?= $f['paid_passengers'] ?></td>
                                <td>
                                    <span class="badge <?= $f['checked_in_count'] > 0 ? 'bg-success' : 'bg-warning text-dark' ?>">
                                        <?= $f['checked_in_count'] ?> / <?= $f['paid_passengers'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="passenger_list.php?flight_id=<?= $f['id'] ?>" class="btn btn-sm btn-primary">View Passenger List</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($flights)): ?>
                            <tr><td colspan="6" class="text-center">No upcoming flights found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
