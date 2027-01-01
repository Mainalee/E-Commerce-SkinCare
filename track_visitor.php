
<?php
require_once __DIR__ . '/config/database.php';

// Get the current page URL
$pageURL = $_SERVER['REQUEST_URI'];

// Get visitor IP address
$ipAddress = $_SERVER['REMOTE_ADDR'];

// Save visitor information
$sql = "INSERT INTO visitor_logs (page_url, ip_address) VALUES (?, ?)";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ss", $pageURL, $ipAddress);

mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);
?>
