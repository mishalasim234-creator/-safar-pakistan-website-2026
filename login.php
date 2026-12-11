
<?php
session_start();

require_once 'config/database.php';

$pageTitle = "Login | SAFAR PAKISTAN";
$pageCSS = "auth.css";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT user_id, full_name, email, password, role
         FROM users
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            header("Location: index.php");
            exit();

        } else {
            $error = "Incorrect email or password.";
        }

    } else {
        $error = "Incorrect email or password.";
    }

    $stmt->close();
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<section class="auth-section">

    <div class="auth-container">

        <h1>Welcome Back!</h1>
        <p class="auth-description">
            Login to your SAFAR PAKISTAN account.
        </p>

        <?php if ($error != ""): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit" class="btn auth-btn">
                Login
            </button>

        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="signup.php">Create an account</a>
        </p>

    </div>

</section>

<?php include 'includes/footer.php'; ?>
