
<?php
require_once 'config/database.php';

$pageTitle = "Contact Us | SAFAR PAKISTAN";
$pageCSS = "contact.css";

$success = "";
$error = "";

$full_name = "";
$email = "";
$subject = "";
$message = "";

// Handle contact form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    // Validate empty fields
    if (
        $full_name === "" ||
        $email === "" ||
        $subject === "" ||
        $message === ""
    ) {
        $error = "Please fill in all fields.";

    // Validate email
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } else {

        // Insert message into database
        $stmt = $conn->prepare(
            "INSERT INTO contact_messages
            (full_name, email, subject, message)
            VALUES (?, ?, ?, ?)"
        );

        if ($stmt) {

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $subject,
                $message
            );

            if ($stmt->execute()) {

                $success = "Your message has been sent successfully!";

                // Clear form fields after successful submission
                $full_name = "";
                $email = "";
                $subject = "";
                $message = "";

            } else {
                $error = "Unable to send your message. Please try again.";
            }

            $stmt->close();

        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- CONTACT HERO SECTION -->

<section class="contact-hero">

    <h1>Contact Us</h1>

    <p>
        We are here to help you plan your journey.
    </p>

</section>


<!-- CONTACT DETAILS AND FORM -->

<section class="contact-section">

    <div class="contact-container">

        <!-- CONTACT INFORMATION -->

        <div class="contact-info">

            <h2>Get in Touch</h2>

            <p>
                Have questions or need assistance?
                Contact our team using the information below.
            </p>

            <div class="contact-item">

                <h3>Email</h3>

                <p>support@safar-pakistan.com</p>

            </div>

            <div class="contact-item">

                <h3>Location</h3>

                <p>Islamabad, Pakistan</p>

            </div>

            <div class="contact-item">

                <h3>Working Hours</h3>

                <p>Monday - Saturday</p>

                <p>9:00 AM - 6:00 PM</p>

            </div>

        </div>


        <!-- CONTACT FORM -->

        <div class="contact-form">

            <h2>Send Us a Message</h2>

            <!-- SUCCESS MESSAGE -->

            <?php if ($success !== ""): ?>

                <p class="success-message">
                    <?php echo htmlspecialchars($success); ?>
                </p>

            <?php endif; ?>


            <!-- ERROR MESSAGE -->

            <?php if ($error !== ""): ?>

                <p class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </p>

            <?php endif; ?>


            <form action="" method="POST">

                <label for="full_name">Your Name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    placeholder="Enter your name"
                    value="<?php echo htmlspecialchars($full_name); ?>"
                    required
                >


                <label for="email">Your Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >


                <label for="subject">Subject</label>

                <input
                    type="text"
                    id="subject"
                    name="subject"
                    placeholder="Enter subject"
                    value="<?php echo htmlspecialchars($subject); ?>"
                    required
                >


                <label for="message">Your Message</label>

                <textarea
                    id="message"
                    name="message"
                    rows="5"
                    placeholder="Write your message..."
                    required
                ><?php echo htmlspecialchars($message); ?></textarea>


                <button type="submit" class="btn">
                    Send Message
                </button>

            </form>

        </div>

    </div>

</section>


<?php include 'includes/footer.php'; ?>
