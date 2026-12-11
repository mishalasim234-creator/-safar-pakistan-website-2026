
<?php
session_start();

require_once 'config/database.php';

// Make sure the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my-bookings.php");
    exit();
}

$booking_id = (int)($_POST["booking_id"] ?? 0);
$user_id = (int)$_SESSION["user_id"];

if ($booking_id <= 0) {
    header("Location: my-bookings.php");
    exit();
}

try {
    $conn->begin_transaction();

    // Check that this booking belongs to the logged-in user
    $stmt = $conn->prepare(
        "SELECT booking_id, booking_status
         FROM bookings
         WHERE booking_id = ? AND user_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();

    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$booking) {
        throw new Exception("Booking not found.");
    }

    if ($booking["booking_status"] !== "confirmed") {
        throw new Exception("This booking cannot be cancelled.");
    }

    // Release the selected seats
    $delete_seats = $conn->prepare(
        "DELETE FROM booking_seats WHERE booking_id = ?"
    );

    $delete_seats->bind_param("i", $booking_id);
    $delete_seats->execute();
    $delete_seats->close();

    // Update booking status
    $update = $conn->prepare(
        "UPDATE bookings
         SET booking_status = 'cancelled'
         WHERE booking_id = ? AND user_id = ?"
    );

    $update->bind_param("ii", $booking_id, $user_id);
    $update->execute();
    $update->close();

    // Mark any recorded payment as refunded in this simulation
    $payment = $conn->prepare(
        "UPDATE payments
         SET payment_status = 'refunded'
         WHERE booking_id = ? AND payment_status = 'paid'"
    );

    $payment->bind_param("i", $booking_id);
    $payment->execute();
    $payment->close();

    $conn->commit();

    header("Location: my-bookings.php?cancelled=1");
    exit();

} catch (Throwable $e) {

    $conn->rollback();

    header("Location: my-bookings.php?cancel_error=1");
    exit();
}
?>
