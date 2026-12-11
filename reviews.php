
<?php
session_start();

require_once 'config/database.php';

$pageTitle = "Customer Reviews | SAFAR PAKISTAN";
$pageCSS = "reviews.css";

$success = "";
$error = "";

// =========================================
// DELETE CUSTOMER'S OWN REVIEW
// =========================================

if (isset($_GET["delete"])) {

    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit();
    }

    $review_id = (int) $_GET["delete"];
    $user_id = (int) $_SESSION["user_id"];

    if ($review_id <= 0) {
        $error = "Invalid review selected.";
    } else {

        $stmt = $conn->prepare(
            "DELETE FROM reviews
             WHERE review_id = ? AND user_id = ?"
        );

        $stmt->bind_param("ii", $review_id, $user_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "Your review has been deleted successfully!";
        } else {
            $error = "Review could not be deleted.";
        }

        $stmt->close();
    }
}


// =========================================
// SUBMIT CUSTOMER REVIEW
// =========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit();
    }

    $user_id = (int) $_SESSION["user_id"];
    $rating = (int) ($_POST["rating"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");

    if ($rating < 1 || $rating > 5) {

        $error = "Please select a rating between 1 and 5.";

    } elseif ($comment === "") {

        $error = "Please write your review.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO reviews (user_id, rating, comment)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param("iis", $user_id, $rating, $comment);

        if ($stmt->execute()) {

            $success = "Thank you! Your review has been submitted.";

        } else {

            $error = "Unable to submit your review. Please try again.";

        }

        $stmt->close();
    }
}


// =========================================
// FETCH CUSTOMER REVIEWS
// =========================================

$sql = "SELECT
            reviews.review_id,
            reviews.user_id,
            reviews.rating,
            reviews.comment,
            reviews.review_date,
            users.full_name
        FROM reviews
        JOIN users ON reviews.user_id = users.user_id
        ORDER BY reviews.review_date DESC";

$reviews = $conn->query($sql);


// =========================================
// HEADER AND NAVBAR
// =========================================

include 'includes/header.php';
include 'includes/navbar.php';

?>


<!-- =========================================
     REVIEWS HERO SECTION
========================================= -->

<section class="contact-hero">

    <h1>Customer Reviews</h1>

    <p>
        Share your travel experience with SAFAR PAKISTAN.
        Your feedback helps us make every journey better.
    </p>

</section>


<!-- =========================================
     MAIN REVIEWS SECTION
========================================= -->

<section class="contact-section">

    <div class="contact-container">


        <!-- =====================================
             REVIEW SUBMISSION FORM
        ====================================== -->

        <div class="contact-info">

            <h2>Share Your Experience</h2>

            <p>
                Your feedback helps us improve our travel
                services and provide better journeys.
            </p>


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


            <!-- REVIEW FORM -->

            <?php if (isset($_SESSION["user_id"])): ?>

                <form method="POST" action="reviews.php">

                    <label for="rating">
                        Your Rating
                    </label>

                    <select
                        name="rating"
                        id="rating"
                        required
                    >

                        <option value="">
                            Select Rating
                        </option>

                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>

                    </select>


                    <label for="comment">
                        Your Review
                    </label>

                    <textarea
                        name="comment"
                        id="comment"
                        rows="5"
                        placeholder="Write about your experience..."
                        required
                    ></textarea>


                    <button type="submit" class="btn">
                        Submit Review
                    </button>

                </form>

            <?php else: ?>

                <p>
                    Please log in to share your travel experience.
                </p>

                <a href="login.php" class="btn">
                    Login to Submit a Review
                </a>

            <?php endif; ?>

        </div>



        <!-- =====================================
             CUSTOMER REVIEWS DISPLAY
        ====================================== -->

        <div class="contact-form">

            <h2>What Our Customers Say</h2>


            <?php if ($reviews && $reviews->num_rows > 0): ?>

                <?php while ($review = $reviews->fetch_assoc()): ?>

                    <div class="contact-item">


                        <!-- CUSTOMER NAME -->

                        <h3>
                            <?php
                            echo htmlspecialchars(
                                $review["full_name"]
                            );
                            ?>
                        </h3>


                        <!-- CUSTOMER RATING -->

                        <p class="review-rating">

                            Rating:

                            <span>
                                <?php

                                $rating = (int) $review["rating"];

                                echo str_repeat("★", $rating);

                                echo str_repeat("☆", 5 - $rating);

                                ?>
                            </span>

                        </p>


                        <!-- REVIEW COMMENT -->

                        <p class="review-comment">

                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $review["comment"]
                                )
                            );
                            ?>

                        </p>


                        <!-- REVIEW DATE -->

                        <small>
                            <?php
                            echo date(
                                "d M Y",
                                strtotime($review["review_date"])
                            );
                            ?>
                        </small>


                        <!-- DELETE BUTTON FOR REVIEW OWNER -->

                        <?php if (
                            isset($_SESSION["user_id"]) &&
                            (int) $_SESSION["user_id"] ===
                            (int) $review["user_id"]
                        ): ?>

                            <br><br>

                            <a
                                href="reviews.php?delete=<?php echo (int) $review['review_id']; ?>"
                                onclick="return confirm('Are you sure you want to delete this review?');"
                                class="delete-review-btn"
                            >
                                Delete Review
                            </a>

                        <?php endif; ?>


                    </div>

                <?php endwhile; ?>


            <?php else: ?>

                <p class="no-reviews">
                    No reviews yet. Be the first to share
                    your experience!
                </p>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- =========================================
     FOOTER
========================================= -->

<?php include 'includes/footer.php'; ?>
