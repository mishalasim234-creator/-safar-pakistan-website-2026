
<?php
session_start();

require_once '../config/database.php';

// Only administrators can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

$pageTitle = "Admin Dashboard | SAFAR PAKISTAN";

// Count registered users
$users = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
)->fetch_assoc()["total"];

// Count buses
$buses = $conn->query(
    "SELECT COUNT(*) AS total FROM buses"
)->fetch_assoc()["total"];

// Count routes
$routes = $conn->query(
    "SELECT COUNT(*) AS total FROM routes"
)->fetch_assoc()["total"];

// Count bookings
$bookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bookings"
)->fetch_assoc()["total"];

// Count confirmed bookings
$confirmed = $conn->query(
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE booking_status = 'confirmed'"
)->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet" href="/SafarPakistan/assets/css/global.css">
    <link rel="stylesheet" href="/SafarPakistan/assets/css/admin.css">
</head>

<body>

<nav class="navbar">
    <div class="nav-container">

        <a href="/SafarPakistan/index.php" class="logo">
            SAFAR <span>PAKISTAN</span>
        </a>

        <div class="nav-buttons">
            <span class="welcome-user">
                Admin: <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </span>

            <a href="/SafarPakistan/logout.php" class="login-btn">
                Logout
            </a>
        </div>

    </div>
</nav>

<section class="admin-dashboard">

    <div class="admin-heading">
        <h1>Admin Dashboard</h1>
        <p>Manage your SAFAR PAKISTAN travel system.</p>
    </div>

    <div class="admin-stats">

        <div class="admin-card">
            <h3>Registered Users</h3>
            <p><?php echo (int)$users; ?></p>
        </div>

        <div class="admin-card">
            <h3>Total Buses</h3>
            <p><?php echo (int)$buses; ?></p>
        </div>

        <div class="admin-card">
            <h3>Total Routes</h3>
            <p><?php echo (int)$routes; ?></p>
        </div>

        <div class="admin-card">
            <h3>Total Bookings</h3>
            <p><?php echo (int)$bookings; ?></p>
        </div>

        <div class="admin-card">
            <h3>Confirmed Bookings</h3>
            <p><?php echo (int)$confirmed; ?></p>
        </div>

    </div>

    <div class="admin-actions">

        <h2>Management</h2>

        <a href="buses.php">Manage Buses</a>

        <a href="routes.php">Manage Routes</a>

        <a href="bookings.php">Manage Bookings</a>

    </div>

</section>

</body>
</html>
