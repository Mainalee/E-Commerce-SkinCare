
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = "";
$messageType = "";

// ========================================
// UPDATE CART QUANTITY
// ========================================

if (isset($_POST['update_cart'])) {

    $id = (int)$_POST['product_id'];
    $action = $_POST['action'] ?? '';

    if (isset($_SESSION['cart'][$id])) {

        if ($action === 'increase') {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT stock FROM products WHERE product_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $product = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            if ($product &&
                $_SESSION['cart'][$id] < $product['stock']) {

                $_SESSION['cart'][$id]++;

            } else {
                $_SESSION['checkout_error'] =
                    "Sorry, no more stock available.";
            }

        } elseif ($action === 'decrease') {

            $_SESSION['cart'][$id]--;

            if ($_SESSION['cart'][$id] <= 0) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }

    header("Location: checkout.php");
    exit;
}

// ========================================
// REMOVE PRODUCT FROM CART
// ========================================

if (isset($_POST['remove'])) {

    $id = (int)$_POST['product_id'];

    unset($_SESSION['cart'][$id]);

    header("Location: checkout.php");
    exit;
}

// ========================================
// CONFIRM ORDER / CHECKOUT PROCESSING
// ========================================

if (isset($_POST['confirm_order'])) {

    if (empty($_SESSION['cart'])) {

        $_SESSION['checkout_error'] = "Your cart is empty!";

        header("Location: checkout.php");
        exit;
    }

    // Check login
    if (!isset($_SESSION['user_id'])) {

        header("Location: auth/login.php");
        exit;
    }

    try {

        // Start transaction
        mysqli_begin_transaction($conn);

        $user_id = (int)$_SESSION['user_id'];
        $total = 0;
        $cartItems = [];

        // Fetch products and lock their stock rows
        // Sorting IDs helps reduce deadlock risk.
        $cart = $_SESSION['cart'];
        ksort($cart);

        foreach ($cart as $id => $quantity) {

            $id = (int)$id;
            $quantity = (int)$quantity;

            if ($quantity <= 0) {
                throw new Exception("Invalid product quantity.");
            }

            $stmt = mysqli_prepare(
                $conn,
                "SELECT product_id, product_name, price, stock
                 FROM products
                 WHERE product_id = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);

            if (!$product) {
                throw new Exception("A product in your cart no longer exists.");
            }

            // Check stock
            if ($product['stock'] < $quantity) {

                throw new Exception(
                    "Insufficient stock for " .
                    $product['product_name'] .
                    ". Available stock: " .
                    $product['stock']
                );
            }

            $product['quantity'] = $quantity;

            $cartItems[] = $product;

            $total += $product['price'] * $quantity;
        }

        // Check cart again
        if (empty($cartItems)) {
            throw new Exception("Your cart is empty!");
        }

        // ========================================
        // INSERT INTO ORDERS TABLE
        // ========================================

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO orders
             (user_id, total_amount, status)
             VALUES (?, ?, 'Pending')"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "id",
            $user_id,
            $total
        );

        mysqli_stmt_execute($stmt);

        $order_id = mysqli_insert_id($conn);

        // ========================================
        // INSERT ORDER ITEMS
        // ========================================

        $itemStmt = mysqli_prepare(
            $conn,
            "INSERT INTO order_items
             (order_id, product_id, quantity, price)
             VALUES (?, ?, ?, ?)"
        );

        // ========================================
        // UPDATE PRODUCT STOCK
        // ========================================

        $stockStmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET stock = stock - ?
             WHERE product_id = ?
             AND stock >= ?"
        );

        foreach ($cartItems as $item) {

            $product_id = (int)$item['product_id'];
            $quantity = (int)$item['quantity'];
            $price = (float)$item['price'];

            // Save order item
            mysqli_stmt_bind_param(
                $itemStmt,
                "iiid",
                $order_id,
                $product_id,
                $quantity,
                $price
            );

            mysqli_stmt_execute($itemStmt);

            // Reduce stock
            mysqli_stmt_bind_param(
                $stockStmt,
                "iii",
                $quantity,
                $product_id,
                $quantity
            );

            mysqli_stmt_execute($stockStmt);

            if (mysqli_stmt_affected_rows($stockStmt) !== 1) {
                throw new Exception(
                    "Could not update stock for " .
                    $item['product_name']
                );
            }
        }

        // ========================================
        // COMMIT TRANSACTION
        // ========================================

        mysqli_commit($conn);

        // Clear cart only after successful transaction
        $_SESSION['cart'] = [];

        $_SESSION['order_success'] =
            "Your order was placed successfully! Order ID: " .
            $order_id;

        header("Location: checkout.php");
        exit;

    } catch (Throwable $e) {

        // Roll back every database change
        mysqli_rollback($conn);

        $_SESSION['checkout_error'] = $e->getMessage();

        header("Location: checkout.php");
        exit;
    }
}

