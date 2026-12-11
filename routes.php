
<?php
require_once 'config/database.php';

$pageTitle = "Bus Routes | SAFAR PAKISTAN";
$pageCSS = "routes.css";

// =====================================
// SEARCH SETTINGS
// =====================================

$searchPerformed = isset($_GET['from'], $_GET['to']);
$showAll = isset($_GET['show_all']) && $_GET['show_all'] == '1';

$from = isset($_GET['from']) ? (int)$_GET['from'] : 0;
$to = isset($_GET['to']) ? (int)$_GET['to'] : 0;

$travelDate = isset($_GET['travel_date'])
    ? trim($_GET['travel_date'])
    : "";

$error = "";
$dates = [];
$buses = null;
$routes = null;

$dateSelected = false;

// Validate date format
$validDate = (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate) &&
    checkdate(
        (int)substr($travelDate, 5, 2),
        (int)substr($travelDate, 8, 2),
        (int)substr($travelDate, 0, 4)
    )
);

// =====================================
// COMMON BUS QUERY
// =====================================

$busQuery = "
    SELECT
        s.schedule_id,
        r.route_id,
        departure.city_name AS departure_city,
        destination.city_name AS destination_city,
        r.distance_km,
        r.duration,
        b.bus_name,
        b.bus_number,
        b.bus_type,
        s.departure_time,
        s.arrival_time,
        s.ticket_price,

        b.total_seats - (
            SELECT COUNT(*)
            FROM booking_seats bs
            WHERE bs.schedule_id = s.schedule_id
        ) AS available_seats

    FROM schedules s

    JOIN routes r ON s.route_id = r.route_id
    JOIN buses b ON s.bus_id = b.bus_id
    JOIN cities departure ON r.departure_city = departure.city_id
    JOIN cities destination ON r.destination_city = destination.city_id
";

// =====================================
// 1. SEARCH BY ROUTE AND DISPLAY DATES
// =====================================

if ($searchPerformed) {

    if ($from <= 0 || $to <= 0 || $from == $to) {

        $error = "Please select two different valid cities.";

    } else {

        // Get available travel dates for selected route

        $dateSQL = "
            SELECT DISTINCT
                DATE(s.departure_time) AS travel_date

            FROM schedules s

            JOIN routes r ON s.route_id = r.route_id
            JOIN buses b ON s.bus_id = b.bus_id

            WHERE r.departure_city = ?
              AND r.destination_city = ?
              AND s.status = 'scheduled'

              AND (
                  b.total_seats - (
                      SELECT COUNT(*)
                      FROM booking_seats bs
                      WHERE bs.schedule_id = s.schedule_id
                  )
              ) > 0

            ORDER BY travel_date ASC
        ";

        $dateStmt = $conn->prepare($dateSQL);

        if ($dateStmt) {

            $dateStmt->bind_param("ii", $from, $to);
            $dateStmt->execute();

            $dateResult = $dateStmt->get_result();

            while ($row = $dateResult->fetch_assoc()) {
                $dates[] = $row['travel_date'];
            }

            $dateStmt->close();

        } else {

            $error = "Unable to load available travel dates.";
        }

        // Load buses after customer selects a date

        if (!$error && $travelDate !== "") {

            if (!$validDate) {

                $error = "Please select a valid travel date.";

            } else {

                $dateSelected = true;

                $sql = $busQuery . "
                    WHERE r.departure_city = ?
                      AND r.destination_city = ?
                      AND DATE(s.departure_time) = ?
                      AND s.status = 'scheduled'

                    HAVING available_seats > 0

                    ORDER BY s.departure_time ASC
                ";

                $stmt = $conn->prepare($sql);

                if ($stmt) {

                    $stmt->bind_param(
                        "iis",
                        $from,
                        $to,
                        $travelDate
                    );

                    $stmt->execute();
                    $buses = $stmt->get_result();

                } else {

                    $error = "Unable to search buses. Please try again.";
                }
            }
        }
    }
}

// =====================================
// 2. SHOW ALL AVAILABLE BUSES
// =====================================

elseif ($showAll) {

    $sql = $busQuery . "
        WHERE s.status = 'scheduled'

        HAVING available_seats > 0

        ORDER BY s.departure_time ASC
    ";

    $buses = $conn->query($sql);
}

