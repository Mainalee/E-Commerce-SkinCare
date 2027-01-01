<?php
session_start();
require_once '../config/database.php';
require_once '../track_visitor.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Get product ID
$product_id = (int)($_GET['id'] ?? 0);

if ($product_id <= 0) {
    die("Invalid product ID.");
}

// Fetch selected product
$sql = "SELECT products.*, categories.category_name
        FROM products
        JOIN categories ON products.category_id = categories.category_id
        WHERE products.product_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    die("Product not found.");
}

// Product images
$images = [
    1 => 'gentle.jpg',
    2 => 'cleanser.jpg',
    3 => 'moisturizer.jpg',
    4 => 'aloe.jpg',
    5 => 'spf.jpg',
    6 => 'mattespf.jpg',
    7 => 'vcserum.jpg',
    8 => 'hyaluronic.jpg',
    9 => 'liquidf.jpg',
    10 => 'tint.jpg',
    11 => 'miceller.jpg',
    12 => 'repaircream.jpg',
    13 => 'stickspg.jpg',
    14 => 'niacinamide.jpg',
    15 => 'compact.jpg'
];

$image = $images[$product_id] ?? '';

// Fetch related products from same category
$relatedSQL = "SELECT * FROM products
               WHERE category_id = ?
               AND product_id != ?
               LIMIT 4";

$relatedStmt = mysqli_prepare($conn, $relatedSQL);

mysqli_stmt_bind_param(
    $relatedStmt,
    "ii",
    $product['category_id'],
    $product_id
);

mysqli_stmt_execute($relatedStmt);
$relatedResult = mysqli_stmt_get_result($relatedStmt);

$cartCount = array_sum($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($product['product_name']); ?> | SAKI
    </title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="/Sadhana(046)/js/analytics.js" defer></script>
</head>

<body class="products-page">

<header class="shop-header">
    <div class="shop-navbar">

        <div class="nav-description nav-left">
            <span class="nav-label">YOUR DAILY DOSE OF GLOW</span>
            <p>Your favourite skincare, all in one place</p>
        </div>

        <div class="nav-brand">
            <h1>SAKI</h1>
            <span>SAFE &amp; KIND.</span>
        </div>

        <nav class="nav-links">
            <a href="../index.php" class="nav-link">Home</a>
            <a href="products.php" class="nav-link active">Products</a>
            <a href="../cart/cart.php" class="nav-link">Cart</a>
            <a href="../auth/login.php" class="nav-link">Login</a>
            <a href="../auth/register.php" class="nav-link nav-register">Register</a>
        </nav>

    </div>
</header>

<main class="shop-container">

    <p>
        <a href="products.php">← Back to Products</a>
    </p>

    <div class="product-card">

        <div class="product-image">
            <img
                src="../assets/images/<?php echo htmlspecialchars($image); ?>"
                alt="<?php echo htmlspecialchars($product['product_name']); ?>"
            >
        </div>

        <div class="product-info">

            <span class="product-category">
                <?php echo htmlspecialchars($product['category_name']); ?>
            </span>

            <h2><?php echo htmlspecialchars($product['product_name']); ?></h2>

            <p>
                <?php echo htmlspecialchars($product['description']); ?>
            </p>

            <h3>
                Rs. <?php echo number_format($product['price'], 2); ?>
            </h3>

            <p>
                <?php if ($product['stock'] > 0) { ?>
                    In Stock: <?php echo (int)$product['stock']; ?>
                <?php } else { ?>
                    Out of Stock
                <?php } ?>
            </p>

            <form method="POST" action="../cart/cart.php">

                <input
                    type="hidden"
                    name="product_id"
                    value="<?php echo (int)$product['product_id']; ?>"
                >

                <button
                    type="submit"
                    name="add_to_cart"
                    class="buy-now-button"
                    <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?>
                >
                    Add to Cart
                </button>

            </form>

        </div>

    </div>

    <!-- Related Products -->
    <section style="margin-top: 50px;">

        <div class="shop-heading">
            <span class="section-label">YOU MAY ALSO LIKE</span>
            <h2>Related Products</h2>
            <p>Explore more products from the same category.</p>
        </div>

        <div class="products">

            <?php if (mysqli_num_rows($relatedResult) > 0) { ?>

                <?php while ($related = mysqli_fetch_assoc($relatedResult)) { ?>

                    <div class="product-card">

                        <div class="product-image">
                            <img
                                src="../assets/images/<?php echo htmlspecialchars($images[$related['product_id']] ?? ''); ?>"
                                alt="<?php echo htmlspecialchars($related['product_name']); ?>"
                                loading="lazy"
                            >
                        </div>

                        <div class="product-info">

                            <h3>
                                <?php echo htmlspecialchars($related['product_name']); ?>
                            </h3>

                            <p>
                                <?php echo htmlspecialchars($related['description']); ?>
                            </p>

                            <div class="product-price">
                                Rs. <?php echo number_format($related['price'], 2); ?>
                            </div>

                            <p>
                                <?php echo ((int)$related['stock'] > 0)
                                    ? 'In Stock'
                                    : 'Out of Stock'; ?>
                            </p>

                        </div>

                        <div class="product-actions">

                            <a href="product_details.php?id=<?php echo (int)$related['product_id']; ?>">
                                View Details
                            </a>

                        </div>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <p>No related products found in this category.</p>

            <?php } ?>

        </div>

    </section>

</main>

<a href="../cart/cart.php" class="floating-cart" title="View Shopping Cart">
    🛒
    <span class="cart-count">
        <?php echo $cartCount; ?>
    </span>
</a>

</body>
</html>