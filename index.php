<?php include 'includes/header.php'; include 'includes/navbar.php'; ?>
<style>
    body {
        background: url('plane.jpg') no-repeat center center fixed;
        background-size: cover;
        min-height: 100vh;
        margin: 0;
        padding: 0;
        font-family: 'Segoe UI', Arial, sans-serif;
    }
    .welcome-container {
        background: rgba(0, 0, 0, 0.5);
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        max-width: 800px;
        margin: 12% auto;
        padding: 50px;
        text-align: center;
        backdrop-filter: blur(8px);
    }
    .welcome-container h1 {
        color: var(--secondary-color);
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        font-weight: 800;
        margin-bottom: 30px;
        font-size: 3rem;
    }
    .btn-primary {
        padding: 15px 40px;
        font-size: 1.2rem;
        border-radius: 30px;
        box-shadow: 0 4px 15px rgba(242, 201, 76, 0.4);
    }
    .btn-primary:hover {
        background-color: #008f5a;
    }
    @media (max-width: 600px) {
        /* .welcome-container {
            padding: 24px 10px 20px 10px;
            max-width: 95vw;
        } */
        .welcome-container h1 {
            font-size: 1.3rem;
        }
        .btn-primary {
            width: 100%;
            font-size: 1rem;
        }
    }
</style>
<div class="welcome-container">
    <h1>Welcome to Ethiopian Flight Booking System</h1>
    <a href="search.php" class="btn btn-primary">Search Flights</a>
</div>
<?php include 'includes/footer.php'; ?>