<?php
session_start();

if (!isset($_SESSION['user_id']) ||
    $_SESSION['role'] != 'customer') {

    header("Location: ../auth/login.php");
    exit();
}
?>

<h1>Welcome to GlowCart!</h1>

<h2>Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></h2>

<p>You are logged in as a Customer.</p>

<a href="../auth/logout.php">Logout</a>