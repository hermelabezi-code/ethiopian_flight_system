<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    exit("Unauthorized access.");
}

$userId = $_SESSION['user_id'];
$title = "Flight Itinerary";
$flights = [];

if (isset($_GET['booking_id'])) {
    $stmt = $conn->prepare("
        SELECT f.*, b.class, b.price_paid, b.pnr, b.payment_status FROM bookings b
        JOIN flights f ON b.flight_id = f.id
        WHERE b.id = ? AND b.user_id = ?
    ");
    $stmt->execute([$_GET['booking_id'], $userId]);
    $flights = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $title = "Booking Confirmation #" . $_GET['booking_id'];
} elseif (isset($_GET['trip_id'])) {
    $stmt = $conn->prepare("SELECT name FROM trips WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['trip_id'], $userId]);
    $trip = $stmt->fetch();
    if ($trip) {
        $title = "Trip Itinerary: " . $trip['name'];
        $stmt = $conn->prepare("
            SELECT f.*, b.class, b.price_paid, b.pnr, b.payment_status FROM trip_flights tf
            JOIN flights f ON tf.flight_id = f.id
            JOIN bookings b ON (f.id = b.flight_id AND b.user_id = ?)
            WHERE tf.trip_id = ?
            ORDER BY f.departure_date
        ");
        $stmt->execute([$userId, $_GET['trip_id']]);
        $flights = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (empty($flights)) {
    exit("No data found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><?= htmlspecialchars($title) ?></h2>
            <button class="btn btn-secondary no-print" onclick="window.print()">Print</button>
        </div>
        <p class="text-muted">Generated on <?= date("Y-m-d H:i") ?></p>
        
        <table class="table table-bordered">
            <thead class="table-light">
                <tr>
                    <th>From</th>
                    <th>To</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Class</th>
                    <th>Price</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($flights as $flight): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($flight['from_location']) ?></strong></td>
                    <td><strong><?= htmlspecialchars($flight['to_location']) ?></strong></td>
                    <td><?= htmlspecialchars($flight['departure_date']) ?></td>
                    <td><?= htmlspecialchars($flight['departure_time']) ?></td>
                    <td><?= htmlspecialchars($flight['class'] ?? 'N/A') ?></td>
                    <td>$<?= htmlspecialchars($flight['price_paid'] ?? '0.00') ?></td>
                    <td><?= ucfirst(htmlspecialchars($flight['payment_status'] ?? 'pending')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="mt-4 no-print text-center">
            <a href="dashboard.php" class="btn btn-outline-primary">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
