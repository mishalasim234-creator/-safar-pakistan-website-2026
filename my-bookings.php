
<?php
session_start();

require_once 'config/database.php';

$pageTitle = "My Bookings | SAFAR PAKISTAN";
$pageCSS = "booking.css";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Fetch bookings, seats and payment receipt information
$sql = "SELECT
            bookings.booking_id,
            bookings.booking_reference,
            bookings.passenger_name,
            bookings.passenger_phone,
            bookings.total_amount,
            bookings.booking_status,
            bookings.booking_date,

            schedules.departure_time,
            schedules.arrival_time,

            departure.city_name AS departure_city,
            destination.city_name AS destination_city,

            buses.bus_name,

            GROUP_CONCAT(
                DISTINCT seats.seat_number
                ORDER BY seats.seat_number
                SEPARATOR ', '
            ) AS seat_numbers,

            MAX(payments.payment_id) AS payment_id,
            COALESCE(MAX(payments.payment_status), 'pending') AS payment_status,
            MAX(payments.payment_method) AS payment_method,
            MAX(payments.payment_destination) AS payment_destination,
            MAX(payments.transaction_reference) AS transaction_reference

        FROM bookings

        JOIN schedules
            ON bookings.schedule_id = schedules.schedule_id

        JOIN routes
            ON schedules.route_id = routes.route_id

        JOIN cities AS departure
            ON routes.departure_city = departure.city_id

        JOIN cities AS destination
            ON routes.destination_city = destination.city_id

        JOIN buses
            ON schedules.bus_id = buses.bus_id

        LEFT JOIN booking_seats
            ON bookings.booking_id = booking_seats.booking_id

        LEFT JOIN seats
            ON booking_seats.seat_id = seats.seat_id

        LEFT JOIN payments
            ON bookings.booking_id = payments.booking_id

        WHERE bookings.user_id = ?

        GROUP BY bookings.booking_id

        ORDER BY bookings.booking_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$bookings = $stmt->get_result();

include 'includes/header.php';
include 'includes/navbar.php';
?>

<style>
.payment-receipt {
    background: #f7f5ef;
    border: 1px solid #e5dfd1;
    border-left: 5px solid #E9A23B;
    border-radius: 10px;
    padding: 18px;
    margin-top: 20px;
}

.payment-receipt h4 {
    color: #123B35;
    font-size: 19px;
    margin-bottom: 15px;
}

.payment-receipt p {
    margin: 10px 0;
    color: #444;
    overflow-wrap: anywhere;
}

.status-pending {
    color: #9a6700;
    background: #fff0c2;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: bold;
    display: inline-block;
}

.status-paid {
    color: #176b36;
    background: #d9f5e2;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: bold;
    display: inline-block;
}

.status-failed {
    color: #a12626;
    background: #ffe0e0;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: bold;
    display: inline-block;
}

.status-refunded {
    color: #24518b;
    background: #e0edff;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: bold;
    display: inline-block;
}

.payment-pending-note {
    color: #76521b;
    background: #fff5df;
    padding: 12px;
    border-radius: 7px;
    font-size: 14px;
    margin-top: 12px;
}

.pay-now-btn {
    display: inline-block;
    background: #123B35;
    color: white;
    padding: 11px 20px;
    border-radius: 7px;
    text-decoration: none;
    margin-top: 12px;
    font-weight: bold;
}

.pay-now-btn:hover {
    background: #E9A23B;
    color: #123B35;
}
</style>

