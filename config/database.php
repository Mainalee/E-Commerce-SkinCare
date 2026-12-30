
<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "skincare_db",
    3307
);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

?>