// ========================================
// DISPLAY CHECKOUT MESSAGES
// ========================================

if (isset($_SESSION['order_success'])) {
    $message = $_SESSION['order_success'];
    $messageType = "success";
    unset($_SESSION['order_success']);
}

if (isset($_SESSION['checkout_error'])) {
    $message = $_SESSION['checkout_error'];
    $messageType = "error";
    unset($_SESSION['checkout_error']);
}

?>

<!DOCTYPE html>
<html>
<head>

    <title>Checkout</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<h1>Checkout</h1>

<h2>Review Your Order</h2>

<div class="cart-page">

    <?php if (!empty($message)): ?>

        <p style="
            color: <?php echo $messageType === 'success' ? 'green' : 'red'; ?>;
            font-weight: bold;
        ">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>


    <?php

    $total = 0;

    if (!empty($_SESSION['cart'])):

        foreach ($_SESSION['cart'] as $id => $quantity):

            $stmt = mysqli_prepare(
                $conn,
                "SELECT * FROM products WHERE product_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);

            if (!$product) {
                continue;
            }

            $subtotal = $product['price'] * $quantity;
            $total += $subtotal;

    ?>

        <div class="cart-item">

            <div>

                <h3>
                    <?php echo htmlspecialchars($product['product_name']); ?>
                </h3>

                <p>
                    Price: Rs.
                    <?php echo number_format($product['price'], 2); ?>
                </p>

                <p>
                    Subtotal: Rs.
                    <?php echo number_format($subtotal, 2); ?>
                </p>

            </div>


            <div class="cart-controls">

                <!-- Decrease Quantity -->
                <form method="POST">

                    <input type="hidden"
                           name="product_id"
                           value="<?php echo $id; ?>">

                    <input type="hidden"
                           name="action"
                           value="decrease">

                    <button type="submit" name="update_cart">
                        −
                    </button>

                </form>


                <span><?php echo $quantity; ?></span>


                <!-- Increase Quantity -->
                <form method="POST">

                    <input type="hidden"
                           name="product_id"
                           value="<?php echo $id; ?>">

                    <input type="hidden"
                           name="action"
                           value="increase">

                    <button type="submit" name="update_cart">
                        +
                    </button>

                </form>


                <!-- Remove Product -->
                <form method="POST">

                    <input type="hidden"
                           name="product_id"
                           value="<?php echo $id; ?>">

                    <button type="submit"
                            name="remove"
                            class="remove-button">
                        Remove
                    </button>

                </form>

            </div>

        </div>

    <?php endforeach; ?>


        <!-- Grand Total -->

        <h2 class="cart-total">

            Grand Total: Rs.
            <?php echo number_format($total, 2); ?>

        </h2>


        <p>
            <a href="products/products.php">
                Continue Shopping
            </a>
        </p>


        <!-- Confirm Order -->

        <form method="POST">

            <button type="submit"
                    name="confirm_order"
                    class="buy-now-button">

                Confirm Order

            </button>

        </form>


    <?php else: ?>

        <p>Your cart is empty.</p>

        <p>
            <a href="products/products.php">
                Go Shopping
            </a>
        </p>

    <?php endif; ?>

</div>

</body>
</html>
