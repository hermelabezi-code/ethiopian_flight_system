<?php
session_start();
require_once '../config/db.php';

// Auto-fix: Ensure legacy 'price' column doesn't block inserts if it still exists
try {
    $conn->exec("ALTER TABLE flights MODIFY COLUMN price DECIMAL(10,2) DEFAULT 0.00");
    $conn->exec("ALTER TABLE flights_template MODIFY COLUMN price DECIMAL(10,2) DEFAULT 0.00");
    $conn->exec("ALTER TABLE flights_template MODIFY COLUMN total_seats INT DEFAULT 100");
} catch (Exception $e) {
    // Ignore error if columns don't exist
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$message = "";
$type = "info";

// Handle Template Deletion
if (isset($_GET['delete_tpl'])) {
    $stmt = $conn->prepare("DELETE FROM flights_template WHERE id = ?");
    $stmt->execute([$_GET['delete_tpl']]);
    $message = "Template deleted successfully.";
    $type = "success";
}

// Handle Adding New Template
if (isset($_POST['add_template'])) {
    try {
        $days = implode(',', $_POST['days']);
        $stmt = $conn->prepare("INSERT INTO flights_template (from_location, to_location, departure_time, economy_price, business_price, first_class_price, economy_seats, business_seats, first_class_seats, days_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['from'], $_POST['to'], $_POST['time'],
            $_POST['economy_price'], $_POST['business_price'], $_POST['first_class_price'],
            $_POST['economy_seats'], $_POST['business_seats'], $_POST['first_class_seats'],
            $days
        ]);
        $message = "New flight template added!";
        $type = "success";
    } catch (PDOException $e) {
        $message = "Error adding template: " . $e->getMessage();
        $type = "danger";
    }
}

if (isset($_POST['generate'])) {
    $daysToGenerate = 7;
    $today = new DateTime();
    $generatedCount = 0;

    try {
        $templates = $conn->query("SELECT * FROM flights_template")->fetchAll(PDO::FETCH_ASSOC);
        
        for ($i = 0; $i < $daysToGenerate; $i++) {
            $date = clone $today;
            $date->modify("+$i day");
            $dayName = $date->format('D');

            foreach ($templates as $tpl) {
                $days = explode(',', $tpl['days_available']);
                if (in_array($dayName, $days)) {
                    $check = $conn->prepare("SELECT id FROM flights WHERE from_location = ? AND to_location = ? AND departure_date = ? AND departure_time = ?");
                    $check->execute([$tpl['from_location'], $tpl['to_location'], $date->format('Y-m-d'), $tpl['departure_time']]);

                    if ($check->rowCount() == 0) {
                        $stmt = $conn->prepare("INSERT INTO flights (from_location, to_location, departure_date, departure_time, economy_price, business_price, first_class_price, economy_seats, business_seats, first_class_seats, economy_available, business_available, first_class_available, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
                        $stmt->execute([
                            $tpl['from_location'],
                            $tpl['to_location'],
                            $date->format('Y-m-d'),
                            $tpl['departure_time'],
                            $tpl['economy_price'],
                            $tpl['business_price'],
                            $tpl['first_class_price'],
                            $tpl['economy_seats'],
                            $tpl['business_seats'],
                            $tpl['first_class_seats'],
                            $tpl['economy_seats'],
                            $tpl['business_seats'],
                            $tpl['first_class_seats']
                        ]);
                        $generatedCount++;
                    }
                }
            }
        }
        $message = "Successfully generated $generatedCount new flights for the next $daysToGenerate days.";
        $type = "success";
    } catch (PDOException $e) {
        $message = "Error generating flights: " . $e->getMessage();
        $type = "danger";
    }
}

include '../includes/header.php';
include '../includes/navbar.php';

// Fetch current templates
$templates = $conn->query("SELECT * FROM flights_template ORDER BY from_location")->fetchAll(PDO::FETCH_ASSOC);
$cities = $conn->query("SELECT name FROM cities ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container mt-5 mb-5">
    <div class="row">
        <!-- Flight Generation Card -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Run Generator</h4>
                </div>
                <div class="card-body text-center p-4">
                    <?php if ($message && isset($_POST['generate'])): ?>
                        <div class="alert alert-<?= $type ?>"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>
                    
                    <p class="text-muted">Generate flights for the next 7 days based on the templates defined on the right.</p>
                    <form method="POST">
                        <button type="submit" name="generate" class="btn btn-primary btn-lg w-100">Generate Flights Now</button>
                    </form>
                    <div class="mt-3">
                        <a href="dashboard.php" class="btn btn-outline-secondary w-100">Back to Dashboard</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Template Card -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h4 class="mb-0">Add New Flight Template</h4>
                </div>
                <div class="card-body">
                    <?php if ($message && isset($_POST['add_template'])): ?>
                        <div class="alert alert-<?= $type ?>"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>
                    <form method="POST" class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">From</label>
                            <select name="from" class="form-select" required>
                                <?php foreach($cities as $c) echo "<option value='$c'>$c</option>"; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">To</label>
                            <select name="to" class="form-select" required>
                                <?php foreach($cities as $c) echo "<option value='$c'>$c</option>"; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Departure Time</label>
                            <input type="time" name="time" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Days Available</label><br>
                            <?php 
                            $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                            foreach($days as $d): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="days[]" value="<?= $d ?>" id="day<?= $d ?>" checked>
                                    <label class="form-check-label" for="day<?= $d ?>"><?= $d ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Economy Price ($) / Seats</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" name="economy_price" class="form-control" placeholder="Price" required>
                                <input type="number" name="economy_seats" class="form-control" value="80" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Business Price ($) / Seats</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" name="business_price" class="form-control" placeholder="Price" required>
                                <input type="number" name="business_seats" class="form-control" value="15" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">First Price ($) / Seats</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" name="first_class_price" class="form-control" placeholder="Price" required>
                                <input type="number" name="first_class_seats" class="form-control" value="5" required>
                            </div>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" name="add_template" class="btn btn-success">Add Template</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Templates List -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-secondary text-white">
            <h4 class="mb-0">Existing Templates</h4>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Time</th>
                        <th>Days</th>
                        <th>Pricing (E/B/F)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $tpl): ?>
                        <tr>
                            <td><strong><?= $tpl['from_location'] ?></strong> → <strong><?= $tpl['to_location'] ?></strong></td>
                            <td><?= $tpl['departure_time'] ?></td>
                            <td><small><?= $tpl['days_available'] ?></small></td>
                            <td>$<?= $tpl['economy_price'] ?> / $<?= $tpl['business_price'] ?> / $<?= $tpl['first_class_price'] ?></td>
                            <td>
                                <a href="?delete_tpl=<?= $tpl['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this template?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($templates)): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">No templates defined. Add one above to start generating flights.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
