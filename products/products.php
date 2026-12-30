
<?php
require_once '../config/database.php';

// Fetch all categories
$categoryQuery = "SELECT * FROM categories";
$categories = mysqli_query($conn, $categoryQuery);

// Get search and category values
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Fetch products with category names
$sql = "SELECT products.*, categories.category_name
        FROM products
        JOIN categories
        ON products.category_id = categories.category_id
        WHERE (products.product_name LIKE ?
        OR products.description LIKE ?)";

// Apply category filter
if ($category !== '' && ctype_digit($category)) {
    $sql .= " AND products.category_id = ?";
}

$stmt = mysqli_prepare($conn, $sql);

$searchTerm = "%" . $search . "%";

if ($category !== '' && ctype_digit($category)) {
    $categoryId = (int)$category;
    mysqli_stmt_bind_param($stmt, "ssi", $searchTerm, $searchTerm, $categoryId);
} else {
    mysqli_stmt_bind_param($stmt, "ss", $searchTerm, $searchTerm);
}

// Execute query
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Skincare - Product Catalog</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<h1>Skincare Store</h1>
<h2>Our Products</h2>

<!-- Search and Category Filter -->
<form method="GET">

    <input type="text"
           name="search"
           placeholder="Search products..."
           value="<?php echo htmlspecialchars($search); ?>">

    <select name="category">
        <option value="">All Categories</option>

        <?php while ($cat = mysqli_fetch_assoc($categories)) { ?>
            <option value="<?php echo $cat['category_id']; ?>"
                <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat['category_name']); ?>
            </option>
        <?php } ?>

    </select>

    <button type="submit">Search</button>
</form>

<!-- Display Products -->
<div class="products">

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <div class="product-card">

                <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>

                <p><?php echo htmlspecialchars($row['description'] ?? ''); ?></p>

                <p>Category: <?php echo htmlspecialchars($row['category_name']); ?></p>

                <p>Price: Rs. <?php echo htmlspecialchars($row['price']); ?></p>

                <p>Stock: <?php echo htmlspecialchars($row['stock']); ?></p>

            </div>

        <?php } ?>

    <?php } else { ?>

        <p>No products found.</p>

    <?php } ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
