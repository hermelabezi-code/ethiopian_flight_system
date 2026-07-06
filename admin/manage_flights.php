<?php
session_start();
include '../config/db.php';

// Auto-fix: Ensure legacy 'price' column doesn't block inserts if it still exists
try {
    $conn->exec("ALTER TABLE flights MODIFY COLUMN price DECIMAL(10,2) DEFAULT 0.00");
} catch (Exception $e) {
    // Ignore error if column doesn't exist
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Fetch cities
$cities = $conn->query("SELECT name FROM cities ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);

// Handle flight add/update
if (isset($_POST['save'])) {
    $from = ($_POST['from'] === 'other') ? $_POST['from_other'] : $_POST['from'];
    $to = ($_POST['to'] === 'other') ? $_POST['to_other'] : $_POST['to'];

    if ($_POST['from'] === 'other' && !empty($from) && !in_array($from, $cities)) {
        $stmt = $conn->prepare("INSERT INTO cities (name) VALUES (?)");
        $stmt->execute([$from]);
    }
    if ($_POST['to'] === 'other' && !empty($to) && !in_array($to, $cities)) {
        $stmt = $conn->prepare("INSERT INTO cities (name) VALUES (?)");
        $stmt->execute([$to]);
    }

    if (!empty($_POST['id'])) {
        $stmt = $conn->prepare("SELECT status, departure_date, departure_time, from_location, to_location FROM flights WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $oldFlight = $stmt->fetch();

        $newStatus = $_POST['status'];
        $newDate = $_POST['date'];
        $newTime = $_POST['time'];

        $stmt = $conn->prepare("UPDATE flights SET from_location=?, to_location=?, departure_date=?, departure_time=?, economy_price=?, business_price=?, first_class_price=?, economy_seats=?, business_seats=?, first_class_seats=?, status=? WHERE id=?");
        $stmt->execute([
            $from, $to, $newDate, $newTime, 
            $_POST['economy_price'], $_POST['business_price'], $_POST['first_class_price'],
            $_POST['economy_seats'], $_POST['business_seats'], $_POST['first_class_seats'],
            $newStatus,
            $_POST['id']
        ]);

        // Notify passengers if status or time changed
        if ($newStatus !== $oldFlight['status'] || $newDate !== $oldFlight['departure_date'] || $newTime !== $oldFlight['departure_time']) {
            require_once '../includes/mail_helper.php';
            
            // Get all passengers for this flight
            $stmt = $conn->prepare("SELECT u.email, u.name, b.pnr FROM bookings b JOIN users u ON b.user_id = u.id WHERE b.flight_id = ?");
            $stmt->execute([$_POST['id']]);
            $passengers = $stmt->fetchAll();

            foreach ($passengers as $p) {
                $subject = "IMPORTANT: Flight Status Update - PNR: {$p['pnr']}";
                $body = "<h2>Dear Mr. {$p['name']},</h2>"
                    . "<p>There has been an update to your flight from <strong>{$oldFlight['from_location']}</strong> to <strong>{$oldFlight['to_location']}</strong>.</p>"
                    . "<ul>"
                    . "<li><strong>New Status:</strong> " . ucfirst($newStatus) . "</li>"
                    . "<li><strong>New Date:</strong> $newDate</li>"
                    . "<li><strong>New Time:</strong> $newTime</li>"
                    . "</ul>"
                    . "<p>We apologize for any inconvenience caused.</p>"
                    . "<p>Ethiopian Flight System</p>";
                
                sendEmail($p['email'], $subject, $body);
            }
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO flights (from_location, to_location, departure_date, departure_time, economy_price, business_price, first_class_price, economy_seats, business_seats, first_class_seats, economy_available, business_available, first_class_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $from, $to, $_POST['date'], $_POST['time'], 
            $_POST['economy_price'], $_POST['business_price'], $_POST['first_class_price'],
            $_POST['economy_seats'], $_POST['business_seats'], $_POST['first_class_seats'],
            $_POST['economy_seats'], $_POST['business_seats'], $_POST['first_class_seats']
        ]);
    }
}

// Delete
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM flights WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
}

// Fetch flights with pagination
$total = $conn->query("SELECT COUNT(*) FROM flights")->fetchColumn();
$pages = ceil($total / $limit);
$flights = $conn->query("SELECT * FROM flights ORDER BY departure_date LIMIT $limit OFFSET $offset")->fetchAll();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
    .manage-flights-container { margin-top: 30px; }
    .booking-list-table input { width: 100%; border: 1px solid #ccc; padding: 4px; border-radius: 4px; }
    @media print {
        body * { visibility: hidden; }
        .flights-table-wrapper, .flights-table-wrapper * { visibility: visible; }
        .flights-table-wrapper { position: absolute; top: 0; left: 0; width: 100%; }
    }
</style>

<div class="container manage-flights-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Flights</h2>
        <button class="btn btn-secondary" onclick="window.print()">Print Itinerary</button>
    </div>

    <div class="card mb-5">
        <div class="card-header">Add New Flight</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <select name="from" id="fromSelect" class="form-select" onchange="toggleOther('fromSelect','fromOther')">
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= htmlspecialchars($city) ?>"><?= htmlspecialchars($city) ?></option>
                        <?php endforeach; ?>
                        <option value="other">Other</option>
                    </select>
                    <input type="text" name="from_other" id="fromOther" class="form-control mt-2" placeholder="Other From City" style="display:none;">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <select name="to" id="toSelect" class="form-select" onchange="toggleOther('toSelect','toOther')">
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= htmlspecialchars($city) ?>"><?= htmlspecialchars($city) ?></option>
                        <?php endforeach; ?>
                        <option value="other">Other</option>
                    </select>
                    <input type="text" name="to_other" id="toOther" class="form-control mt-2" placeholder="Other To City" style="display:none;">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Time</label>
                    <input type="time" name="time" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pricing (Eco / Bus / First)</label>
                    <div class="input-group">
                        <input type="number" name="economy_price" step="0.01" class="form-control" placeholder="Economy" required>
                        <input type="number" name="business_price" step="0.01" class="form-control" placeholder="Business" required>
                        <input type="number" name="first_class_price" step="0.01" class="form-control" placeholder="First" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Seats (Eco / Bus / First)</label>
                    <div class="input-group">
                        <input type="number" name="economy_seats" class="form-control" placeholder="Economy" value="80" required>
                        <input type="number" name="business_seats" class="form-control" placeholder="Business" value="15" required>
                        <input type="number" name="first_class_seats" class="form-control" placeholder="First" value="5" required>
                    </div>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" name="save" class="btn btn-primary">Save Flight</button>
                </div>
            </form>
        </div>
    </div>

    <div class="flights-table-wrapper">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>From</th>
                    <th>To</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Eco/Bus/First Price</th>
                    <th>Eco/Bus/First Seats</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($flights as $flight): ?>
                <tr>
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $flight['id'] ?>">
                        <td><input name="from" value="<?= htmlspecialchars($flight['from_location']) ?>" style="width:100px;"></td>
                        <td><input name="to" value="<?= htmlspecialchars($flight['to_location']) ?>" style="width:100px;"></td>
                        <td><input type="date" name="date" value="<?= $flight['departure_date'] ?>"></td>
                        <td><input type="time" name="time" value="<?= $flight['departure_time'] ?>"></td>
                        <td>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" name="economy_price" value="<?= $flight['economy_price'] ?>">
                                <input type="number" step="0.01" name="business_price" value="<?= $flight['business_price'] ?>">
                                <input type="number" step="0.01" name="first_class_price" value="<?= $flight['first_class_price'] ?>">
                            </div>
                        </td>
                        <td>
                            <div class="input-group input-group-sm">
                                <input type="number" name="economy_seats" value="<?= $flight['economy_seats'] ?>">
                                <input type="number" name="business_seats" value="<?= $flight['business_seats'] ?>">
                                <input type="number" name="first_class_seats" value="<?= $flight['first_class_seats'] ?>">
                            </div>
                        </td>
                        <td>
                            <select name="status" class="form-select form-select-sm">
                                <option value="active" <?= $flight['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="cancelled" <?= $flight['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button type="submit" name="save" class="btn btn-sm btn-success">Update</button>
                                <a href="?delete=<?= $flight['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete flight?')">Delete</a>
                            </div>
                        </td>
                    </form>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= ($i == $page ? 'active' : '') ?>">
                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
</div>

<script>
function toggleOther(selectId, inputId) {
    const sel = document.getElementById(selectId);
    const inp = document.getElementById(inputId);
    inp.style.display = sel.value === 'other' ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
