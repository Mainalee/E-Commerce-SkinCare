
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to Cart: add one item and return to products
if (isset($_POST['add_to_cart'])) {
    $id = (int)$_POST['product_id'];

    $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($product && $product['stock'] > ($_SESSION['cart'][$id] ?? 0)) {
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    }

    header("Location: ../products/products.php");
    exit;
}

// Buy Now: add item without clearing existing cart
if (isset($_POST['buy_now'])) {
    $id = (int)$_POST['product_id'];

    $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($product && $product['stock'] > ($_SESSION['cart'][$id] ?? 0)) {
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    }

    header("Location: ../checkout.php");
    exit;
}

// Update quantity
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
        }

        if ($action === 'decrease') {
            $_SESSION['cart'][$id]--;

            if ($_SESSION['cart'][$id] <= 0) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }

    header("Location: " . ($_POST['return_to'] ?? 'cart.php'));
    exit;
}

// Remove item
if (isset($_POST['remove'])) {
    $id = (int)$_POST['product_id'];
    unset($_SESSION['cart'][$id]);

    header("Location: " . ($_POST['return_to'] ?? 'cart.php'));
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Your Shopping Cart</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<h1>Your Shopping Cart</h1>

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
                <input type="hidden" name="return_to" value="cart.php">
                <button name="remove" class="remove-button">Remove</button>
            </form>

        </div>
    </div>

<?php
    }
?>

    <h2 class="cart-total">
        Total: Rs. <?php echo number_format($total, 2); ?>
    </h2>

    <a href="../checkout/process_checkout.php" class="checkout-button">
    Proceed to Checkout
</a>

<?php
} else {
    echo "<p>Your cart is empty.</p>";
}
?>

    <p><a href="../products/products.php">Continue Shopping</a></p>

</div>

</body>
</html>
