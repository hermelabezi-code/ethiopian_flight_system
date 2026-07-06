<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    exit("Unauthorized access.");
}

$user_id = $_SESSION['user_id'];
$pnr = $_GET['pnr'] ?? '';

if (empty($pnr)) {
    exit("Invalid PNR.");
}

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

    if (!$booking || !$booking['checked_in']) {
        exit("Boarding pass not available. Please check in first.");
    }
} catch (PDOException $e) {
    exit("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boarding Pass - <?= htmlspecialchars($pnr) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .boarding-pass {
            max-width: 800px;
            margin: 50px auto;
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .bp-header {
            background: #006b3f; /* Ethiopian Airlines Green */
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .bp-body { padding: 30px; }
        .bp-footer {
            background: #f1f1f1;
            padding: 15px;
            text-align: center;
            border-top: 2px dashed #ccc;
        }
        .label { color: #888; text-transform: uppercase; font-size: 12px; margin-bottom: 2px; }
        .value { font-weight: bold; font-size: 18px; color: #333; }
        .pnr-code { font-size: 24px; color: #e31837; } /* Ethiopian Airlines Red */
        @media print {
            .no-print { display: none; }
            body { background: white; }
            .boarding-pass { box-shadow: none; margin: 0; border: 1px solid #ccc; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="boarding-pass">
            <div class="bp-header">
                <div>
                    <h3 class="mb-0">ETHIOPIAN AIRLINES</h3>
                    <small>Boarding Pass</small>
                </div>
                <div class="text-end">
                    <div class="label" style="color:rgba(255,255,255,0.7)">Class</div>
                    <div class="value" style="color:white"><?= htmlspecialchars($booking['class']) ?></div>
                </div>
            </div>
            
            <div class="bp-body">
                <div class="row mb-4">
                    <div class="col-8">
                        <div class="label">Passenger Name</div>
                        <div class="value"><?= htmlspecialchars($booking['passenger_name']) ?></div>
                    </div>
                    <div class="col-4 text-end">
                        <div class="label">PNR / Booking Ref</div>
                        <div class="value pnr-code"><?= htmlspecialchars($booking['pnr']) ?></div>
                    </div>
                </div>
                
                <hr>
                
                <div class="row mb-4">
                    <div class="col-5">
                        <div class="label">From</div>
                        <div class="value h4"><?= htmlspecialchars($booking['from_location']) ?></div>
                    </div>
                    <div class="col-2 text-center align-self-center">
                        <img src="https://cdn-icons-png.flaticon.com/512/727/727221.png" alt="to" style="width: 30px; opacity: 0.3;">
                    </div>
                    <div class="col-5 text-end">
                        <div class="label">To</div>
                        <div class="value h4"><?= htmlspecialchars($booking['to_location']) ?></div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-3">
                        <div class="label">Date</div>
                        <div class="value"><?= htmlspecialchars($booking['departure_date']) ?></div>
                    </div>
                    <div class="col-3">
                        <div class="label">Time</div>
                        <div class="value"><?= htmlspecialchars($booking['departure_time']) ?></div>
                    </div>
                    <div class="col-3">
                        <div class="label">Gate</div>
                        <div class="value">G-<?= rand(1, 15) ?></div>
                    </div>
                    <div class="col-3">
                        <div class="label">Seat</div>
                        <div class="value"><?= rand(1, 30) . chr(rand(65, 70)) ?></div>
                    </div>
                </div>

                <?php if (!empty($booking['baggage_info'])): ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="label">Baggage / Materials</div>
                        <div class="value border p-2 rounded bg-light" style="font-size: 14px;">
                            <?= htmlspecialchars($booking['baggage_info']) ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="bp-footer">
                <div class="mb-2">
                    <img src="https://barcode.tec-it.com/barcode.ashx?data=<?= $booking['pnr'] ?>&code=Code128&translate-esc=true" alt="barcode" style="height: 50px;">
                </div>
                <small class="text-muted">Please present this boarding pass at the gate 45 minutes before departure.</small>
            </div>
        </div>
        
        <div class="text-center no-print mb-5">
            <button class="btn btn-primary px-4 me-2" onclick="window.print()">Print Boarding Pass</button>
            <a href="dashboard.php" class="btn btn-outline-secondary px-4">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
