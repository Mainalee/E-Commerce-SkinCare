<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid payment request.");
}

$orderId = (int) ($_POST['order_id'] ?? 0);
$paymentStatus = $_POST['payment_status'] ?? '';
$userId = (int) ($_SESSION['user_id'] ?? 0);

if (
    $orderId <= 0 ||
    $userId <= 0 ||
    !in_array($paymentStatus, ['Success', 'Failed'], true)
) {
    die("Invalid payment details.");
}

mysqli_begin_transaction($conn);

try {
    // Verify that the order belongs to the logged-in customer.
    // Fetch order_date along with the other order details.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT order_id, total_amount, status, order_date
         FROM orders
         WHERE order_id = ? AND user_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $order = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$order || $order['status'] !== 'Pending') {
        throw new Exception("Order not found or payment already processed.");
    }

    if ($paymentStatus === 'Success') {
        $newStatus = 'Paid';
    } else {
        $newStatus = 'Failed';

        // Restore product stock when payment fails.
        $itemsStmt = mysqli_prepare(
            $conn,
            "SELECT product_id, quantity
             FROM order_items
             WHERE order_id = ?"
        );

        mysqli_stmt_bind_param($itemsStmt, "i", $orderId);
        mysqli_stmt_execute($itemsStmt);

        $itemsResult = mysqli_stmt_get_result($itemsStmt);

        while ($item = mysqli_fetch_assoc($itemsResult)) {
            $stockStmt = mysqli_prepare(
                $conn,
                "UPDATE products
                 SET stock = stock + ?
                 WHERE product_id = ?"
            );

            mysqli_stmt_bind_param(
                $stockStmt,
                "ii",
                $item['quantity'],
                $item['product_id']
            );

            mysqli_stmt_execute($stockStmt);
            mysqli_stmt_close($stockStmt);
        }

        mysqli_stmt_close($itemsStmt);
    }

    // Update payment status.
    $updateStmt = mysqli_prepare(
        $conn,
        "UPDATE orders SET status = ? WHERE order_id = ?"
    );

    mysqli_stmt_bind_param($updateStmt, "si", $newStatus, $orderId);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    mysqli_commit($conn);

} catch (Exception $e) {
    mysqli_rollback($conn);
    die("Payment processing failed: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt | SAKI</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="simple-checkout-page">
    <section class="simple-checkout-box">

        <?php if ($paymentStatus === 'Success') { ?>
            <h1>Payment Successful!</h1>
            <p>Your dummy payment has been completed successfully.</p>
        <?php } else { ?>
            <h1>Payment Failed!</h1>
            <p>Your dummy payment could not be completed.</p>
        <?php } ?>

        <hr>

        <h2>Payment Receipt</h2>

        <p>Order Number: <?php echo $orderId; ?></p>

        <p>
            Amount:
            Rs. <?php echo number_format($order['total_amount'], 2); ?>
        </p>

        <p>
            Payment Status:
            <?php echo htmlspecialchars($newStatus); ?>
        </p>

        <p>
            Order Date:
            <?php echo htmlspecialchars($order['order_date']); ?>
        </p>

        <a href="../index.php">Return to Home</a>

    </section>
</main>

</body>
</html>