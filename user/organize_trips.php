<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Create trip
if (isset($_POST['create_trip'])) {
    $tripName = $_POST['trip_name'];
    $stmt = $conn->prepare("INSERT INTO trips (user_id, name) VALUES (?, ?)");
    $stmt->execute([$userId, $tripName]);
    $_SESSION['success'] = "Trip '$tripName' created successfully!";
}

// Add flight to trip
if (isset($_POST['add_to_trip'])) {
    $tripId = $_POST['trip_id'];
    $flightId = $_POST['flight_id'];

    $check = $conn->prepare("SELECT * FROM trip_flights WHERE trip_id = ? AND flight_id = ?");
    $check->execute([$tripId, $flightId]);

    if ($check->rowCount() == 0) {
        $stmt = $conn->prepare("INSERT INTO trip_flights (trip_id, flight_id) VALUES (?, ?)");
        $stmt->execute([$tripId, $flightId]);
        $_SESSION['success'] = "Flight added to trip!";
    } else {
        $_SESSION['error'] = "Flight already in this trip.";
    }
}

// Delete trip
if (isset($_GET['delete_trip'])) {
    $tripId = $_GET['delete_trip'];
    $stmt = $conn->prepare("DELETE FROM trips WHERE id = ? AND user_id = ?");
    $stmt->execute([$tripId, $userId]);
    $_SESSION['success'] = "Trip deleted.";
    header("Location: organize_trips.php");
    exit();
}

// Remove a flight from a trip
if (isset($_GET['remove_flight'])) {
    $tfId = $_GET['remove_flight'];
    // Security check: ensure the flight belongs to a trip owned by the user
    $stmt = $conn->prepare("DELETE tf FROM trip_flights tf JOIN trips t ON tf.trip_id = t.id WHERE tf.id = ? AND t.user_id = ?");
    $stmt->execute([$tfId, $userId]);
    $_SESSION['success'] = "Flight removed from trip.";
    header("Location: organize_trips.php");
    exit();
}

// Fetch user trips with flights
$stmt = $conn->prepare("SELECT * FROM trips WHERE user_id = ?");
$stmt->execute([$userId]);
$userTrips = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user's booked flights to add to trips
$stmt = $conn->prepare("
    SELECT b.flight_id, f.from_location, f.to_location, f.departure_date 
    FROM bookings b 
    JOIN flights f ON b.flight_id = f.id 
    WHERE b.user_id = ?
");
$stmt->execute([$userId]);
$bookedFlights = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-5">
    <h2>Organize Your Trips</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="row">
        <!-- Create Trip Section -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">Create New Trip</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Trip Name</label>
                            <input type="text" name="trip_name" class="form-control" placeholder="e.g. Summer Vacation" required>
                        </div>
                        <button type="submit" name="create_trip" class="btn btn-primary w-100">Create Trip</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">Add Flight to Trip</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Select Trip</label>
                            <select name="trip_id" class="form-select" required>
                                <?php foreach ($userTrips as $trip): ?>
                                    <option value="<?= $trip['id'] ?>"><?= htmlspecialchars($trip['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Flight</label>
                            <select name="flight_id" class="form-select" required>
                                <?php foreach ($bookedFlights as $f): ?>
                                    <option value="<?= $f['flight_id'] ?>">
                                        <?= htmlspecialchars($f['from_location']) ?> to <?= htmlspecialchars($f['to_location']) ?> (<?= $f['departure_date'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="add_to_trip" class="btn btn-success w-100">Add to Trip</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Trips Display Section -->
        <div class="col-md-8">
            <?php if (count($userTrips) > 0): ?>
                <?php foreach ($userTrips as $trip): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><?= htmlspecialchars($trip['name']) ?></h5>
                            <a href="?delete_trip=<?= $trip['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this trip?')">Delete Trip</a>
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $conn->prepare("
                                SELECT tf.id AS tf_id, f.from_location, f.to_location, f.departure_date, f.departure_time 
                                FROM trip_flights tf 
                                JOIN flights f ON tf.flight_id = f.id 
                                WHERE tf.trip_id = ?
                            ");
                            $stmt->execute([$trip['id']]);
                            $tripFlights = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>

                            <?php if (count($tripFlights) > 0): ?>
                                <ul class="list-group">
                                    <?php foreach ($tripFlights as $tf): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span>
                                                <strong><?= htmlspecialchars($tf['from_location']) ?> to <?= htmlspecialchars($tf['to_location']) ?></strong><br>
                                                <small class="text-muted"><?= $tf['departure_date'] ?> at <?= $tf['departure_time'] ?></small>
                                            </span>
                                            <a href="?remove_flight=<?= $tf['tf_id'] ?>" class="btn btn-sm btn-outline-danger">Remove</a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted mb-0">No flights added to this trip yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">You haven't created any trips yet.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
