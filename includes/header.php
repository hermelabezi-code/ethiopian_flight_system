<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ethiopian Flight Reservation System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a2a6c; /* Midnight Blue */
            --secondary-color: #f2c94c; /* Golden Yellow */
            --accent-color: #b21f1f; /* Deep Red */
            --light-bg: #f8f9fa;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
        }
        .navbar {
            background: linear-gradient(90deg, #1a2a6c, #b21f1f) !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .btn-primary {
            background: linear-gradient(to right, #f2c94c, #f2994a);
            border: none;
            color: #1a2a6c;
            font-weight: bold;
        }
        .btn-primary:hover {
            background: linear-gradient(to right, #f2994a, #f2c94c);
            transform: translateY(-1px);
            color: #1a2a6c;
        }
        .card {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 12px;
        }
        .card-header {
            background: var(--primary-color) !important;
            color: white !important;
            border-radius: 12px 12px 0 0 !important;
        }
    </style>
</head>
<body>
