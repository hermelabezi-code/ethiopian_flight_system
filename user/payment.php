<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$pnr_to_pay = $_GET['pnr'] ?? '';
$booking_details = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once '../includes/mail_helper.php'; // Ensure mail helper is available
    if (isset($_POST['pnr']) && !isset($_POST['confirm_payment'])) {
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
                // Check if expired (24 hours)
                $bookingTime = strtotime($booking['booking_date']);
                $currentTime = time();
                $diffHours = ($currentTime - $bookingTime) / 3600;

                if ($diffHours > 24) {
                    $_SESSION['error'] = "This PNR has expired (over 24 hours).";
                } elseif ($booking['payment_status'] === 'paid') {
                    $_SESSION['error'] = "This booking is already paid.";
                } else {
                    $booking_details = $booking;
                }
            } else {
                $_SESSION['error'] = "Invalid PNR number or booking not found.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    } elseif (isset($_POST['confirm_payment'])) {
        $pnr = $_POST['pnr_hidden'];
        $amount_entered = $_POST['amount'];
        $price_paid = $_POST['price_hidden'];

        if ($amount_entered < $price_paid) {
            $_SESSION['error'] = "Insufficient amount. Required: $" . $price_paid;
            // Reload details to stay on confirm page
            $stmt = $conn->prepare("
                SELECT b.*, f.from_location, f.to_location, f.departure_date, f.departure_time, u.name as passenger_name 
                FROM bookings b 
                JOIN flights f ON b.flight_id = f.id 
                JOIN users u ON b.user_id = u.id
                WHERE b.pnr = ? AND b.user_id = ?
            ");
            $stmt->execute([$pnr, $user_id]);
            $booking_details = $stmt->fetch();
        } else {
            try {
                $conn->beginTransaction();
                
                $update = $conn->prepare("UPDATE bookings SET payment_status = 'paid' WHERE pnr = ?");
                $update->execute([$pnr]);

                // Fetch details for success email
                $stmt = $conn->prepare("
                    SELECT b.*, f.from_location, f.to_location, f.departure_date, f.departure_time, u.name as passenger_name, u.email 
                    FROM bookings b 
                    JOIN flights f ON b.flight_id = f.id 
                    JOIN users u ON b.user_id = u.id
                    WHERE b.pnr = ?
                ");
                $stmt->execute([$pnr]);
                $info = $stmt->fetch();

                $conn->commit();

                // Send Payment Success Email
                $subject = "Payment Confirmed - Your Flight is Secured";
                $body = "<h2>Dear Mr. {$info['passenger_name']},</h2>"
                    . "<p>Your payment for PNR <strong>$pnr</strong> has been successfully processed via Commercial Bank of Ethiopia.</p>"
                    . "<p><strong>Flight Details:</strong><br>"
                    . "Route: {$info['from_location']} to {$info['to_location']}<br>"
                    . "Date: {$info['departure_date']}<br>"
                    . "Time: {$info['departure_time']}</p>"
                    . "<p>You can now proceed to <strong>Web Check-in</strong> on our website to get your boarding pass.</p>"
                    . "<p>Thank you for choosing Ethiopian Flight System!</p>";
                
                sendEmail($info['email'], $subject, $body);

                $_SESSION['success'] = "Payment of $" . number_format($amount_entered, 2) . " processed successfully! Confirmation email sent.";
                header("Location: dashboard.php");
                exit();
            } catch (PDOException $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                $_SESSION['error'] = "Payment failed: " . $e->getMessage();
            }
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
                <div class="card-header bg-dark text-white d-flex align-items-center">
                    <img src="https://upload.wikimedia.org/wikipedia/en/thumb/5/5a/Commercial_Bank_of_Ethiopia_logo.png/220px-Commercial_Bank_of_Ethiopia_logo.png" alt="CBE Logo" style="height: 30px; margin-right: 15px;">
                    <h4 class="mb-0">Commercial Bank of Ethiopia - Payment Gateway</h4>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($_SESSION['error']) ?>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <?php if (!$booking_details): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="pnr" class="form-label fw-bold">Enter PNR Number</label>
                                <input type="text" class="form-control form-control-lg" id="pnr" name="pnr" 
                                       value="<?= htmlspecialchars($pnr_to_pay) ?>" required maxlength="10" placeholder="Check your email for PNR">
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">Verify PNR</button>
                                <a href="dashboard.php" class="btn btn-link text-muted">Back to Dashboard</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="bg-light p-4 rounded mb-4">
                            <h5 class="border-bottom pb-2 mb-3">Booking Confirmation Details</h5>
                            <div class="row">
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Passenger Name</small>
                                    <strong><?= htmlspecialchars($booking_details['passenger_name']) ?></strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Flight Route</small>
                                    <strong><?= htmlspecialchars($booking_details['from_location']) ?> to <?= htmlspecialchars($booking_details['to_location']) ?></strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Departure Time</small>
                                    <strong><?= htmlspecialchars($booking_details['departure_date']) ?> at <?= htmlspecialchars($booking_details['departure_time']) ?></strong>
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <small class="text-muted d-block">Total Fare</small>
                                    <strong class="text-primary h4">$<?= htmlspecialchars($booking_details['price_paid']) ?></strong>
                                </div>
                            </div>
                        </div>

                        <form method="POST">
                            <input type="hidden" name="pnr_hidden" value="<?= htmlspecialchars($booking_details['pnr']) ?>">
                            <input type="hidden" name="price_hidden" value="<?= htmlspecialchars($booking_details['price_paid']) ?>">
                            <input type="hidden" name="confirm_payment" value="1">
                            
                            <div class="mb-4">
                                <label for="amount" class="form-label fw-bold">Enter Amount to Pay ($)</label>
                                <input type="number" step="0.01" class="form-control form-control-lg border-primary" id="amount" name="amount" 
                                       value="<?= htmlspecialchars($booking_details['price_paid']) ?>" required>
                                <div class="form-text">The funds will be deducted from your integrated CBE account.</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg">Pay with CBE Account</button>
                                <a href="payment.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
