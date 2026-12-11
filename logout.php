
<?php
session_start();

// Remove all session data
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to homepage
header("Location: index.php");
exit();
?>
