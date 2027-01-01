<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';
$messageType = '';

/* =====================================
   CONFIRM ORDER
   All order and stock changes are handled
   in one transaction so failures roll back.
===================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    if (empty($_SESSION['cart'])) {
        $_SESSION['checkout_error'] = 'Your cart is empty.';
        header('Location: process_checkout.php');
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }

    $transactionStarted = false;

    try {
        if (!mysqli_begin_transaction($conn)) {
            throw new Exception('Unable to start the order transaction.');
        }
        $transactionStarted = true;

        $userId = (int) $_SESSION['user_id'];
        $cart = $_SESSION['cart'];
        ksort($cart);

        $verifiedItems = [];
        $orderTotal = 0;

        /* Lock product rows and verify stock before inserting the order. */
        $productStmt = mysqli_prepare(
            $conn,
            'SELECT product_id, product_name, price, stock
             FROM products
             WHERE product_id = ?
             FOR UPDATE'
        );

        if (!$productStmt) {
            throw new Exception('Could not prepare product validation.');
        }

        foreach ($cart as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;

            if ($productId <= 0 || $quantity <= 0) {
                throw new Exception('The cart contains an invalid product quantity.');
            }

            mysqli_stmt_bind_param($productStmt, 'i', $productId);
            mysqli_stmt_execute($productStmt);
            $result = mysqli_stmt_get_result($productStmt);
            $product = mysqli_fetch_assoc($result);

            if (!$product) {
                throw new Exception('A product in your cart is no longer available.');
            }

            if ((int) $product['stock'] < $quantity) {
                throw new Exception(
                    'Not enough stock for ' . $product['product_name'] .
                    '. Available quantity: ' . (int) $product['stock'] . '.'
                );
            }

            $product['quantity'] = $quantity;
            $product['line_total'] = (float) $product['price'] * $quantity;
            $orderTotal += $product['line_total'];
            $verifiedItems[] = $product;
        }
        mysqli_stmt_close($productStmt);

        if (empty($verifiedItems)) {
            throw new Exception('Your cart is empty.');
        }

        /* Create the order record. */
        $orderStmt = mysqli_prepare(
            $conn,
            "INSERT INTO orders (user_id, total_amount, status)
             VALUES (?, ?, 'Pending')"
        );

        if (!$orderStmt) {
            throw new Exception('Could not prepare the order.');
        }

        mysqli_stmt_bind_param($orderStmt, 'id', $userId, $orderTotal);
        mysqli_stmt_execute($orderStmt);
        $orderId = mysqli_insert_id($conn);
        mysqli_stmt_close($orderStmt);

        if (!$orderId) {
            throw new Exception('The order could not be created.');
        }

        /* Prepare order-item insert and stock deduction. */
        $itemStmt = mysqli_prepare(
            $conn,
            'INSERT INTO order_items (order_id, product_id, quantity, price)
             VALUES (?, ?, ?, ?)'
        );

        $stockStmt = mysqli_prepare(
            $conn,
            'UPDATE products
             SET stock = stock - ?
             WHERE product_id = ? AND stock >= ?'
        );

        if (!$itemStmt || !$stockStmt) {
            throw new Exception('Could not prepare order item or stock update.');
        }

        foreach ($verifiedItems as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];
            $price = (float) $item['price'];

            mysqli_stmt_bind_param(
                $itemStmt,
                'iiid',
                $orderId,
                $productId,
                $quantity,
                $price
            );
            mysqli_stmt_execute($itemStmt);

            mysqli_stmt_bind_param(
                $stockStmt,
                'iii',
                $quantity,
                $productId,
                $quantity
            );
            mysqli_stmt_execute($stockStmt);

            if (mysqli_stmt_affected_rows($stockStmt) !== 1) {
                throw new Exception(
                    'Stock could not be updated for ' . $item['product_name'] . '.'
                );
            }
        }

        mysqli_stmt_close($itemStmt);
        mysqli_stmt_close($stockStmt);

        if (!mysqli_commit($conn)) {
            throw new Exception('The order could not be saved.');
        }
        $transactionStarted = false;

        $_SESSION['cart'] = [];
        $_SESSION['order_success'] =
            'Order confirmed successfully. Order number: ' . $orderId .
            '. Test payment can now be completed.';

        header('Location: process_checkout.php');
        exit;

    } catch (Throwable $error) {
        if ($transactionStarted) {
            mysqli_rollback($conn);
        }

        $_SESSION['checkout_error'] = $error->getMessage();
        header('Location: process_checkout.php');
        exit;
    }
}

/* =====================================
   ONE-TIME STATUS MESSAGE
===================================== */
if (isset($_SESSION['order_success'])) {
    $message = $_SESSION['order_success'];
    $messageType = 'success';
    unset($_SESSION['order_success']);
} elseif (isset($_SESSION['checkout_error'])) {
    $message = $_SESSION['checkout_error'];
    $messageType = 'error';
    unset($_SESSION['checkout_error']);
}

/* =====================================
   LOAD CART FOR DISPLAY
===================================== */
$items = [];
$subtotal = 0;
$totalQuantity = 0;

foreach ($_SESSION['cart'] as $productId => $quantity) {
    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if ($productId <= 0 || $quantity <= 0) {
        continue;
    }

    $stmt = mysqli_prepare(
        $conn,
        'SELECT product_id, product_name, price
         FROM products
         WHERE product_id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$product) {
        continue;
    }

    $product['quantity'] = $quantity;
    $product['line_total'] = (float) $product['price'] * $quantity;

    $subtotal += $product['line_total'];
    $totalQuantity += $quantity;
    $items[] = $product;
}

$delivery = 0;
$grandTotal = $subtotal + $delivery;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Order | SAKI</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="simple-checkout-page">

    <a class="simple-checkout-back" href="../products/products.php">&larr; Back to shopping</a>

    <?php if ($message !== ''): ?>
        <div class="simple-checkout-message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($items)): ?>
        <section class="simple-checkout-box">
            <h1 class="simple-checkout-title">Checkout</h1>
            <p class="simple-checkout-subtitle">
                Please check your items and total before confirming.
            </p>

            <div class="simple-checkout-list">
                <?php foreach ($items as $item): ?>
                    <div class="simple-checkout-item">
                        <div>
                            <div class="simple-checkout-product-name">
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </div>
                            <span class="simple-checkout-quantity">
                                Quantity: <?php echo (int) $item['quantity']; ?>
                            </span>
                        </div>

                        <strong class="simple-checkout-item-total">
                            Rs. <?php echo number_format($item['line_total'], 2); ?>
                        </strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="simple-checkout-costs">
                <div class="simple-checkout-cost-row">
                    <span>Subtotal (<?php echo (int) $totalQuantity; ?> items)</span>
                    <strong>Rs. <?php echo number_format($subtotal, 2); ?></strong>
                </div>

                <div class="simple-checkout-cost-row">
                    <span>Delivery</span>
                    <strong class="simple-checkout-free">Free</strong>
                </div>

                <div class="simple-checkout-total">
                    <span>Total</span>
                    <strong>Rs. <?php echo number_format($grandTotal, 2); ?></strong>
                </div>
            </div>

            <form method="POST">
                <button
                    type="submit"
                    name="confirm_order"
                    class="simple-checkout-button"
                >
                    Confirm Order &amp; Test Payment
                </button>
            </form>
        </section>

    <?php else: ?>
        <section class="simple-checkout-empty">
            <h2>Your cart is empty</h2>
            <p>Add products to your cart before confirming an order.</p>
            <a href="../products/products.php">Continue shopping &rarr;</a>
        </section>
    <?php endif; ?>

</main>

</body>
</html>
