
<?php
session_start();

require_once 'config/database.php';

$pageTitle = "Payment | SAFAR PAKISTAN";
$pageCSS = "booking.css";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$booking_id = isset($_GET["booking_id"]) ? (int)$_GET["booking_id"] : 0;

if ($booking_id <= 0) {
    header("Location: my-bookings.php");
    exit();
}

// Fetch booking belonging to the logged-in user
$stmt = $conn->prepare(
    "SELECT booking_id, booking_reference, total_amount, booking_status
     FROM bookings
     WHERE booking_id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $booking_id, $_SESSION["user_id"]);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    header("Location: my-bookings.php");
    exit();
}

$error = "";

// Temporary SAFAR PAKISTAN payment details
$paymentDetails = [
    "Easypaisa" => [
        "destination" => "Easypaisa - SAFAR PAKISTAN - 03XXXXXXXXX",
        "title" => "SAFAR PAKISTAN",
        "number" => "03XXXXXXXXX"
    ],

    "Bank Transfer" => [
        "destination" => "Bank Transfer - Your Bank Name - PKXXXXXXXXXXXXXXXX",
        "bank" => "Your Bank Name",
        "title" => "SAFAR PAKISTAN",
        "account" => "XXXXXXXXXXXX",
        "iban" => "PKXXXXXXXXXXXXXXXX"
    ],

    "Online Payment" => [
        "destination" => "Online Payment - Demo Gateway",
    ]
];

