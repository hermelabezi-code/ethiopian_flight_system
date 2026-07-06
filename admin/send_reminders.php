<?php
session_start();
require_once '../config/db.php';
require_once '../includes/mail_helper.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$message = "";
$type = "info";

if (isset($_POST['send_reminders'])) {
    try {
        // Find flights in the next 24 hours
        $stmt = $conn->prepare("
            SELECT b.pnr, u.email, u.name, f.from_location, f.to_location, f.departure_date, f.departure_time 
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN flights f ON b.flight_id = f.id 
            WHERE f.departure_date = CURDATE() OR f.departure_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            AND b.payment_status = 'paid'
        ");
        $stmt->execute();
        $reminders = $stmt->fetchAll();

        $count = 0;
        foreach ($reminders as $r) {
            $subject = "Reminder: Your Flight Departure is Soon - PNR: {$r['pnr']}";
            $body = "<h2>Dear Mr. {$r['name']},</h2>"
                . "<p>This is a friendly reminder for your upcoming flight.</p>"
                . "<ul>"
                . "<li><strong>From:</strong> {$r['from_location']}</li>"
                . "<li><strong>To:</strong> {$r['to_location']}</li>"
                . "<li><strong>Date:</strong> {$r['departure_date']}</li>"
                . "<li><strong>Time:</strong> {$r['departure_time']}</li>"
                . "</ul>"
                . "<p>Please ensure you complete your web check-in at least 2 hours before departure.</p>"
                . "<p>Safe travels!</p>"
                . "<p>Ethiopian Flight System</p>";
            
            if (sendEmail($r['email'], $subject, $body)) {
                $count++;
            }
        }
        $message = "Successfully sent $count departure reminders.";
        $type = "success";
    } catch (PDOException $e) {
        $message = "Error sending reminders: " . $e->getMessage();
        $type = "danger";
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-header bg-info text-white">
            <h4 class="mb-0">Send Departure Reminders</h4>
        </div>
        <div class="card-body text-center p-4">
            <?php if ($message): ?>
                <div class="alert alert-<?= $type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <p class="mb-4">This will send email reminders to all passengers with paid bookings for flights departing today or tomorrow.</p>
            
            <form method="POST">
                <button type="submit" name="send_reminders" class="btn btn-info btn-lg px-5 text-white">Send Reminders Now</button>
            </form>
            
            <div class="mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
