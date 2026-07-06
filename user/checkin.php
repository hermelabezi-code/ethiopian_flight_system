<?php
session_start();
require_once '../config/db.php';

// Auto-fix: Ensure 'baggage_info' column exists
try {
    $conn->exec("ALTER TABLE bookings ADD COLUMN baggage_info VARCHAR(255) DEFAULT NULL AFTER checked_in");
} catch (Exception $e) {
    // Column already exists
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$pnr_input = $_GET['pnr'] ?? '';
$booking_details = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['pnr']) && !isset($_POST['confirm_checkin'])) {
        $pnr = strtoupper(trim($_POST['pnr']));
        
        try {
            $stmt = $conn->prepare("
                SELECT b.*, f.from_location, f.to_location, f.departure_date, f.departure_time, u.name as passenger_name 
                FROM bookings b 
                JOIN flights f ON b.flight_id = f.id 
                JOIN users u ON b.user_id = u.id
                WHERE b.pnr = ? AND b.user_id = ?
            ");
            $stmt->execute([$pnr, $user_id]);
            $booking = $stmt->fetch();
            
            if ($booking) {
                if ($booking['payment_status'] !== 'paid') {
                    $_SESSION['error'] = "You must pay for this booking before checking in.";
                } elseif ($booking['checked_in']) {
                    $_SESSION['success'] = "You are already checked in for this flight.";
                    header("Location: boarding_pass.php?pnr=" . $pnr);
                    exit();
                } else {
                    $booking_details = $booking;
                }
            } else {
                $_SESSION['error'] = "Invalid PNR number or booking not found.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    } elseif (isset($_POST['confirm_checkin'])) {
        $pnr = $_POST['pnr_hidden'];
        $baggage = trim($_POST['baggage_info'] ?? '');
        try {
            $update = $conn->prepare("UPDATE bookings SET checked_in = TRUE, baggage_info = ? WHERE pnr = ?");
            $update->execute([$baggage, $pnr]);
            $_SESSION['success'] = "Check-in successful! You can now view your boarding pass.";
            header("Location: boarding_pass.php?pnr=" . $pnr);
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Check-in failed: " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">Flight Check-In</h4>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($_SESSION['error']) ?>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <?php if (!$booking_details): ?>
                        <div class="text-center mb-4">
                            <h5>Welcome to Web Check-In</h5>
                            <p class="text-muted">Please enter your PNR to start the check-in process.</p>
                        </div>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="pnr" class="form-label fw-bold">PNR Number</label>
                                <input type="text" class="form-control form-control-lg" id="pnr" name="pnr" 
                                       value="<?= htmlspecialchars($pnr_input) ?>" required maxlength="10" placeholder="e.g. A1B2C3">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success btn-lg">Search Booking</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="bg-light p-4 rounded mb-4 border-start border-success border-4">
                            <h5 class="mb-3">Confirm Check-In Details</h5>
                            <div class="row">
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Passenger</small>
                                    <strong><?= htmlspecialchars($booking_details['passenger_name']) ?></strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Flight</small>
                                    <strong><?= htmlspecialchars($booking_details['from_location']) ?> → <?= htmlspecialchars($booking_details['to_location']) ?></strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Date & Time</small>
                                    <strong><?= htmlspecialchars($booking_details['departure_date']) ?> at <?= htmlspecialchars($booking_details['departure_time']) ?></strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Class</small>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($booking_details['class']) ?></span>
                                </div>
                            </div>
                        </div>

                        <form method="POST">
                            <input type="hidden" name="pnr_hidden" value="<?= htmlspecialchars($booking_details['pnr']) ?>">
                            <input type="hidden" name="confirm_checkin" value="1">
                            
                            <div class="mb-4">
                                <label for="baggage_info" class="form-label fw-bold">Baggage / Material Information</label>
                                <textarea class="form-control" id="baggage_info" name="baggage_info" rows="2" placeholder="e.g. 1 Suitcase, 1 Carry-on bag"></textarea>
                                <div class="form-text">Please specify the type and number of bags you are carrying.</div>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> By clicking confirm, you agree to the flight safety regulations.
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg">Confirm Check-In</button>
                                <a href="checkin.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
