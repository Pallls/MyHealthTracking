<?php
session_start();

// Redirect to login page if the user is not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MyHealthTracker</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Navigation Bar -->
    <div class="top-bar">
    <a href="logout.php" class="logout-btn">Logout</a>
    </div>

    <!-- Dashboard Content -->
    <div class="container dashboard-container">
        <h1 class="dashboard-header">Welcome to MyHealthTracker</h1>
        
        <!-- Cards Section -->
        <div class="row justify-content-center">
            <!-- CRUD Management Component -->
            <div class="col-md-12 mb-4">
                <a href="food_intake_crud.php" class="card dashboard-card blue-card">
                    <img src="assets/3.png" alt="Food Intake CRUD" class="card-image">
                    <h5 class="card-title">🍽️ Food Intake Management</h5>
                </a>
            </div>

            <!-- Service/API Integration Component -->
            <div class="col-md-6 mb-4">
                <a href="nutritionix.html" class="card dashboard-card yellow-card">
                    <img src="assets/3.png" alt="API Integration" class="card-image">
                    <h5 class="card-title">📡 Nutrition API Service</h5>
                </a>
            </div>

            <!-- Activity Tracker -->
            <div class="col-md-6 mb-4">
                <a href="activity_tracker.php" class="card dashboard-card yellow-card">
                    <img src="assets/4.png" alt="Activity Tracker" class="card-image">
                    <h5 class="card-title">Activity Tracker</h5>
                </a>
            </div>

            <!-- Health Analytics & Recommendations (Proposed Component) -->
            <div class="col-md-12 mb-4">
                <a href="health_analytics.php" class="card dashboard-card blue-card">
                    <img src="assets/analytics.png" alt="Health Analytics" class="card-image">
                    <h5 class="card-title">🏥 Health Analytics & Recommendations</h5>
                </a>
            </div>

        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
</body>
</html>