<section class="my-bookings-section">

    <div class="container">

        <h1 class="section-title">My Bookings</h1>

        <p class="section-description">
            View your journey details, payment information and booking receipts.
        </p>

        <?php if (isset($_GET["booked"])): ?>
            <p class="success-message">
                Your booking has been confirmed successfully!
            </p>
        <?php endif; ?>

        <?php if (isset($_GET["payment"]) && $_GET["payment"] === "pending"): ?>
            <p class="success-message">
                Your payment details have been submitted successfully.
                Your payment is pending verification.
            </p>
        <?php elseif (isset($_GET["payment"]) && $_GET["payment"] === "success"): ?>
            <p class="success-message">
                Your payment has been recorded successfully!
            </p>
        <?php endif; ?>

        <?php if (isset($_GET["cancelled"])): ?>
            <p class="success-message">
                Your booking has been cancelled successfully.
            </p>
        <?php endif; ?>

        <?php if (isset($_GET["cancel_error"])): ?>
            <p class="error-message">
                Unable to cancel this booking. Please try again.
            </p>
        <?php endif; ?>

        <?php if ($bookings->num_rows > 0): ?>

            <div class="my-bookings-grid">

                <?php while ($booking = $bookings->fetch_assoc()): ?>

                    <div class="my-booking-card">

                        <h3>
                            <?php echo htmlspecialchars($booking["departure_city"]); ?>
                            →
                            <?php echo htmlspecialchars($booking["destination_city"]); ?>
                        </h3>

                        <p>
                            <strong>Booking Reference:</strong>
                            <?php echo htmlspecialchars($booking["booking_reference"]); ?>
                        </p>

                        <p>
                            <strong>Passenger:</strong>
                            <?php echo htmlspecialchars($booking["passenger_name"]); ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?php echo htmlspecialchars($booking["passenger_phone"]); ?>
                        </p>

                        <p>
                            <strong>Bus:</strong>
                            <?php echo htmlspecialchars($booking["bus_name"]); ?>
                        </p>

                        <p>
                            <strong>Departure:</strong>
                            <?php echo date("d M Y, h:i A", strtotime($booking["departure_time"])); ?>
                        </p>

                        <p>
                            <strong>Arrival:</strong>
                            <?php echo date("d M Y, h:i A", strtotime($booking["arrival_time"])); ?>
                        </p>

                        <p>
                            <strong>Selected Seats:</strong>
                            <?php echo htmlspecialchars($booking["seat_numbers"] ?? "Not available"); ?>
                        </p>

                        <p>
                            <strong>Total Amount:</strong>
                            Rs. <?php echo number_format($booking["total_amount"], 2); ?>
                        </p>

                        <p>
                            <strong>Booking Status:</strong>

                            <?php if ($booking["booking_status"] === "confirmed"): ?>
                                <span class="status-confirmed">Confirmed</span>
                            <?php else: ?>
                                <span class="status-cancelled">Cancelled</span>
                            <?php endif; ?>
                        </p>

                        <p>
                            <strong>Payment Status:</strong>

                            <?php
                            $status = strtolower($booking["payment_status"]);
                            ?>

                            <?php if ($status === "pending"): ?>
                                <span class="status-pending">Pending Verification</span>
                            <?php elseif ($status === "paid"): ?>
                                <span class="status-paid">Paid</span>
                            <?php elseif ($status === "failed"): ?>
                                <span class="status-failed">Failed</span>
                            <?php elseif ($status === "refunded"): ?>
                                <span class="status-refunded">Refunded</span>
                            <?php endif; ?>
                        </p>

                        <?php if (!empty($booking["payment_id"])): ?>

                            <div class="payment-receipt">

                                <h4>Payment Receipt</h4>

                                <p>
                                    <strong>Booking Reference:</strong>
                                    <?php echo htmlspecialchars($booking["booking_reference"]); ?>
                                </p>

                                <p>
                                    <strong>Payment Method:</strong>
                                    <?php echo htmlspecialchars($booking["payment_method"] ?? "Not available"); ?>
                                </p>

                                <p>
                                    <strong>Payment Destination:</strong>
                                    <?php echo htmlspecialchars($booking["payment_destination"] ?? "Not available"); ?>
                                </p>

                                <p>
                                    <strong>Transaction / Reference Number:</strong>
                                    <?php echo htmlspecialchars($booking["transaction_reference"] ?? "Not available"); ?>
                                </p>

                                <p>
                                    <strong>Payment Amount:</strong>
                                    Rs. <?php echo number_format($booking["total_amount"], 2); ?>
                                </p>

                                <p>
                                    <strong>Verification Status:</strong>
                                    <?php if ($status === "pending"): ?>
                                        <span class="status-pending">Pending Verification</span>
                                    <?php elseif ($status === "paid"): ?>
                                        <span class="status-paid">Verified / Paid</span>
                                    <?php elseif ($status === "failed"): ?>
                                        <span class="status-failed">Failed</span>
                                    <?php elseif ($status === "refunded"): ?>
                                        <span class="status-refunded">Refunded</span>
                                    <?php endif; ?>
                                </p>

                                <?php if ($status === "pending"): ?>
                                    <div class="payment-pending-note">
                                        Your payment submission has been received.
                                        It will be marked as paid after verification.
                                    </div>
                                <?php endif; ?>

                            </div>

                        <?php else: ?>

                            <?php if ($booking["booking_status"] === "confirmed"): ?>

                                <a href="payment.php?booking_id=<?php echo (int)$booking["booking_id"]; ?>"
                                   class="pay-now-btn">
                                    Proceed to Payment
                                </a>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if ($booking["booking_status"] === "confirmed"): ?>

                            <form method="POST"
                                  action="cancel-booking.php"
                                  onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                <input type="hidden"
                                       name="booking_id"
                                       value="<?php echo (int)$booking['booking_id']; ?>">

                                <button type="submit" class="cancel-booking-btn">
                                    Cancel Booking
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="no-bookings">

                <h3>No Bookings Yet</h3>

                <p>
                    You have not booked any journeys yet.
                </p>

                <a href="routes.php" class="btn">
                    Explore Bus Routes
                </a>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php
$stmt->close();
include 'includes/footer.php';
?>
