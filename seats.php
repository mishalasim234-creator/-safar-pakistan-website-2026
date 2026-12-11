
<?php
session_start();

require_once 'config/database.php';

$pageTitle = "Available Buses | SAFAR PAKISTAN";
$pageCSS = "booking.css";

// =================================
// GET ROUTE AND SCHEDULE IDs
// =================================

$route_id = isset($_GET['route_id'])
    ? (int)$_GET['route_id']
    : 0;

$schedule_id = isset($_GET['schedule_id'])
    ? (int)$_GET['schedule_id']
    : 0;

if ($route_id <= 0) {
    header("Location: routes.php");
    exit();
}


// =================================
// FETCH ROUTE INFORMATION
// =================================

$route_stmt = $conn->prepare(
    "SELECT
        departure.city_name AS departure_city,
        destination.city_name AS destination_city
     FROM routes
     JOIN cities AS departure
        ON routes.departure_city = departure.city_id
     JOIN cities AS destination
        ON routes.destination_city = destination.city_id
     WHERE routes.route_id = ?"
);

$route_stmt->bind_param("i", $route_id);
$route_stmt->execute();

$route = $route_stmt->get_result()->fetch_assoc();

if (!$route) {
    header("Location: routes.php");
    exit();
}


// =================================
// FETCH EXISTING BUS SCHEDULES
// =================================

// IMPORTANT:
// No NOW() restriction.
// All dates already stored in the database
// can be displayed.
//
// If schedule_id is provided, show only
// that particular schedule.

$sql = "SELECT
            schedules.schedule_id,
            schedules.departure_time,
            schedules.arrival_time,
            schedules.ticket_price,
            buses.bus_name,
            buses.bus_number,
            buses.bus_type,
            buses.total_seats,

            buses.total_seats - (
                SELECT COUNT(*)
                FROM booking_seats
                WHERE booking_seats.schedule_id = schedules.schedule_id
            ) AS available_seats

        FROM schedules

        JOIN buses
            ON schedules.bus_id = buses.bus_id

        WHERE schedules.route_id = ?
          AND schedules.status = 'scheduled'";


// Search for one specific schedule if schedule_id exists.

if ($schedule_id > 0) {

    $sql .= " AND schedules.schedule_id = ?";

    $sql .= " ORDER BY schedules.departure_time ASC";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $route_id,
        $schedule_id
    );

} else {

    // Otherwise display all schedules for this route.

    $sql .= " ORDER BY schedules.departure_time ASC";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "i",
        $route_id
    );
}

$stmt->execute();

$buses = $stmt->get_result();

include 'includes/header.php';
include 'includes/navbar.php';
?>


<!-- =================================
     AVAILABLE BUSES SECTION
================================= -->

<section class="my-bookings-section">

    <div class="container">

        <h1 class="section-title">
            Available Buses
        </h1>

        <p class="section-description">

            <?php echo htmlspecialchars($route['departure_city']); ?>

            →

            <?php echo htmlspecialchars($route['destination_city']); ?>

        </p>


        <!-- BUS CARDS -->

        <div class="my-bookings-grid">

            <?php if ($buses && $buses->num_rows > 0): ?>

                <?php while ($bus = $buses->fetch_assoc()): ?>

                    <div class="my-booking-card">

                        <h3>
                            <?php echo htmlspecialchars($bus['bus_name']); ?>
                        </h3>

                        <p>
                            <strong>Bus Number:</strong>
                            <?php echo htmlspecialchars($bus['bus_number']); ?>
                        </p>

                        <p>
                            <strong>Bus Type:</strong>
                            <?php echo htmlspecialchars($bus['bus_type']); ?>
                        </p>

                        <p>
                            <strong>Departure:</strong>

                            <?php echo date(
                                "d M Y, h:i A",
                                strtotime($bus['departure_time'])
                            ); ?>
                        </p>

                        <p>
                            <strong>Arrival:</strong>

                            <?php echo date(
                                "d M Y, h:i A",
                                strtotime($bus['arrival_time'])
                            ); ?>
                        </p>

                        <p>
                            <strong>Ticket Price:</strong>

                            Rs. <?php echo number_format($bus['ticket_price']); ?>
                        </p>

                        <p>
                            <strong>Available Seats:</strong>

                            <?php echo (int)$bus['available_seats']; ?>
                        </p>


                        <?php if ($bus['available_seats'] > 0): ?>

                            <a
                                href="booking.php?schedule_id=<?php echo (int)$bus['schedule_id']; ?>"
                                class="btn"
                            >
                                Select Seats
                            </a>

                        <?php else: ?>

                            <p>
                                <strong>Fully Booked</strong>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endwhile; ?>


            <?php else: ?>

                <div class="no-results">

                    <h3>No Bus Schedules Found!</h3>

                    <p>
                        No bus schedule has been added to the database
                        for this route.
                    </p>

                </div>

            <?php endif; ?>

        </div>


        <br>

        <a href="routes.php" class="btn">
            Back to Routes
        </a>

    </div>

</section>


<?php
$stmt->close();
$route_stmt->close();

include 'includes/footer.php';
?>
