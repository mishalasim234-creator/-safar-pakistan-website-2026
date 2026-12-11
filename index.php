
<?php
require_once 'config/database.php';

$pageTitle = "Home | SAFAR PAKISTAN";
$pageCSS = "home.css";

include 'includes/header.php';
include 'includes/navbar.php';

// Fetch cities from database
$cities = $conn->query(
    "SELECT city_id, city_name, description
     FROM cities
     ORDER BY city_name ASC
     LIMIT 8"
);
?>

<!-- =================================
     HERO SECTION WITH BUS IMAGE
================================= -->

<section class="hero">

    <div class="hero-content">

        <span class="hero-tag">
            EXPLORE THE BEAUTY OF PAKISTAN
        </span>

        <h1>
            Your Journey.<br>
            Your <span>Pakistan.</span>
        </h1>

        <p>
            Discover breathtaking destinations, book comfortable
            bus journeys and explore Pakistan with confidence.
            Your next adventure starts here!
        </p>

        <a href="destinations.php" class="btn">
            Explore Destinations
        </a>

    </div>

    <div class="hero-image">

        <img
            src="assets/images/banners/hero-bus.jpg"
            alt="SAFAR PAKISTAN Luxury Bus"
        >

    </div>

</section>


<!-- =================================
     WELCOME SECTION
================================= -->

<section class="welcome-section">

    <div class="welcome-container">

        <div class="welcome-label">
            <span class="welcome-line"></span>
            WELCOME TO SAFAR PAKISTAN
            <span class="welcome-line"></span>
        </div>

        <h2>
            Discover Pakistan,
            <span>One Journey at a Time.</span>
        </h2>

        <p class="welcome-intro">
            Every destination has a story, every road leads
            to a new experience, and every journey creates
            unforgettable memories.
        </p>

        <div class="welcome-divider"></div>

        <div class="welcome-text">

            <p>
                Pakistan is a land of incredible natural beauty,
                rich history and diverse cultures. From the
                breathtaking mountains of the north to the
                vibrant streets of its historic cities, there is
                always something wonderful waiting to be explored.
            </p>

            <p>
                SAFAR PAKISTAN brings your travel experience
                together in one convenient platform. Explore
                destinations, discover available bus routes,
                choose your preferred seats and book your journey
                with ease.
            </p>

            <p>
                Whether you are planning a family trip, travelling
                for adventure or visiting your favourite city,
                we are here to make every journey comfortable,
                convenient and memorable.
            </p>

        </div>

        <div class="welcome-bottom">
            YOUR JOURNEY. YOUR PAKISTAN.
        </div>

    </div>

</section>


<!-- =================================
     POPULAR DESTINATIONS
================================= -->

<section class="destinations-section">

    <h2 class="section-title">
        Explore Popular Destinations
    </h2>

    <p class="section-description">
        From peaceful valleys to historic cities,
        discover the amazing beauty of Pakistan.
    </p>

    <div class="destination-grid">

        <?php if ($cities && $cities->num_rows > 0): ?>

            <?php while ($city = $cities->fetch_assoc()): ?>

                <div class="destination-card">

                    <img
                        src="assets/images/destinations/<?php echo rawurlencode(strtolower(trim($city['city_name']))); ?>.jpg"
                        alt="<?php echo htmlspecialchars($city['city_name']); ?>"
                        class="destination-image"
                    >

                    <h3>
                        <?php echo htmlspecialchars($city['city_name']); ?>
                    </h3>

                    <p>
                        <?php echo htmlspecialchars($city['description']); ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No destinations available right now.</p>

        <?php endif; ?>

    </div>

</section>


<!-- =================================
     WHY CHOOSE US
================================= -->

<section class="why-section">

    <h2 class="section-title">
        Why Choose SAFAR PAKISTAN?
    </h2>

    <p class="section-description">
        We make your travel experience simple,
        comfortable and convenient.
    </p>

    <div class="features-grid">

        <div class="feature-card">

            <div class="feature-icon">🚌</div>

            <h3>Comfortable Travel</h3>

            <p>
                Enjoy convenient journeys with different
                bus classes and seating options.
            </p>

        </div>

        <div class="feature-card">

            <div class="feature-icon">🎫</div>

            <h3>Easy Online Booking</h3>

            <p>
                Search routes, select seats and book
                your tickets through our website.
            </p>

        </div>

        <div class="feature-card">

            <div class="feature-icon">🏔️</div>

            <h3>Explore Pakistan</h3>

            <p>
                Discover beautiful destinations
                across different regions of Pakistan.
            </p>

        </div>

    </div>

</section>


<!-- =================================
     CALL TO ACTION
================================= -->

<section class="cta-section">

    <h2>Ready for Your Next Adventure?</h2>

    <p>
        Start exploring Pakistan and plan your next journey today.
    </p>

    <a href="routes.php" class="btn">
        Book Your Journey
    </a>

</section>


<?php
include 'includes/footer.php';
?>
