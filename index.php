<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/track_visitor.php';
// The database connection file starts the session, but keep this page safe
// if the project later uses a different connection bootstrap.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cartCount = isset($_SESSION['cart']) && is_array($_SESSION['cart'])
    ? array_sum($_SESSION['cart'])
    : 0;

// Keep product image names consistent with products/products.php.
$productImages = [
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
    15 => 'compact.jpg',
];

$featuredProducts = [];
$productSql = "SELECT p.product_id, p.product_name, p.description, p.price, p.stock,
                      c.category_name
               FROM products p
               LEFT JOIN categories c ON c.category_id = p.category_id
               ORDER BY p.product_id ASC
               LIMIT 4";
$productResult = mysqli_query($conn, $productSql);
if ($productResult) {
    while ($product = mysqli_fetch_assoc($productResult)) {
        $featuredProducts[] = $product;
    }
}

$categories = [];
$categoryResult = mysqli_query($conn, "SELECT category_id, category_name FROM categories ORDER BY category_name ASC LIMIT 6");
if ($categoryResult) {
    while ($category = mysqli_fetch_assoc($categoryResult)) {
        $categories[] = $category;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover kind, everyday skincare at SAKI. Explore your skincare essentials and find your daily dose of glow.">
    <title>SAKI | Safe &amp; Kind Skincare</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/newsletter.css">
    <style>
        body.home-page { padding: 0; background: #FFFAFC; }
        .home-header { position: sticky; top: 0; z-index: 1000; background: rgba(255,255,255,.96); border-bottom: 1px solid #F0E1E7; box-shadow: 0 5px 18px rgba(169,87,115,.06); backdrop-filter: blur(12px); }
        .home-nav { width: min(1220px, calc(100% - 48px)); min-height: 82px; margin: auto; display: flex; align-items: center; justify-content: space-between; gap: 25px; }
        .home-logo { display: inline-flex; flex-direction: column; align-items: center; color: #C47791; font-size: 31px; line-height: 1; font-weight: 800; letter-spacing: 4px; }
        .home-logo span { margin-top: 6px; color: #A95773; font-size: 9px; letter-spacing: 2px; }
        .home-nav-links { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 25px; }
        .home-nav-links a { color: #315F4D; font-size: 13px; }
        .home-nav-links a:hover { color: #A95773; }
        .home-nav-links .home-register { padding: 10px 17px; border-radius: 25px; background: #FBEFF3; color: #A95773; }
        .home-cart { position: relative; }
        .home-cart-count { position: absolute; top: -10px; right: -13px; min-width: 18px; height: 18px; padding: 0 4px; display: grid; place-items: center; border-radius: 20px; background: #C47791; color: white; font-size: 10px; }
        .home-hero { width: min(1220px, calc(100% - 48px)); min-height: 490px; margin: 35px auto 70px; padding: clamp(35px, 7vw, 85px); display: grid; grid-template-columns: 1.1fr .9fr; align-items: center; gap: 35px; overflow: hidden; position: relative; border-radius: 28px; background: linear-gradient(120deg, #FBEFF3 0%, #FFF8FA 55%, #EAF2EC 100%); }
        .home-hero-copy { position: relative; z-index: 1; max-width: 570px; }
        .home-eyebrow { display: inline-block; margin-bottom: 17px; color: #A95773; font-size: 11px; font-weight: 800; letter-spacing: 2px; }
        .home-hero h1 { margin: 0 0 18px; color: #203B32; font-size: clamp(42px, 5.5vw, 68px); line-height: 1.06; letter-spacing: -2px; }
        .home-hero h1 em { color: #C47791; font-style: normal; }
        .home-hero-copy p { max-width: 460px; margin-bottom: 28px; color: #68766F; font-size: 15px; line-height: 1.8; }
        .home-hero-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 13px; }
        .home-button { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 23px; border-radius: 8px; background: #477F69; color: white; font-size: 13px; font-weight: 700; transition: transform .2s ease, background .2s ease; }
        .home-button:hover { transform: translateY(-2px); background: #315F4D; color: white; }
        .home-button-secondary { border: 1px solid #D9B6C2; background: rgba(255,255,255,.65); color: #A95773; }
        .home-button-secondary:hover { background: white; color: #A95773; }
        .home-hero-art { min-height: 310px; display: grid; place-items: center; position: relative; }
        .home-art-circle { width: min(330px, 75vw); aspect-ratio: 1; display: grid; place-items: center; position: relative; border: 1px solid rgba(196,119,145,.25); border-radius: 50%; background: radial-gradient(circle at 35% 30%, #FFFFFF 0 8%, #F7DDE6 9% 44%, #E9F1E9 45% 100%); box-shadow: 0 22px 55px rgba(169,87,115,.12); }
        .home-art-bottle { width: 105px; height: 205px; position: relative; border-radius: 20px 20px 25px 25px; background: linear-gradient(90deg, #D9E7DC, #FFFFFF 48%, #B9D0C0); box-shadow: 14px 18px 25px rgba(49,95,77,.15); transform: rotate(-8deg); }
        .home-art-bottle:before { content: ''; position: absolute; top: -31px; left: 30px; width: 45px; height: 35px; border-radius: 8px 8px 3px 3px; background: #477F69; }
        .home-art-bottle:after { content: 'SAKI'; position: absolute; top: 85px; left: 0; width: 100%; color: #477F69; text-align: center; font-size: 19px; font-weight: 800; letter-spacing: 3px; }
        .home-art-leaf { position: absolute; color: #477F69; font-size: 54px; opacity: .75; }
        .home-art-leaf.one { top: 12%; left: 7%; transform: rotate(-28deg); }
        .home-art-leaf.two { right: 3%; bottom: 12%; transform: rotate(35deg); }
        .home-trust-row { width: min(1080px, calc(100% - 48px)); margin: -28px auto 75px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
        .home-trust-item { padding: 18px; display: flex; align-items: center; justify-content: center; gap: 12px; border: 1px solid #F0E1E7; border-radius: 12px; background: white; }
        .home-trust-icon { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 50%; background: #EAF2EC; font-size: 18px; }
        .home-trust-item strong { display: block; color: #203B32; font-size: 12px; }
        .home-trust-item small { color: #68766F; font-size: 11px; }
        .home-section { width: min(1220px, calc(100% - 48px)); margin: 0 auto 85px; }
        .home-section-heading { margin-bottom: 28px; text-align: center; }
        .home-section-heading h2 { margin: 0 0 8px; font-size: clamp(27px, 3vw, 35px); font-weight: 800; }
        .home-section-heading p { font-size: 13px; }
        .home-category-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 15px; }
        .home-category { min-height: 115px; padding: 20px 15px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 9px; border: 1px solid #F0E1E7; border-radius: 13px; background: white; text-align: center; transition: transform .2s ease, border-color .2s ease; }
        .home-category:hover { transform: translateY(-4px); border-color: #D9B6C2; }
        .home-category-icon { font-size: 25px; }
        .home-category strong { color: #315F4D; font-size: 12px; }
        .home-products { grid-template-columns: repeat(auto-fit, minmax(215px, 1fr)); }
        .home-products .product-card { min-width: 0; }
        .home-view-all { display: flex; justify-content: center; margin-top: 28px; }
        .home-bottom-banner { padding: clamp(28px, 5vw, 55px); display: flex; align-items: center; justify-content: space-between; gap: 25px; border-radius: 20px; background: #EAF2EC; }
        .home-bottom-banner h2 { margin-bottom: 7px; font-size: clamp(23px, 3vw, 30px); }
        .home-bottom-banner p { font-size: 13px; }
        .home-footer { padding: 30px 24px; background: #203B32; color: #FBEFF3; text-align: center; }
        .home-footer strong { color: white; font-size: 21px; letter-spacing: 3px; }
        .home-footer p { margin-top: 8px; color: #D7E3DB; font-size: 11px; }
        @media (max-width: 760px) {
            .home-nav { width: calc(100% - 32px); min-height: 75px; flex-wrap: wrap; justify-content: center; padding: 13px 0; gap: 13px; }
            .home-logo { font-size: 26px; }
            .home-nav-links { justify-content: center; gap: 15px; }
            .home-nav-links a { font-size: 12px; }
            .home-hero { width: calc(100% - 28px); margin: 18px auto 55px; grid-template-columns: 1fr; text-align: center; }
            .home-hero-copy { margin: auto; }
            .home-hero-copy p { margin-left: auto; margin-right: auto; }
            .home-hero-actions { justify-content: center; }
            .home-hero-art { min-height: 250px; }
            .home-art-circle { width: 230px; }
            .home-art-bottle { transform: scale(.8) rotate(-8deg); }
            .home-trust-row { grid-template-columns: 1fr; margin-top: -30px; }
            .home-section { width: calc(100% - 30px); margin-bottom: 60px; }
            .home-bottom-banner { flex-direction: column; align-items: flex-start; }
        }
    </style>

</head>
<script src="/Sadhana(046)/js/analytics.js" defer></script>
<body class="home-page">
<header class="home-header">
    
    <nav class="home-nav" aria-label="Main navigation">
        <a class="home-logo" href="index.php" aria-label="SAKI home">SAKI<span>SAFE &amp; KIND.</span></a>
        <div class="home-nav-links">
            <a href="index.php">Home</a>
            <a href="products/products.php">Products</a>
            <a class="home-cart" href="cart/cart.php">Cart</a>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="auth/login.php">Login</a>
                <a class="home-register" href="auth/register.php">Register</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<main>
    <section class="home-hero">
        <div class="home-hero-copy">
            <span class="home-eyebrow">YOUR DAILY DOSE OF GLOW</span>
            <h1>Your favourite skincare,<br><em>All in one place</em></h1>
            <p>Find your everyday skincare favourites in one kind, simple place. Explore essentials made to help you feel fresh, confident, and cared for.</p>
            <div class="home-hero-actions">
                <a class="home-button" href="products/products.php">Shop the collection&nbsp; →</a>
                <a class="home-button home-button-secondary" href="#why-saki">Discover SAKI</a>
            </div>
        </div>
        <div class="home-hero-art" aria-hidden="true">
            <div class="home-art-circle">
                <span class="home-art-leaf one">✦</span>
                <div class="home-art-bottle"></div>
                <span class="home-art-leaf two">✧</span>
            </div>
        </div>
    </section>

    <section class="home-trust-row" id="why-saki" aria-label="Why shop with SAKI">
    <div class="home-trust-item"><span class="home-trust-icon">💯</span><div><strong>100% Authentic</strong><small>Genuine brand products</small></div></div>
    <div class="home-trust-item"><span class="home-trust-icon">🤝</span><div><strong>Original Sellers</strong><small>Sourced from trusted owners</small></div></div>
    <div class="home-trust-item"><span class="home-trust-icon">✨</span><div><strong>Quality You Trust</strong><small>Real products, honest care</small></div></div>
</section>

    <?php if (!empty($categories)): ?>
    <section class="home-section">
        <div class="home-section-heading">
            <span class="section-label">FIND YOUR FAVOURITES</span>
            <h2>Shop by category</h2>
            <p>A little care for every part of your routine.</p>
        </div>
        <div class="home-category-grid">
            <?php foreach ($categories as $index => $category): ?>
                <a class="home-category" href="products/products.php?category=<?php echo (int)$category['category_id']; ?>">
                    <span class="home-category-icon" aria-hidden="true"><?php echo ['🌸', '🌿', '💧', '☀️', '✨', '♡'][$index % 6]; ?></span>
                    <strong><?php echo htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="home-section">
        <div class="home-section-heading">
            <span class="section-label">A GOOD PLACE TO START</span>
            <h2>Customer favourites</h2>
            <p>Explore a few picks from the SAKI collection.</p>
        </div>
        <?php if (!empty($featuredProducts)): ?>
            <div class="products home-products">
                <?php foreach ($featuredProducts as $product): ?>
                    <?php $imageName = $productImages[(int)$product['product_id']] ?? ''; ?>
                    <article class="product-card">
                        <div class="product-image">
                            <?php if ($imageName !== ''): ?>
                                <img src="assets/images/<?php echo htmlspecialchars($imageName, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                            <?php else: ?>
                                <span aria-hidden="true">🌿</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Skincare', ENT_QUOTES, 'UTF-8'); ?></span>
                            <h3><?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="product-price">Rs. <?php echo number_format((float)$product['price'], 2); ?></div>
                            <p class="product-stock">
                                <?php if ((int)$product['stock'] > 0): ?><span class="stock-dot"></span> In Stock
                                <?php else: ?><span class="out-of-stock">Out of Stock</span><?php endif; ?>
                            </p>
                        </div>
                        <div class="product-actions">
                            <a class="buy-now-button" style="display:flex;align-items:center;justify-content:center;text-decoration:none;" href="products/products.php">View product</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-products"><span>🌿</span><h3>Your collection is waiting</h3><p>Products will appear here once they are added to the store.</p></div>
        <?php endif; ?>
        <div class="home-view-all"><a class="home-button" href="products/products.php">View all products&nbsp; →</a></div>
    </section>

    <section class="home-section">
        <div class="home-bottom-banner">
            <div><span class="section-label">READY FOR YOUR ROUTINE?</span><h2>Your next favourite is waiting.</h2><p>Browse the collection and find something that feels just right.</p></div>
            <a class="home-button" href="products/products.php">Explore SAKI&nbsp; →</a>
        </div>
    </section>
</main>


<section class="newsletter-section">

    <h2>Join Our Newsletter</h2>
    <p>Get skincare tips and exclusive offers!</p>

    <form action="newsletter/subscribe.php" method="POST">
        <input
            type="email"
            name="email"
            placeholder="Enter your email"
            required
        >

        <button type="submit">Subscribe</button>
    </form>
</section>

<footer class="home-footer">
    <strong>SAKI</strong>
    <p>SAFE &amp; KIND. &nbsp;|&nbsp; Your daily dose of glow.</p>
    <p>SA: Sadhana, KI: Krishika </p>
    <p>&copy; <?php echo date('Y'); ?> SAKI. All rights reserved.</p>
    
</footer>

<!-- Floating Cart -->
<a href="../cart/cart.php" class="floating-cart" title="View Shopping Cart">

    🛒

    <span class="cart-count">
        <?php echo $cartCount; ?>
    </span>

</a>
</body>
</html>

