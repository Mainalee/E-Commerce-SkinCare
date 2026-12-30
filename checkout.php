
<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Update quantity from checkout
if (isset($_POST['update_cart'])) {
    $id = (int)$_POST['product_id'];
    $action = $_POST['action'] ?? '';

    if (isset($_SESSION['cart'][$id])) {
        if ($action === 'increase') {
            $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE product_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if ($product && $_SESSION['cart'][$id] < $product['stock']) {
                $_SESSION['cart'][$id]++;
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

// Remove product from checkout
if (isset($_POST['remove'])) {
    $id = (int)$_POST['product_id'];
    unset($_SESSION['cart'][$id]);

    header("Location: checkout.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Checkout - Skincare Store</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<h1>Checkout</h1>
<h2>Review Your Order</h2>

<div class="cart-page">

<?php
$total = 0;

if (!empty($_SESSION['cart'])) {

    foreach ($_SESSION['cart'] as $id => $quantity) {

        $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$product) {
            continue;
        }

        $subtotal = $product['price'] * $quantity;
        $total += $subtotal;
?>

    <div class="cart-item">

        <div>
            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
            <p>Price: Rs. <?php echo number_format($product['price'], 2); ?></p>
            <p>Subtotal: Rs. <?php echo number_format($subtotal, 2); ?></p>
        </div>

        <div class="cart-controls">

            <form method="POST">
                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                <input type="hidden" name="action" value="decrease">
                <button name="update_cart">−</button>
            </form>

            <span><?php echo $quantity; ?></span>

            <form method="POST">
                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                <input type="hidden" name="action" value="increase">
                <button name="update_cart">+</button>
            </form>

            <form method="POST">
                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                <button name="remove" class="remove-button">Remove</button>
            </form>

        </div>

    </div>

<?php
    }
?>

    <h2 class="cart-total">
        Grand Total: Rs. <?php echo number_format($total, 2); ?>
    </h2>

    <p><a href="products/products.php">Continue Shopping</a></p>

    <p>
        <button type="button" class="buy-now-button">
            Confirm Order
        </button>
    </p>

    <p style="color: #777; font-size: 13px;">
        Order confirmation and database saving will be implemented next.
    </p>

<?php
} else {
    echo "<p>Your cart is empty.</p>";
    echo '<p><a href="products/products.php">Go Shopping</a></p>';
}
?>

</div>

</body>
</html>
