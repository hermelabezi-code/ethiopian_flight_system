<?php 
session_start();
require_once '../config/db.php';

// Auto-fix: Ensure 'checked_in' column exists
try {
    $conn->exec("ALTER TABLE bookings ADD COLUMN checked_in BOOLEAN DEFAULT FALSE AFTER payment_status");
} catch (Exception $e) {
    // Column already exists
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cancelId = $_POST['cancel_id'];
    try {
        $conn->beginTransaction();
        
        // Get flight_id and class first
        $stmt = $conn->prepare("SELECT flight_id, class FROM bookings WHERE id = ? AND user_id = ?");
        $stmt->execute([$cancelId, $user_id]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            $flightId = $booking['flight_id'];
            $class = $booking['class'];

            // Map class to available column
            $classMap = [
                'Economy' => 'economy_available',
                'Business' => 'business_available',
                'First Class' => 'first_class_available'
            ];
            $availCol = $classMap[$class];
            
            // Delete booking
            $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
            $stmt->execute([$cancelId, $user_id]);
            
            // Increment available seats for that specific class
            $stmt = $conn->prepare("UPDATE flights SET $availCol = $availCol + 1 WHERE id = ?");
            $stmt->execute([$flightId]);
            
            $conn->commit();
            $_SESSION['success'] = "Booking ID $cancelId has been cancelled.";
        } else {
            $conn->rollBack();
            $_SESSION['error'] = "Booking not found.";
        }
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error cancelling booking: " . $e->getMessage();
    }
    header("Location: dashboard.php?page=$page");
    exit();
}

// Fetch bookings with pagination
try {
    $stmt = $conn->prepare("
        SELECT b.id AS booking_id, b.pnr, f.from_location, f.to_location, f.departure_date, f.departure_time, b.class, b.price_paid, b.payment_status, b.checked_in 
        FROM bookings b 
        JOIN flights f ON b.flight_id = f.id 
        WHERE b.user_id = ?
        ORDER BY f.departure_date DESC, f.departure_time DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count total bookings for pagination
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
    $countStmt->execute([$user_id]);
    $totalBookings = $countStmt->fetchColumn();
    $totalPages = ceil($totalBookings / $limit);
} catch (PDOException $e) {
    $bookings = [];
    $totalPages = 1;
    $_SESSION['error'] = "Error loading bookings: " . $e->getMessage();
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Bookings</h2>
        <a href="../search.php" class="btn btn-primary">Book New Flight</a>
    </div>

    <?php
    // Check for approaching flights (within 24 hours)
    $approaching = array_filter($bookings, function($b) {
        if ($b['payment_status'] !== 'paid') return false;
        $departure = strtotime($b['departure_date'] . ' ' . $b['departure_time']);
        $now = time();
        $diff = $departure - $now;
        return ($diff > 0 && $diff <= 86400); // Within 24 hours
    });

    if (!empty($approaching)):
        foreach ($approaching as $a): ?>
            <div class="alert alert-warning border-warning shadow-sm mb-4" role="alert">
                <h4 class="alert-heading"><i class="bi bi-exclamation-triangle-fill me-2"></i>Upcoming Flight Alert!</h4>
                <p>Your flight from <strong><?= htmlspecialchars($a['from_location']) ?></strong> to <strong><?= htmlspecialchars($a['to_location']) ?></strong> is departing soon at <strong><?= htmlspecialchars($a['departure_time']) ?></strong> on <strong><?= htmlspecialchars($a['departure_date']) ?></strong>.</p>
                <hr>
                <p class="mb-0">Please ensure you have checked in and have your boarding pass ready. Safe travels!</p>
            </div>
        <?php endforeach;
    endif; ?>

    <?php if (count($bookings) > 0): ?>
        <div class="table-responsive shadow-sm rounded">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Booking ID</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Class</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>#<?= htmlspecialchars($booking['booking_id']) ?></td>
                            <td><strong><?= htmlspecialchars($booking['from_location']) ?></strong></td>
                            <td><strong><?= htmlspecialchars($booking['to_location']) ?></strong></td>
                            <td><?= htmlspecialchars($booking['departure_date']) ?></td>
                            <td><?= htmlspecialchars($booking['departure_time']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($booking['class']) ?></span></td>
                            <td>$<?= htmlspecialchars($booking['price_paid']) ?></td>
                            <td>
                                <?php if ($booking['payment_status'] === 'paid'): ?>
                                    <span class="badge bg-success">Paid</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($booking['payment_status'] !== 'paid'): ?>
                                    <a href="payment.php" class="btn btn-sm btn-success">Pay</a>
                                <?php elseif (!$booking['checked_in']): ?>
                                    <a href="checkin.php?pnr=<?= $booking['pnr'] ?>" class="btn btn-sm btn-info text-white">Check-In</a>
                                <?php else: ?>
                                    <a href="boarding_pass.php?pnr=<?= $booking['pnr'] ?>" class="btn btn-sm btn-dark">Boarding Pass</a>
                                <?php endif; ?>
                                
                                <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?');" style="display:inline;">
                                    <input type="hidden" name="cancel_id" value="<?= $booking['booking_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                                <a href="print_trip.php?booking_id=<?= $booking['booking_id'] ?>" class="btn btn-sm btn-outline-secondary">Print</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= ($i == $page ? 'active' : '') ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="card p-5 text-center shadow-sm">
            <h4>No bookings found.</h4>
            <p class="text-muted">You haven't booked any flights yet.</p>
            <a href="../search.php" class="btn btn-primary mx-auto" style="max-width: 200px;">Search Flights</a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
