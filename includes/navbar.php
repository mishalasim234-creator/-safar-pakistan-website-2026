
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<nav class="navbar">
    <div class="nav-container">

        <a href="/SafarPakistan/index.php" class="logo">
            SAFAR <span>PAKISTAN</span>
        </a>

      
<ul class="nav-links">

    <li><a href="/SafarPakistan/index.php">Home</a></li>
    <li><a href="/SafarPakistan/destinations.php">Destinations</a></li>
    <li><a href="/SafarPakistan/routes.php">Bus Routes</a></li>
    <li><a href="/SafarPakistan/about.php">About Us</a></li>
    <li><a href="/SafarPakistan/contact.php">Contact</a></li>
    <li><a href="/SafarPakistan/reviews.php">Reviews</a></li>

    <?php if (isset($_SESSION["user_id"])): ?>

        <li>
            <a href="/SafarPakistan/my-bookings.php">My Bookings</a>
        </li>

    <?php endif; ?>

</ul>


        <div class="nav-buttons">

            <?php if (isset($_SESSION["user_id"])): ?>

                <span class="welcome-user">
                    Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
                </span>

                <a href="/SafarPakistan/logout.php" class="login-btn">
                    Logout
                </a>

            <?php else: ?>

                <a href="/SafarPakistan/login.php" class="login-btn">Login</a>
                <a href="/SafarPakistan/signup.php" class="signup-btn">Sign Up</a>

            <?php endif; ?>

        </div>

    </div>
</nav>
