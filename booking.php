
<?php
session_start();

require_once 'config/database.php';

$pageTitle = "Select Seats | SAFAR PAKISTAN";
$pageCSS = "booking.css";

if (!isset($_SESSION["user_id"])) {
   header("Location: payment.php?booking_id=" . $booking_id);
exit();
}

$schedule_id = isset($_GET["schedule_id"])
    ? (int)$_GET["schedule_id"]
    : (int)($_POST["schedule_id"] ?? 0);

if ($schedule_id <= 0) {
    header("Location: routes.php");
    exit();
}

$error = "";

// Fetch bus and journey details
$stmt = $conn->prepare(
    "SELECT
        schedules.schedule_id,
        schedules.bus_id,
        schedules.departure_time,
        schedules.arrival_time,
        schedules.ticket_price,
        buses.bus_name,
        buses.bus_type,
        departure.city_name AS departure_city,
        destination.city_name AS destination_city
     FROM schedules
     JOIN buses ON schedules.bus_id = buses.bus_id
     JOIN routes ON schedules.route_id = routes.route_id
     JOIN cities AS departure
        ON routes.departure_city = departure.city_id
     JOIN cities AS destination
        ON routes.destination_city = destination.city_id
     WHERE schedules.schedule_id = ?
       AND schedules.status = 'scheduled'
       AND schedules.departure_time >= NOW()"
);

$stmt->bind_param("i", $schedule_id);
$stmt->execute();
$journey = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$journey) {
    die("This bus schedule is not available.");
}

// Process booking
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $passenger_name = trim($_POST["passenger_name"] ?? "");
    $passenger_phone = trim($_POST["passenger_phone"] ?? "");
    $selected_seats = $_POST["seats"] ?? [];

    $selected_seats = array_values(array_unique(
        array_filter(
            array_map('intval', $selected_seats),
            function ($id) {
                return $id > 0;
            }
        )
    ));

    if ($passenger_name == "" || $passenger_phone == "") {
        $error = "Please enter passenger name and phone number.";
    } elseif (empty($selected_seats)) {
        $error = "Please select at least one seat.";
    } else {

        try {
            $conn->begin_transaction();

            // Check that selected seats are valid and still available
            $placeholders = implode(
                ",",
                array_fill(0, count($selected_seats), "?")
            );

            $types = "i" . str_repeat("i", count($selected_seats));

            $check_sql = "
                SELECT seats.seat_id
                FROM seats
                WHERE seats.bus_id = ?
                  AND seats.seat_id IN ($placeholders)
                  AND NOT EXISTS (
                      SELECT 1
                      FROM booking_seats
                      WHERE booking_seats.seat_id = seats.seat_id
                        AND booking_seats.schedule_id = ?
                  )
                FOR UPDATE
            ";

            $check = $conn->prepare($check_sql);

            $params = array_merge(
                [$journey["bus_id"]],
                $selected_seats,
                [$schedule_id]
            );

            $check->bind_param($types . "i", ...$params);
            $check->execute();

            $available_result = $check->get_result();
            $valid_seats = [];

            while ($seat = $available_result->fetch_assoc()) {
                $valid_seats[] = (int)$seat["seat_id"];
            }

            $check->close();

            if (count($valid_seats) != count($selected_seats)) {
                throw new Exception(
                    "Some selected seats are no longer available. Please select again."
                );
            }

            $total_amount =
                count($valid_seats) * (float)$journey["ticket_price"];

            $booking_reference =
                "SP" . strtoupper(bin2hex(random_bytes(4)));

            // Save booking
            $insert = $conn->prepare(
                "INSERT INTO bookings
                (booking_reference, user_id, schedule_id,
                 passenger_name, passenger_phone, total_amount,
                 booking_status)
                VALUES (?, ?, ?, ?, ?, ?, 'confirmed')"
            );

            $insert->bind_param(
                "siissd",
                $booking_reference,
                $_SESSION["user_id"],
                $schedule_id,
                $passenger_name,
                $passenger_phone,
                $total_amount
            );

            $insert->execute();
            $booking_id = $conn->insert_id;
            $insert->close();

            // Save selected seats
            $seat_insert = $conn->prepare(
                "INSERT INTO booking_seats
                (booking_id, schedule_id, seat_id)
                VALUES (?, ?, ?)"
            );

            foreach ($valid_seats as $seat_id) {
                $seat_insert->bind_param(
                    "iii",
                    $booking_id,
                    $schedule_id,
                    $seat_id
                );

                $seat_insert->execute();
            }

            $seat_insert->close();

            $conn->commit();

            header("Location: my-bookings.php?booked=1");
            exit();

        } catch (Throwable $e) {

            $conn->rollback();

            $error = $e->getMessage();
        }
    }
}

