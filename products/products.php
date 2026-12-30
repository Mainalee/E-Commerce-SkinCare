
<?php
session_start();
require_once '../config/database.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Fetch categories
$categoryResult = mysqli_query($conn, "SELECT * FROM categories");

// Search and filter
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$sql = "SELECT products.*, categories.category_name
        FROM products
        JOIN categories ON products.category_id = categories.category_id
        WHERE (products.product_name LIKE ? OR products.description LIKE ?)";

if ($category != '') {
    $sql .= " AND products.category_id = ?";
}

$stmt = mysqli_prepare($conn, $sql);
$searchTerm = "%" . $search . "%";

if ($category != '') {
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
    9 => 'foundation.jpg',
    10 => 'tint.jpg',
    11 => 'miceller.jpg',
    12 => 'repaircream.jpg',
    13 => 'stickspg.jpg',
    14 => 'niacinamide.jpg',
    15 => 'compact.jpg'
];

// Cart item count
$cartCount = array_sum($_SESSION['cart']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Skincare Store</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<h1>Skincare Store</h1>
<h2>Our Products</h2>

<form method="GET" class="search-form">
    <input
        type="text"
        name="search"
        placeholder="Search products..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <select name="category">
        <option value="">All Categories</option>

        <?php while ($cat = mysqli_fetch_assoc($categoryResult)) { ?>
            <option value="<?php echo $cat['category_id']; ?>"
                <?php if ($category == $cat['category_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($cat['category_name']); ?>
            </option>
        <?php } ?>
    </select>

    <button type="submit">Search</button>
</form>

<div class="products">

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <div class="product-card">

                <img
                    src="../assets/images/<?php echo htmlspecialchars($images[$row['product_id']] ?? ''); ?>"
                    alt="<?php echo htmlspecialchars($row['product_name']); ?>"
                >

                <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>

                <p><?php echo htmlspecialchars($row['description']); ?></p>

                <p>Category: <?php echo htmlspecialchars($row['category_name']); ?></p>

                <p>Rs. <?php echo number_format($row['price'], 2); ?></p>

                <p>Stock: <?php echo (int)$row['stock']; ?></p>

                <div class="product-actions">

                    <!-- Add to Cart: icon only -->
                    <form method="POST" action="../cart/cart.php">
                        <input type="hidden" name="product_id"
                               value="<?php echo (int)$row['product_id']; ?>">

                        <button
                            type="submit"
                            name="add_to_cart"
                            class="cart-icon-button"
                            title="Add to Cart"
                            aria-label="Add to Cart"
                            <?php echo ($row['stock'] <= 0) ? 'disabled' : ''; ?>
                        >🛒</button>
                    </form>

                    <!-- Buy Now -->
                    <form method="POST" action="../cart/cart.php">
                        <input type="hidden" name="product_id"
                               value="<?php echo (int)$row['product_id']; ?>">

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

        <p>No products found.</p>

    <?php } ?>

</div>

<!-- Floating Cart Icon -->
<a href="../cart/cart.php" class="floating-cart" title="View Cart">
    🛒
    <span class="cart-count"><?php echo $cartCount; ?></span>
</a>

</body>
</html>
