<?php
session_start();

if (!isset($_SESSION['user_id']) ||
    $_SESSION['role'] != 'admin') {

    header("Location: ../auth/login.php");
    exit();
}
?>

<h1>Admin Dashboard</h1>

<h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></h2>

<p>You are logged in as an Administrator.</p>

<a href="../auth/logout.php">Logout</a>