// =====================================
// 3. DISPLAY ALL ROUTES
// =====================================

else {

    $sql = "
        SELECT
            r.route_id,

            r.departure_city AS departure_city_id,
            r.destination_city AS destination_city_id,

            departure.city_name AS departure_city,
            destination.city_name AS destination_city,

            r.distance_km,
            r.duration

        FROM routes r

        JOIN cities departure
            ON r.departure_city = departure.city_id

        JOIN cities destination
            ON r.destination_city = destination.city_id

        ORDER BY departure.city_name ASC
    ";

    $routes = $conn->query($sql);
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- =====================================
     HERO SECTION
===================================== -->

<section class="routes-hero">

    <h1>Our Bus Routes</h1>

    <p>
        Explore available travel routes across Pakistan
        with SAFAR PAKISTAN.
    </p>

</section>

<!-- =====================================
     ROUTES SECTION
===================================== -->

<section class="routes-section">

    <div class="container">

        <?php if ($searchPerformed): ?>

            <h2>Available Travel Dates</h2>

            <?php if ($error): ?>

                <div class="no-results">

                    <h3>Invalid Search!</h3>

                    <p>
                        <?php echo htmlspecialchars($error); ?>
                    </p>

                    <a href="index.php" class="btn">
                        Search Again
                    </a>

                </div>

            <?php elseif (count($dates) > 0): ?>

                <!-- AVAILABLE DATE SELECTOR -->

                <div class="date-selection-box">

                    <h3>Select Your Travel Date</h3>

                    <p>
                        Choose a date to see the buses available
                        for your selected route.
                    </p>

                    <div class="available-dates">

                        <?php foreach ($dates as $date): ?>

                            <a
                                href="routes.php?from=<?php echo $from; ?>&to=<?php echo $to; ?>&travel_date=<?php echo urlencode($date); ?>"
                                class="date-option <?php echo ($travelDate === $date) ? 'active' : ''; ?>"
                            >

                                <span>
                                    <?php echo date("d", strtotime($date)); ?>
                                </span>

                                <strong>
                                    <?php echo date("M Y", strtotime($date)); ?>
                                </strong>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </div>

                <!-- BEFORE DATE SELECTION -->

                <?php if (!$dateSelected): ?>

                    <div class="no-results">

                        <h3>Choose a Travel Date</h3>

                        <p>
                            Select one of the dates above to see
                            the buses available on that day.
                        </p>

                    </div>

                <!-- BUS RESULTS -->

                <?php elseif ($buses && $buses->num_rows > 0): ?>

                    <h2 class="bus-results-heading">

                        Available Buses for
                        <?php echo date("d F Y", strtotime($travelDate)); ?>

                    </h2>

                    <div class="routes-grid">

                        <?php while ($bus = $buses->fetch_assoc()): ?>

                            <div class="route-card">

                                <h3>

                                    <?php echo htmlspecialchars($bus['departure_city']); ?>

                                    <span>→</span>

                                    <?php echo htmlspecialchars($bus['destination_city']); ?>

                                </h3>

                                <div class="route-details">

                                    <p>
                                        <strong>Bus Name:</strong>
                                        <?php echo htmlspecialchars($bus['bus_name']); ?>
                                    </p>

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
                                        <?php echo date("d M Y, h:i A", strtotime($bus['departure_time'])); ?>
                                    </p>

                                    <p>
                                        <strong>Arrival:</strong>
                                        <?php echo date("d M Y, h:i A", strtotime($bus['arrival_time'])); ?>
                                    </p>

                                    <p>
                                        <strong>Distance:</strong>
                                        <?php echo htmlspecialchars($bus['distance_km']); ?> km
                                    </p>

                                    <p>
                                        <strong>Duration:</strong>
                                        <?php echo htmlspecialchars($bus['duration']); ?>
                                    </p>

                                    <p>
                                        <strong>Ticket Price:</strong>
                                        Rs. <?php echo number_format($bus['ticket_price']); ?>
                                    </p>

                                    <p>
                                        <strong>Available Seats:</strong>
                                        <?php echo (int)$bus['available_seats']; ?>
                                    </p>

                                </div>

                                <a
                                    href="seats.php?route_id=<?php echo (int)$bus['route_id']; ?>&schedule_id=<?php echo (int)$bus['schedule_id']; ?>"
                                    class="btn"
                                >
                                    Select Seats
                                </a>

                            </div>

                        <?php endwhile; ?>

                    </div>

                <!-- NO BUS RESULTS -->

                <?php else: ?>

                    <div class="no-results">

                        <h3>No Buses Available!</h3>

                        <p>
                            No buses with available seats were found
                            for <?php echo date("d F Y", strtotime($travelDate)); ?>.
                        </p>

                    </div>

                <?php endif; ?>

            <?php else: ?>

                <div class="no-results">

                    <h3>No Available Dates!</h3>

                    <p>
                        There are currently no bus schedules with
                        available seats for this route.
                    </p>

                </div>

            <?php endif; ?>

            <div class="no-results-buttons">

                <a href="index.php" class="btn">
                    Search Again
                </a>

            </div>

        <!-- =====================================
             SHOW ALL AVAILABLE BUSES
        ====================================== -->

        <?php elseif ($showAll): ?>

            <h2>All Available Buses</h2>

            <?php if ($buses && $buses->num_rows > 0): ?>

                <div class="routes-grid">

                    <?php while ($bus = $buses->fetch_assoc()): ?>

                        <div class="route-card">

                            <h3>
                                <?php echo htmlspecialchars($bus['departure_city']); ?>
                                <span>→</span>
                                <?php echo htmlspecialchars($bus['destination_city']); ?>
                            </h3>

                            <div class="route-details">

                                <p>
                                    <strong>Bus Name:</strong>
                                    <?php echo htmlspecialchars($bus['bus_name']); ?>
                                </p>

                                <p>
                                    <strong>Bus Number:</strong>
                                    <?php echo htmlspecialchars($bus['bus_number']); ?>
                                </p>

                                <p>
                                    <strong>Departure:</strong>
                                    <?php echo date("d M Y, h:i A", strtotime($bus['departure_time'])); ?>
                                </p>

                                <p>
                                    <strong>Arrival:</strong>
                                    <?php echo date("d M Y, h:i A", strtotime($bus['arrival_time'])); ?>
                                </p>

                                <p>
                                    <strong>Ticket Price:</strong>
                                    Rs. <?php echo number_format($bus['ticket_price']); ?>
                                </p>

                                <p>
                                    <strong>Available Seats:</strong>
                                    <?php echo (int)$bus['available_seats']; ?>
                                </p>

                            </div>

                            <a
                                href="seats.php?route_id=<?php echo (int)$bus['route_id']; ?>&schedule_id=<?php echo (int)$bus['schedule_id']; ?>"
                                class="btn"
                            >
                                Select Seats
                            </a>

                        </div>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="no-results">

                    <h3>No Available Buses!</h3>

                    <p>
                        There are currently no buses with available seats.
                    </p>

                </div>

            <?php endif; ?>

        <!-- =====================================
             NORMAL ROUTE LIST
        ====================================== -->

        <?php else: ?>

            <h2>Explore Our Routes</h2>

            <?php if ($routes && $routes->num_rows > 0): ?>

                <div class="routes-grid">

                    <?php while ($route = $routes->fetch_assoc()): ?>

                        <div class="route-card">

                            <h3>

                                <?php echo htmlspecialchars($route['departure_city']); ?>

                                <span>→</span>

                                <?php echo htmlspecialchars($route['destination_city']); ?>

                            </h3>

                            <div class="route-details">

                                <p>
                                    <strong>Distance:</strong>
                                    <?php echo htmlspecialchars($route['distance_km']); ?> km
                                </p>

                                <p>
                                    <strong>Duration:</strong>
                                    <?php echo htmlspecialchars($route['duration']); ?>
                                </p>

                            </div>

                            <a
                                href="routes.php?from=<?php echo (int)$route['departure_city_id']; ?>&to=<?php echo (int)$route['destination_city_id']; ?>"
                                class="btn"
                            >
                                View Buses
                            </a>

                        </div>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="no-results">

                    <h3>No Routes Available</h3>

                    <p>Please check again later.</p>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</section>

<?php include 'includes/footer.php'; ?>