// Process payment submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $payment_method = $_POST["payment_method"] ?? "";
    $transaction_reference = trim($_POST["transaction_reference"] ?? "");

    if (!array_key_exists($payment_method, $paymentDetails)) {
        $error = "Please select a valid payment method.";
    } elseif ($transaction_reference === "") {
        $error = "Please enter your transaction/reference number.";
    } elseif (strlen($transaction_reference) > 100) {
        $error = "The reference number must not exceed 100 characters.";
    } else {

        try {
            $conn->begin_transaction();

            // Prevent duplicate payment records
            $check = $conn->prepare(
                "SELECT payment_id
                 FROM payments
                 WHERE booking_id = ?
                 LIMIT 1
                 FOR UPDATE"
            );

            $check->bind_param("i", $booking_id);
            $check->execute();

            $existing = $check->get_result()->fetch_assoc();
            $check->close();

            if ($existing) {
                throw new Exception(
                    "A payment has already been submitted for this booking."
                );
            }

            $payment_destination =
                $paymentDetails[$payment_method]["destination"];

            // Save payment as pending verification
            $payment_status = "pending";

            $insert = $conn->prepare(
                "INSERT INTO payments
                (booking_id, amount, payment_method,
                 payment_destination, transaction_reference, payment_status)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $insert->bind_param(
                "idssss",
                $booking_id,
                $booking["total_amount"],
                $payment_method,
                $payment_destination,
                $transaction_reference,
                $payment_status
            );

            $insert->execute();
            $insert->close();

            $conn->commit();

            header("Location: my-bookings.php?payment=pending");
            exit();

        } catch (Throwable $e) {

            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<style>
.payment-wrapper {
    max-width: 850px;
    margin: 55px auto;
    padding: 20px;
}

.payment-heading {
    text-align: center;
    color: #123B35;
    margin-bottom: 30px;
}

.payment-card {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}

.payment-card h2,
.payment-card h3 {
    color: #123B35;
    margin-bottom: 20px;
}

.booking-info p {
    margin: 12px 0;
    color: #444;
}

.payment-option {
    display: block;
    border: 2px solid #e5e5e5;
    border-radius: 12px;
    padding: 17px;
    margin-bottom: 14px;
    cursor: pointer;
    transition: 0.2s;
}

.payment-option:hover {
    border-color: #E9A23B;
    background: #fffaf0;
}

.payment-option input {
    margin-right: 10px;
    accent-color: #123B35;
}

.payment-option strong {
    color: #123B35;
    font-size: 17px;
}

.method-details {
    display: none;
    background: #f7f5ef;
    border-left: 4px solid #E9A23B;
    padding: 20px;
    border-radius: 8px;
    margin: 10px 0 20px;
}

.method-details p {
    margin: 9px 0;
    color: #333;
}

.reference-input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 8px;
    margin-top: 10px;
    font-size: 15px;
}

.payment-submit {
    display: block;
    width: 100%;
    padding: 15px;
    background: #123B35;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 17px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 22px;
}

.payment-submit:hover {
    background: #E9A23B;
    color: #123B35;
}

.payment-error {
    background: #ffe8e8;
    color: #a00000;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.payment-note {
    background: #fff5df;
    padding: 13px;
    border-radius: 8px;
    color: #76521b;
    margin-top: 15px;
    font-size: 14px;
}

@media(max-width:600px) {
    .payment-card {
        padding: 20px;
    }
}
</style>

<section class="payment-wrapper">

    <h1 class="payment-heading">Complete Your Payment</h1>

    <div class="payment-card booking-info">

        <h2>Booking Information</h2>

        <p>
            <strong>Booking Reference:</strong>
            <?php echo htmlspecialchars($booking["booking_reference"]); ?>
        </p>

        <p>
            <strong>Total Amount:</strong>
            Rs. <?php echo number_format($booking["total_amount"], 2); ?>
        </p>

        <p>
            <strong>Booking Status:</strong>
            <?php echo htmlspecialchars(ucfirst($booking["booking_status"])); ?>
        </p>

    </div>

    <?php if ($error !== ""): ?>
        <div class="payment-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="payment.php?booking_id=<?php echo $booking_id; ?>">

        <div class="payment-card">

            <h2>Select Payment Method</h2>

            <label class="payment-option">
                <input type="radio" name="payment_method"
                       value="Easypaisa" required>
                <strong>Easypaisa</strong>
                <p>Pay using your Easypaisa mobile account.</p>
            </label>

            <div class="method-details" id="easypaisa-details">
                <h3>Easypaisa Account Details</h3>
                <p><strong>Account Title:</strong> SAFAR PAKISTAN</p>
                <p><strong>Easypaisa Number:</strong> 03XXXXXXXXX</p>
                <p><strong>Amount:</strong>
                    Rs. <?php echo number_format($booking["total_amount"], 2); ?>
                </p>
                <p>Transfer the amount and enter your transaction ID below.</p>
            </div>

            <label class="payment-option">
                <input type="radio" name="payment_method"
                       value="Bank Transfer">
                <strong>Bank Transfer</strong>
                <p>Transfer payment directly to our bank account.</p>
            </label>

            <div class="method-details" id="bank-details">
                <h3>Bank Account Details</h3>
                <p><strong>Bank Name:</strong> Your Bank Name</p>
                <p><strong>Account Title:</strong> SAFAR PAKISTAN</p>
                <p><strong>Account Number:</strong> XXXXXXXXXXXX</p>
                <p><strong>IBAN:</strong> PKXXXXXXXXXXXXXXXX</p>
                <p><strong>Amount:</strong>
                    Rs. <?php echo number_format($booking["total_amount"], 2); ?>
                </p>
                <p>Complete the transfer and enter your transaction ID below.</p>
            </div>

            <label class="payment-option">
                <input type="radio" name="payment_method"
                       value="Online Payment">
                <strong>Online Payment</strong>
                <p>Online payment option for digital transactions.</p>
            </label>

            <div class="method-details" id="online-details">
                <h3>Online Payment Instructions</h3>
                <p><strong>Payment Gateway:</strong> Demo Payment Gateway</p>
                <p><strong>Amount:</strong>
                    Rs. <?php echo number_format($booking["total_amount"], 2); ?>
                </p>
                <p>
                    Live online payment integration is not connected yet.
                    For this project demonstration, enter a demo reference number.
                </p>
            </div>

            <h3>Transaction / Reference Number</h3>

            <input
                type="text"
                name="transaction_reference"
                class="reference-input"
                placeholder="Enter your transaction or reference number"
                maxlength="100"
                required
            >

            <div class="payment-note">
                Your payment will be saved as <strong>Pending Verification</strong>.
                It will not be marked as paid until it has been verified.
            </div>

            <button type="submit" class="payment-submit">
                Submit Payment
            </button>

        </div>

    </form>

</section>

<script>
const paymentRadios = document.querySelectorAll(
    'input[name="payment_method"]'
);

const detailBoxes = {
    "Easypaisa": document.getElementById("easypaisa-details"),
    "Bank Transfer": document.getElementById("bank-details"),
    "Online Payment": document.getElementById("online-details")
};

paymentRadios.forEach(function(radio) {

    radio.addEventListener("change", function() {

        Object.values(detailBoxes).forEach(function(box) {
            box.style.display = "none";
        });

        if (detailBoxes[this.value]) {
            detailBoxes[this.value].style.display = "block";
        }
    });

});
</script>

<?php include 'includes/footer.php'; ?>
