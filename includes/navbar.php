<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Detect base path to handle different directory levels
$base_path = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false || strpos($_SERVER['PHP_SELF'], '/user/') !== false || strpos($_SERVER['PHP_SELF'], '/auth/') !== false || strpos($_SERVER['PHP_SELF'], '/staff/') !== false) ? '../' : '';
?>
<nav class="navbar navbar-expand-lg navbar-dark">
  <style>
    .nav-link { 
      font-weight: bold !important; 
      color: white !important; 
      transition: all 0.3s;
    }
    .navbar-brand { 
      font-weight: bold !important; 
      color: var(--secondary-color) !important; 
      font-size: 1.5rem;
    }
    .nav-link:hover {
      color: var(--secondary-color) !important;
      transform: scale(1.05);
    }
  </style>
  <div class="container">
    <a class="navbar-brand" href="<?= $base_path ?>index.php">Ethiopian Flight</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="<?= $base_path ?>index.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= $base_path ?>search.php">Search Flights</a>
        </li>
        <?php if (isset($_SESSION['user_id'])): ?>
          <?php if ($_SESSION['role'] === 'admin'): ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_path ?>admin/manage_flights.php">Manage Flights</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_path ?>admin/dashboard.php">Admin Dashboard</a>
            </li>
          <?php elseif ($_SESSION['role'] === 'staff'): ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_path ?>staff/dashboard.php">Staff Dashboard</a>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_path ?>user/dashboard.php">My Bookings</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_path ?>user/checkin.php">Check-In</a>
            </li>
          <?php endif; ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= $base_path ?>auth/logout.php">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= $base_path ?>auth/login.php">Login</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?= $base_path ?>auth/register.php">Register</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
