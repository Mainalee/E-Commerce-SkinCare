
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cartMessage = '';
$cartMessageType = '';

/* Add product to cart */
if (isset($_POST['add_to_cart']) || isset($_POST['buy_now'])) {
    $id = (int)($_POST['product_id'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($product && (int)$product['stock'] > (int)($_SESSION['cart'][$id] ?? 0)) {
            $_SESSION['cart'][$id] = (int)($_SESSION['cart'][$id] ?? 0) + 1;
        } else {
            $_SESSION['cart_notice'] = "Sorry, this item is unavailable or has reached its stock limit.";
        }
    }

    if (isset($_POST['buy_now'])) {
        header("Location: ../checkout/process_checkout.php");
    } else {
        header("Location: ../products/products.php");
    }
    exit;
}

/* Update quantity */
if (isset($_POST['update_cart'])) {
    $id = (int)($_POST['product_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (isset($_SESSION['cart'][$id])) {
        if ($action === 'increase') {
            $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE product_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($product && (int)$_SESSION['cart'][$id] < (int)$product['stock']) {
                $_SESSION['cart'][$id]++;
            } else {
                $_SESSION['cart_notice'] = "Sorry, no more stock is available for this item.";
            }
        } elseif ($action === 'decrease') {
            $_SESSION['cart'][$id]--;

            if ($_SESSION['cart'][$id] <= 0) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }

    header("Location: cart.php");
    exit;
}

/* Remove item */
if (isset($_POST['remove'])) {
    $id = (int)($_POST['product_id'] ?? 0);
    unset($_SESSION['cart'][$id]);

    header("Location: cart.php");
    exit;
}

/* Clear cart */
if (isset($_POST['clear_cart'])) {
    $_SESSION['cart'] = [];

    header("Location: cart.php");
    exit;
}

/* Display one-time notice */
if (isset($_SESSION['cart_notice'])) {
    $cartMessage = $_SESSION['cart_notice'];
    $cartMessageType = 'notice';
    unset($_SESSION['cart_notice']);
}

/* Load cart products */
$cartItems = [];
$cartSubtotal = 0;
$totalQuantity = 0;

foreach ($_SESSION['cart'] as $id => $quantity) {
    $id = (int)$id;
    $quantity = (int)$quantity;

    if ($quantity <= 0) {
        continue;
    }

    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$product) {
        continue;
    }

    $product['cart_quantity'] = $quantity;
    $product['line_total'] = (float)$product['price'] * $quantity;

    $cartSubtotal += $product['line_total'];
    $totalQuantity += $quantity;
    $cartItems[] = $product;
}

function cartImagePath($product) {
    foreach (['product_image', 'image', 'image_url', 'product_img'] as $column) {
        if (!empty($product[$column])) {
            return '../' . ltrim($product[$column], '/');
        }
    }

    return '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Your Shopping Bag | SAKI</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="cart-page cart-page-redesign">

    <a class="cart-back-link" href="../products/products.php">
        ← Continue shopping
    </a>

    <!-- Shopping progress -->
    <div class="cart-progress" aria-label="Shopping progress">
        <div class="cart-progress-step active">
            <span class="cart-progress-number">1</span>
            <span>Your Bag</span>
        </div>

        <div class="cart-progress-line"></div>

        <div class="cart-progress-step">
            <span class="cart-progress-number">2</span>
            <span>Checkout</span>
        </div>

        <div class="cart-progress-line"></div>

        <div class="cart-progress-step">
            <span class="cart-progress-number">3</span>
            <span>Complete</span>
        </div>
    </div>

    <header class="cart-page-heading">
        <div>
            <p class="cart-eyebrow">SAKI / YOUR BAG</p>
            <h1>Your Shopping Bag</h1>
            <p class="cart-page-subtitle">
                Check your items before moving to checkout.
            </p>
        </div>

        <?php if (!empty($cartItems)): ?>
            <span class="cart-item-count">
                <?php echo (int)$totalQuantity; ?>
                <?php echo $totalQuantity === 1 ? 'item' : 'items'; ?>
            </span>
        <?php endif; ?>
    </header>

    <?php if ($cartMessage !== ''): ?>
        <div class="cart-notice <?php echo htmlspecialchars($cartMessageType); ?>">
            <?php echo htmlspecialchars($cartMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($cartItems)): ?>

        <div class="cart-page-layout">

            <section class="cart-list" aria-label="Items in your shopping bag">

                <div class="cart-list-heading">
                    <span>Product</span>
                    <span class="cart-price-heading">Price</span>
                    <span class="cart-quantity-heading">Quantity</span>
                    <span class="cart-align-right">Total</span>
                    <span></span>
                </div>

                <?php foreach ($cartItems as $product): ?>

                    <?php
                    $id = (int)$product['product_id'];
                    $quantity = (int)$product['cart_quantity'];
                    $imagePath = cartImagePath($product);
                    ?>

                    <article class="cart-line-item">

                        <div class="cart-line-product">
                            <div class="cart-line-image">

                                <?php if ($imagePath !== ''): ?>
                                    <img
                                        src="<?php echo htmlspecialchars($imagePath); ?>"
                                        alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                    >
                                <?php else: ?>
                                    <span>
                                        <?php echo htmlspecialchars(substr($product['product_name'], 0, 1)); ?>
                                    </span>
                                <?php endif; ?>

                            </div>

                            <div class="cart-line-copy">
                                <h2>
                                    <?php echo htmlspecialchars($product['product_name']); ?>
                                </h2>

                                <p>SAKI skincare selection</p>
                            </div>
                        </div>

                        <div class="cart-line-price">
                            Rs. <?php echo number_format((float)$product['price'], 2); ?>
                        </div>

                        <div class="cart-line-quantity">

                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                                <input type="hidden" name="action" value="decrease">

                                <button
                                    type="submit"
                                    name="update_cart"
                                    aria-label="Decrease quantity"
                                >−</button>
                            </form>

                            <span><?php echo $quantity; ?></span>

                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                                <input type="hidden" name="action" value="increase">

                                <button
                                    type="submit"
                                    name="update_cart"
                                    aria-label="Increase quantity"
                                >+</button>
                            </form>

                        </div>

                        <strong class="cart-line-subtotal">
                            Rs. <?php echo number_format($product['line_total'], 2); ?>
                        </strong>

                        <form method="POST" class="cart-line-remove">
                            <input type="hidden" name="product_id" value="<?php echo $id; ?>">

                            <button
                                type="submit"
                                name="remove"
                                aria-label="Remove <?php echo htmlspecialchars($product['product_name']); ?>"
                                title="Remove item"
                            >×</button>
                        </form>

                    </article>

                <?php endforeach; ?>

                <div class="cart-list-footer">
                    <span>
                        <?php echo (int)$totalQuantity; ?>
                        items in your shopping bag
                    </span>

                    <form
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to clear your cart?');"
                    >
                        <button
                            type="submit"
                            name="clear_cart"
                            class="cart-clear-button"
                        >
                            Clear bag
                        </button>
                    </form>
                </div>

            </section>

            <!-- Order summary -->
            <aside class="cart-summary-card">

                <h2>Order Summary</h2>
                <p class="cart-summary-caption">
                    A summary of your selected items
                </p>

                <div class="cart-summary-row">
                    <span>Subtotal (<?php echo (int)$totalQuantity; ?> items)</span>
                    <strong>Rs. <?php echo number_format($cartSubtotal, 2); ?></strong>
                </div>

                <div class="cart-summary-row">
                    <span>Delivery</span>
                    <strong class="cart-free-label">Free</strong>
                </div>

                <div class="cart-summary-divider"></div>

                <div class="cart-summary-row cart-summary-total">
                    <span>Total</span>
                    <strong>Rs. <?php echo number_format($cartSubtotal, 2); ?></strong>
                </div>

                <a
                    href="../checkout/process_checkout.php"
                    class="cart-proceed-button"
                >
                    Continue to Checkout <span>→</span>
                </a>

                <a
                    href="../products/products.php"
                    class="cart-keep-shopping"
                >
                    ← Keep shopping
                </a>

                <p class="cart-summary-footnote">
                    Delivery is currently free.
                </p>

            </aside>

        </div>

    <?php else: ?>

        <section class="cart-empty-state">
            <div class="cart-empty-icon">🛍</div>

            <h2>Your shopping bag is empty</h2>

            <p>
                You haven't added anything yet. Explore our collection
                and find something you love.
            </p>

            <a href="../products/products.php" class="cart-shop-button">
                Explore Products →
            </a>
        </section>

    <?php endif; ?>

</main>

</body>
</html>