// Fetch currently available seats
$seat_stmt = $conn->prepare(
    "SELECT seats.seat_id, seats.seat_number, seats.seat_type
     FROM seats
     WHERE seats.bus_id = ?
       AND NOT EXISTS (
           SELECT 1
           FROM booking_seats
           WHERE booking_seats.seat_id = seats.seat_id
             AND booking_seats.schedule_id = ?
       )
     ORDER BY seats.seat_id ASC"
);

$seat_stmt->bind_param(
    "ii",
    $journey["bus_id"],
    $schedule_id
);

$seat_stmt->execute();
$available_seats = $seat_stmt->get_result();

include 'includes/header.php';
include 'includes/navbar.php';
?>

<section class="my-bookings-section">

    <div class="container">

        <h1 class="section-title">Select Your Seats</h1>

        <p class="section-description">
            <?php echo htmlspecialchars($journey["departure_city"]); ?>
            →
            <?php echo htmlspecialchars($journey["destination_city"]); ?>
        </p>

        <div class="my-booking-card">

            <h3><?php echo htmlspecialchars($journey["bus_name"]); ?></h3>

            <p>
                <strong>Bus Type:</strong>
                <?php echo htmlspecialchars($journey["bus_type"]); ?>
            </p>

            <p>
                <strong>Departure:</strong>
                <?php echo date("d M Y, h:i A", strtotime($journey["departure_time"])); ?>
            </p>

            <p>
                <strong>Ticket Price:</strong>
                Rs. <?php echo number_format($journey["ticket_price"]); ?> per seat
            </p>

        </div>

        <?php if ($error != ""): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="booking.php?schedule_id=<?php echo $schedule_id; ?>">

            <input type="hidden" name="schedule_id"
                   value="<?php echo $schedule_id; ?>">

            <h2>Select Available Seats</h2>

            <p>
                <strong>Available:</strong>
                <?php echo $available_seats->num_rows; ?> seats
            </p>

            <div class="seat-grid">

                <?php if ($available_seats->num_rows > 0): ?>

                    <?php while ($seat = $available_seats->fetch_assoc()): ?>

                        <label class="seat-option">
                            <input
                                type="checkbox"
                                name="seats[]"
                                value="<?php echo (int)$seat["seat_id"]; ?>"
                            >

                            <span>
                                <?php echo htmlspecialchars($seat["seat_number"]); ?>
                                <small>
                                    <?php echo htmlspecialchars($seat["seat_type"]); ?>
                                </small>
                            </span>
                        </label>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>No seats are available for this bus.</p>

                <?php endif; ?>

            </div>

            <h2>Passenger Details</h2>

            <label for="passenger_name">Passenger Name</label>
            <input
                type="text"
                id="passenger_name"
                name="passenger_name"
                placeholder="Enter passenger name"
                required
            >

            <label for="passenger_phone">Phone Number</label>
            <input
                type="tel"
                id="passenger_phone"
                name="passenger_phone"
                placeholder="Enter phone number"
                required
            >

            <button type="submit" class="btn">
                Confirm Booking
            </button>

        </form>

    </div>

</section>

<?php
$seat_stmt->close();
include 'includes/footer.php';
?>
