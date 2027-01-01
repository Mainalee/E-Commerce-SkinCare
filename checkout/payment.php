<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['pending_order_id'])) {
    die("No pending order found. Please confirm your order first.");
}

$orderId = (int) $_SESSION['pending_order_id'];
$userId = (int) ($_SESSION['user_id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT order_id, total_amount, status
     FROM orders
     WHERE order_id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$order) {
    die("Order not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dummy Payment | SAKI</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="simple-checkout-page">

    <section class="simple-checkout-box">
        <h1 class="simple-checkout-title">Payment Gateway</h1>

        <p class="simple-checkout-subtitle">
            This is a dummy payment gateway for testing purposes.
        </p>

        <div class="simple-checkout-costs">
            <div class="simple-checkout-cost-row">
                <span>Order Number</span>
                <strong><?php echo $order['order_id']; ?></strong>
            </div>

            <div class="simple-checkout-total">
                <span>Amount to Pay</span>
                <strong>
                    Rs. <?php echo number_format($order['total_amount'], 2); ?>
                </strong>
            </div>
        </div>

        <form method="POST" action="payment_process.php">

            <input
                type="hidden"
                name="order_id"
                value="<?php echo (int) $order['order_id']; ?>"
            >

            <button type="submit" name="payment_status" value="Success"
                    class="simple-checkout-button">
                Simulate Successful Payment
            </button>

            <button type="submit" name="payment_status" value="Failed"
                    class="simple-checkout-button">
                Simulate Failed Payment
            </button>

        </form>
    </section>

</main>

</body>
</html>