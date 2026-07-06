<?php
require_once '../config/db.php';
require_once '../includes/mail_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['flight_id'])) {
    $flight_id = $_GET['flight_id'];
    $class = $_GET['class'] ?? 'Economy';
    $user_id = $_SESSION['user_id'];

    // Map class to column names
    $classMap = [
        'Economy' => ['price' => 'economy_price', 'avail' => 'economy_available'],
        'Business' => ['price' => 'business_price', 'avail' => 'business_available'],
        'First Class' => ['price' => 'first_class_price', 'avail' => 'first_class_available']
    ];

    if (!isset($classMap[$class])) $class = 'Economy';
    $priceCol = $classMap[$class]['price'];
    $availCol = $classMap[$class]['avail'];

    try {
        $stmt = $conn->prepare("SELECT $availCol, status, $priceCol FROM flights WHERE id = ?");
        $stmt->execute([$flight_id]);
        $flight = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$flight || $flight['status'] === 'cancelled') {
            $_SESSION['error'] = "Flight not found or has been cancelled.";
        } elseif ($flight[$availCol] <= 0) {
            $_SESSION['error'] = "Sorry, $class class is fully booked.";
        } else {
            // Check if already booked
            $check = $conn->prepare("SELECT * FROM bookings WHERE user_id = ? AND flight_id = ?");
            $check->execute([$user_id, $flight_id]);

            if ($check->rowCount() > 0) {
                $_SESSION['error'] = "You have already booked this flight.";
            } else {
                $conn->beginTransaction();
                
                // Generate random PNR
                $pnr = strtoupper(bin2hex(random_bytes(3))); // 6 characters
                
                // Insert booking with PNR, class and price
                $stmt = $conn->prepare("INSERT INTO bookings (pnr, user_id, flight_id, class, price_paid, payment_status) VALUES (?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$pnr, $user_id, $flight_id, $class, $flight[$priceCol]]);

                // Update specific class seats
                $stmt = $conn->prepare("UPDATE flights SET $availCol = $availCol - 1 WHERE id = ?");
                $stmt->execute([$flight_id]);

                $conn->commit();

                // Fetch details for email
                $userStmt = $conn->prepare("SELECT email, name FROM users WHERE id = ?");
                $userStmt->execute([$user_id]);
                $userInfo = $userStmt->fetch(PDO::FETCH_ASSOC);

                $flightStmt = $conn->prepare("SELECT * FROM flights WHERE id = ?");
                $flightStmt->execute([$flight_id]);
                $flightInfo = $flightStmt->fetch(PDO::FETCH_ASSOC);

                // Send actual email using PHPMailer
                $to = $userInfo['email'];
                $subject = "Flight Booking Confirmation - PNR: $pnr";
                
                // Calculate expiry time (24 hours from now)
                $expiryTime = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                $body = "<h2>Dear Mr. {$userInfo['name']},</h2>"
                    . "<p>You issue the ticket from <strong>{$flightInfo['from_location']}</strong> to <strong>{$flightInfo['to_location']}</strong> "
                    . "at <strong>{$flightInfo['departure_time']}</strong> on <strong>{$flightInfo['departure_date']}</strong> "
                    . "with PNR number <strong>$pnr</strong>.</p>"
                    . "<p><strong>Important:</strong> This PNR number will expire on <strong>$expiryTime</strong> (within 24 hours). "
                    . "Please use this PNR to make your payment on the website dashboard to confirm your ticket.</p>"
                    . "<p>Thank you for choosing Ethiopian Flight System!</p>";
                
                if (sendEmail($to, $subject, $body)) {
                    $_SESSION['success'] = "Flight ($class Class) booked successfully! A confirmation email with your PNR has been sent to $to.";
                } else {
                    $_SESSION['error'] = "Flight booked successfully, but the confirmation email could not be sent. Your PNR is: $pnr. Please write it down to process your payment.";
                }
            }
        }
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['error'] = "Booking failed: " . $e->getMessage();
    }
}

header("Location: dashboard.php");
exit;
?>
