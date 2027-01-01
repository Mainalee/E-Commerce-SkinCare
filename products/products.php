
<?php
session_start();
require_once '../config/database.php';
require_once '../track_visitor.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Fetch categories
$categoryResult = mysqli_query($conn, "SELECT * FROM categories");

// Search and category filter
$search = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);

$sql = "SELECT products.*, categories.category_name
        FROM products
        JOIN categories ON products.category_id = categories.category_id
        WHERE (products.product_name LIKE ? OR products.description LIKE ?)";

if ($category > 0) {
    $sql .= " AND products.category_id = ?";
}

$stmt = mysqli_prepare($conn, $sql);
$searchTerm = "%$search%";

if ($category > 0) {
    mysqli_stmt_bind_param($stmt, "ssi", $searchTerm, $searchTerm, $category);
} else {
    mysqli_stmt_bind_param($stmt, "ss", $searchTerm, $searchTerm);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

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

$cartCount = array_sum($_SESSION['cart']);

// SEO settings
if ($search !== '') {
    $pageTitle = "Search Results for " . $search . " | SAKI";
    $metaDescription = "Explore skincare products matching " . $search . " at SAKI Skincare Marketplace.";
} else {
    $pageTitle = "Skincare Products | SAKI Marketplace";
    $metaDescription = "Explore our skincare collection at SAKI. Find cleansers, moisturizers, serums, sunscreens and more.";
}

$metaKeywords = "skincare products, face wash, cleanser, moisturizer, sunscreen, serum, SAKI";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO Meta Tags -->
    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <meta name="description"
          content="<?php echo htmlspecialchars($metaDescription); ?>">

    <meta name="keywords"
          content="<?php echo htmlspecialchars($metaKeywords); ?>">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<script src="/Sadhana(046)/js/analytics.js" defer></script>
<body class="products-page">

<!-- Fixed SAKI Navigation -->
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

            <a href="../auth/register.php" class="nav-link nav-register">
                Register
            </a>
        </nav>

    </div>
</header>

<!-- Products Section -->
<main class="shop-container">

    <div class="shop-heading shop-heading-centered">
        <span class="section-label">EXPLORE OUR COLLECTION</span>
        <h2>Our Products</h2>
    </div>

    <!-- Search and Filter -->
    <form method="GET" class="shop-search">

        <input
            type="text"
            name="search"
            placeholder="Search your favourite products..."
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <select name="category">

            <option value="0">All Categories</option>

            <?php while ($cat = mysqli_fetch_assoc($categoryResult)) { ?>

                <option
                    value="<?php echo (int)$cat['category_id']; ?>"
                    <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                </option>

            <?php } ?>

        </select>

        <button type="submit">Search</button>

    </form>

    <!-- Product Grid -->
    <div class="products">

        <?php if (mysqli_num_rows($result) > 0) { ?>

            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                <div class="product-card">

                    <div class="product-image">

                        <img
                            src="../assets/images/<?php echo htmlspecialchars($images[$row['product_id']] ?? ''); ?>"
                            alt="<?php echo htmlspecialchars($row['product_name']); ?>"
                            loading="lazy"
                        >

                    </div>

                    <div class="product-info">

                        <span class="product-category">
                            <?php echo htmlspecialchars($row['category_name']); ?>
                        </span>
<h3>
                         <a href="product_details.php?id=<?php echo (int)$row['product_id']; ?>">
        <?php echo htmlspecialchars($row['product_name']); ?>
    </a>
</h3>
                        <p class="product-description">
                            <?php echo htmlspecialchars($row['description']); ?>
                        </p>

                        <div class="product-price">
                            Rs. <?php echo number_format($row['price'], 2); ?>
                        </div>

                        <p class="product-stock">

                            <?php if ($row['stock'] > 0) { ?>

                                <span class="stock-dot"></span>
                                In Stock: <?php echo (int)$row['stock']; ?>

                            <?php } else { ?>

                                <span class="out-of-stock">Out of Stock</span>

                            <?php } ?>

                        </p>

                    </div>

                    <!-- Product Actions -->
                    <div class="product-actions">

                        <form method="POST" action="../cart/cart.php">

                            <input
                                type="hidden"
                                name="product_id"
                                value="<?php echo (int)$row['product_id']; ?>"
                            >

                            <button
                                type="submit"
                                name="add_to_cart"
                                class="cart-icon-button"
                                title="Add to Cart"
                                aria-label="Add to Cart"
                                <?php echo ($row['stock'] <= 0) ? 'disabled' : ''; ?>
                            >
                                🛒
                            </button>

                        </form>

                        <form method="POST" action="../cart/cart.php">

                            <input
                                type="hidden"
                                name="product_id"
                                value="<?php echo (int)$row['product_id']; ?>"
                            >

                            <button
                                type="submit"
                                name="buy_now"
                                class="buy-now-button"
                                <?php echo ($row['stock'] <= 0) ? 'disabled' : ''; ?>
                            >
                                Buy Now
                            </button>

                        </form>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="no-products">
                <span>🌿</span>
                <h3>No products found</h3>
                <p>Try searching for something else.</p>
                <a href="products.php">View All Products</a>
            </div>

        <?php } ?>

    </div>

</main>

<!-- Floating Cart -->
<a href="../cart/cart.php" class="floating-cart" title="View Shopping Cart">

    🛒

    <span class="cart-count">
        <?php echo $cartCount; ?>
    </span>

</a>

</body>
</html>
