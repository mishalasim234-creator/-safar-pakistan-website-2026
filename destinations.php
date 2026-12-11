
<?php
require_once 'config/database.php';

$pageTitle = "Destinations | SAFAR PAKISTAN";
$pageCSS = "destinations.css";

include 'includes/header.php';
include 'includes/navbar.php';

$cities = $conn->query(
    "SELECT city_name, description
     FROM cities
     ORDER BY city_name ASC"
);
?>

<!-- DESTINATIONS HERO -->

<section class="destinations-hero">

    <h1>Explore Pakistan</h1>

    <p>
        Discover breathtaking mountains, beautiful valleys
        and historic cities across Pakistan.
    </p>

</section>


<!-- ALL DESTINATIONS -->

<section class="all-destinations">

    <h2 class="section-title">
        Discover Our Destinations
    </h2>

    <p class="section-description">
        Choose your favourite destination and start planning
        your next journey.
    </p>

    <div class="all-destinations-grid">

        <?php if ($cities && $cities->num_rows > 0): ?>

            <?php while ($city = $cities->fetch_assoc()): ?>

                <div class="destination-box">

                    <img
                        src="assets/images/destinations/<?php echo strtolower(trim($city['city_name'])); ?>.jpg"
                        alt="<?php echo htmlspecialchars($city['city_name']); ?>"
                    >

                    <div class="destination-info">

                        <h3>
                            <?php echo htmlspecialchars($city['city_name']); ?>
                        </h3>

                        <p>
                            <?php echo htmlspecialchars($city['description']); ?>
                        </p>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No destinations available.</p>

        <?php endif; ?>

    </div>

</section>


<!-- BOOKING CALL TO ACTION -->

<section class="destinations-cta">

    <h2>Your Next Journey Starts Here!</h2>

    <p>
        Explore Pakistan and find your next bus journey.
    </p>

    <a href="routes.php" class="btn">
        Explore Bus Routes
    </a>

</section>


<!-- EXPLORE PAKISTAN THROUGH VIDEOS -->

<section class="destination-videos">

    <div class="container">

        <div class="video-heading">
            <h2>Explore Pakistan Through Videos</h2>
            <p>
                Discover the beauty, culture and charm of Pakistan's
                amazing destinations.
            </p>
        </div>

        <div class="video-grid">

            <!-- Murree -->
            <div class="video-card">
                <div class="video-frame">
                    <iframe
                        src="https://www.youtube-nocookie.com/embed/botMoE7cn5s"
                        title="Explore Murree"
                        allowfullscreen
                        loading="lazy">
                    </iframe>
                </div>
                <div class="video-info">
                    <h3>Discover Murree</h3>
                    <p>Explore the beautiful hills and scenic views of Murree.</p>
                </div>
            </div>

            <!-- Faisalabad -->
            <div class="video-card">
                <div class="video-frame">
                    <iframe
                        src="https://www.youtube-nocookie.com/embed/1OaPJlizu0A"
                        title="Explore Faisalabad"
                        allowfullscreen
                        loading="lazy">
                    </iframe>
                </div>
                <div class="video-info">
                    <h3>Discover Faisalabad</h3>
                    <p>Experience the culture and city life of Faisalabad.</p>
                </div>
            </div>

            <!-- Peshawar -->
            <div class="video-card">
                <div class="video-frame">
                    <iframe
                        src="https://www.youtube-nocookie.com/embed/B0W5D_YsLqQ"
                        title="Explore Peshawar"
                        allowfullscreen
                        loading="lazy">
                    </iframe>
                </div>
                <div class="video-info">
                    <h3>Discover Peshawar</h3>
                    <p>Explore the historic beauty and culture of Peshawar.</p>
                </div>
            </div>

        </div>

    </div>

</section>

<?php include 'includes/footer.php'; ?>
