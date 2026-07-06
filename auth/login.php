<?php
include '../config/db.php';
include '../includes/header.php';
include '../includes/navbar.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        
        $redirect = 'user/dashboard.php';
        if ($user['role'] === 'admin') $redirect = 'admin/dashboard.php';
        if ($user['role'] === 'staff') $redirect = 'staff/dashboard.php';
        
        header("Location: ../" . $redirect);
        exit();
    } else {
        $error = "Invalid login credentials.";
    }
}
?>

<div class="container mt-5">
    <div class="card shadow-sm mx-auto" style="max-width: 420px;">
        <div class="card-header bg-primary text-white text-center">
            <h3 class="mb-0">Sign In</h3>
        </div>
        <div class="card-body p-4">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email" required autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required autocomplete="new-password">
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">Login</button>
                </div>
            </form>
        </div>
        <div class="card-footer text-center py-3">
            <span>Don't have an account? <a href="register.php">Register here</a></span>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
