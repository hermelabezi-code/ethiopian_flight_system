<?php
session_start();
include 'config/db.php';
include 'includes/header.php';
include 'includes/navbar.php';

// Fetch cities from the database
$cities = $conn->query("SELECT * FROM cities")->fetchAll(PDO::FETCH_ASSOC);

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
?>

<div class="container mt-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Search Flights</h4>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <label for="from" class="form-label">From:</label>
                    <select name="from" id="from" class="form-select" required>
                        <option value="">Select Origin</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= htmlspecialchars($city['name']) ?>" <?= ($from == $city['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($city['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="to" class="form-label">To:</label>
                    <select name="to" id="to" class="form-select" required>
                        <option value="">Select Destination</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= htmlspecialchars($city['name']) ?>" <?= ($to == $city['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($city['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 text-center">
                    <button type="submit" class="btn btn-primary px-5">Search Flights</button>
                </div>
            </form>
        </div>
    </div>

    <?php
    if ($from && $to) {
        // Pagination
        $flightsPerPage = 6;
        $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
        $offset = ($page - 1) * $flightsPerPage;

        // Total count
        $stmtCount = $conn->prepare("SELECT COUNT(*) FROM flights WHERE from_location = ? AND to_location = ? AND status = 'active' AND (economy_available > 0 OR business_available > 0 OR first_class_available > 0)");
        $stmtCount->execute([$from, $to]);
        $totalFlights = $stmtCount->fetchColumn();
        $totalPages = ceil($totalFlights / $flightsPerPage);

        // Fetch flights
        $stmt = $conn->prepare("SELECT * FROM flights WHERE from_location = ? AND to_location = ? AND status = 'active' AND (economy_available > 0 OR business_available > 0 OR first_class_available > 0) LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $from);
        $stmt->bindValue(2, $to);
        $stmt->bindValue(3, $flightsPerPage, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $flights = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<div class='mt-5'>";
        if (count($flights) > 0) {
            echo "<div class='row g-4'>";
            foreach ($flights as $row) {
                ?>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><?= htmlspecialchars($row['from_location']) ?> to <?= htmlspecialchars($row['to_location']) ?></h5>
                            <div class="card-text small">
                                <strong>Date:</strong> <?= htmlspecialchars($row['departure_date']) ?><br>
                                <strong>Time:</strong> <?= htmlspecialchars($row['departure_time']) ?>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <span>Economy:</span> <strong>$<?= $row['economy_price'] ?></strong> (<?= $row['economy_available'] ?>)
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Business:</span> <strong>$<?= $row['business_price'] ?></strong> (<?= $row['business_available'] ?>)
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>First Class:</span> <strong>$<?= $row['first_class_price'] ?></strong> (<?= $row['first_class_available'] ?>)
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top-0">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <div class="dropdown">
                                    <button class="btn btn-success w-100 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        Select Class to Book
                                    </button>
                                    <ul class="dropdown-menu w-100 shadow">
                                        <li><a class="dropdown-item <?= $row['economy_available'] <= 0 ? 'disabled' : '' ?>" href="user/book.php?flight_id=<?= $row['id'] ?>&class=Economy">Economy ($<?= $row['economy_price'] ?>)</a></li>
                                        <li><a class="dropdown-item <?= $row['business_available'] <= 0 ? 'disabled' : '' ?>" href="user/book.php?flight_id=<?= $row['id'] ?>&class=Business">Business ($<?= $row['business_price'] ?>)</a></li>
                                        <li><a class="dropdown-item <?= $row['first_class_available'] <= 0 ? 'disabled' : '' ?>" href="user/book.php?flight_id=<?= $row['id'] ?>&class=First Class">First Class ($<?= $row['first_class_price'] ?>)</a></li>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <a href="auth/login.php" class="btn btn-secondary w-100">Login to Book</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php
            }
            echo "</div>";

            if ($totalPages > 1) {
                echo "<nav class='mt-4'><ul class='pagination justify-content-center'>";
                for ($i = 1; $i <= $totalPages; $i++) {
                    $active = ($i == $page) ? 'active' : '';
                    $query = http_build_query(array_merge($_GET, ['page' => $i]));
                    echo "<li class='page-item $active'><a class='page-link' href='?$query'>$i</a></li>";
                }
                echo "</ul></nav>";
            }
        } else {
            echo "<div class='alert alert-info text-center'>No available flights found for this route.</div>";
        }
        echo "</div>";
    }
    ?>
</div>

<?php include 'includes/footer.php'; ?>
