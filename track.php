<?php
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $pageURL = $_POST['page'] ?? '';
    $ipAddress = $_SERVER['REMOTE_ADDR'];

    if (!empty($pageURL)) {

        $sql = "INSERT INTO visitor_logs (page_url, ip_address)
                VALUES (?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $pageURL, $ipAddress);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

http_response_code(204);
?>