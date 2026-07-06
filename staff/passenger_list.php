<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../index.php");
    exit();
}

$flight_id = $_GET['flight_id'] ?? 0;

// Fetch flight details
$stmt = $conn->prepare("SELECT * FROM flights WHERE id = ?");
$stmt->execute([$flight_id]);
$flight = $stmt->fetch();

if (!$flight) {
    exit("Flight not found.");
}

// Fetch passengers
try {
    $stmt = $conn->prepare("
        SELECT b.*, u.name as passenger_name, u.email 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        WHERE b.flight_id = ? AND b.payment_status = 'paid'
        ORDER BY b.checked_in DESC, u.name ASC
    ");
    $stmt->execute([$flight_id]);
    $passengers = $stmt->fetchAll();
} catch (PDOException $e) {
    $passengers = [];
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <div>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm mb-2">← Back to Dashboard</a>
            <h2>Passenger List: #<?= $flight['id'] ?></h2>
            <p class="text-muted"><?= $flight['from_location'] ?> to <?= $flight['to_location'] ?> | <?= $flight['departure_date'] ?> at <?= $flight['departure_time'] ?></p>
        </div>
        <button class="btn btn-secondary" onclick="window.print()">Print Manifest</button>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>PNR</th>
                        <th>Passenger Name</th>
                        <th>Class</th>
                        <th>Baggage Info</th>
                        <th>Check-In Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($passengers as $p): ?>
                        <tr>
                            <td><code class="fw-bold"><?= $p['pnr'] ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($p['passenger_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($p['email']) ?></small>
                            </td>
                            <td><span class="badge bg-secondary"><?= $p['class'] ?></span></td>
                            <td>
                                <small><?= htmlspecialchars($p['baggage_info'] ?? 'No info') ?></small>
                            </td>
                            <td>
                                <?php if ($p['checked_in']): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Checked In</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i> Waiting</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($passengers)): ?>
                        <tr><td colspan="5" class="text-center py-4">No paid bookings found for this flight.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
