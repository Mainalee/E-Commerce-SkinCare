
<?php
require_once '../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO newsletter (email, subscribed_at)
             VALUES (?, NOW())
             ON DUPLICATE KEY UPDATE subscribed_at = NOW()"
        );

        if (!$stmt) {

            die("SQL Prepare Error: " . $conn->error);

        }

        $stmt->bind_param("s", $email);
        if ($stmt->execute()) {

            require_once 'send_email.php';

            if (sendWelcomeEmail($email)) {
                $message = "Thank you for subscribing to SAKI! 💚 Check your inbox for our welcome email.";
            } else {
                $message = "You are subscribed successfully, but we couldn't send your welcome email.";
            }

        } else {

            $message = "Subscription failed: " . $stmt->error;

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SAKI Newsletter</title>

    <link rel="stylesheet" href="../assets/css/newsletter.css?v=2">
</head>

<body>

    <h2>
        <?php echo htmlspecialchars($message); ?>
    </h2>

    <a href="../index.php">Back to Home</a>

</body>
</html>
