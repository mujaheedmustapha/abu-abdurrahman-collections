<?php

require_once 'config/database.php';
require_once 'includes/customer_auth.php';

$pageTitle = "ABU-ABDURRAHMAN COLLECTIONS | Online Shopping";

$search = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

$hasFilter = ($search !== '' || $categoryId > 0);


// ==========================================
// FETCH ACTIVE CATEGORIES
// ==========================================

$stmt = $pdo->query("
    SELECT *
    FROM categories
    WHERE status = 'active'
    ORDER BY category_name ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// FETCH ACTIVE PRODUCTS
// ==========================================

$sql = "
    SELECT
        p.*,
        c.category_name,
        pi.image_path
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    LEFT JOIN product_images pi
        ON pi.product_id = p.id
        AND pi.is_primary = 1
    WHERE p.status = 'active'
    AND p.deleted_at IS NULL
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            p.product_name LIKE ?
            OR p.description LIKE ?
            OR p.sku LIKE ?
        )
    ";

    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($categoryId > 0) {
    $sql .= " AND p.category_id = ? ";
    $params[] = $categoryId;
}

$sql .= "
    ORDER BY p.featured DESC, p.created_at DESC
    LIMIT 40
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// FETCH BEST SELLING PRODUCTS
// ==========================================

$bestSellers = [];

if (!$hasFilter) {

    $bestSellerStmt = $pdo->query("

        SELECT
            p.*,
            c.category_name,
            pi.image_path,
            bs.total_sold

        FROM (

            SELECT
                oi.product_id,
                SUM(oi.quantity) AS total_sold

            FROM order_items oi

            INNER JOIN orders o
                ON oi.order_id = o.id

            WHERE
                oi.product_id IS NOT NULL
                AND o.order_status IN (
                    'confirmed',
                    'processing',
                    'shipped',
                    'delivered'
                )

            GROUP BY oi.product_id

            ORDER BY total_sold DESC

            LIMIT 8

        ) bs

        INNER JOIN products p
            ON bs.product_id = p.id

        LEFT JOIN categories c
            ON p.category_id = c.id

        LEFT JOIN product_images pi
            ON pi.product_id = p.id
            AND pi.is_primary = 1

        WHERE
            p.status = 'active'
            AND p.deleted_at IS NULL

        ORDER BY
            bs.total_sold DESC,
            p.created_at DESC

    ");

    $bestSellers = $bestSellerStmt->fetchAll(PDO::FETCH_ASSOC);

}


// ==========================================
// FETCH NEW ARRIVALS
// ==========================================

$newArrivals = [];

if (!$hasFilter) {

    $newArrivalStmt = $pdo->query("

        SELECT
            p.*,
            c.category_name,
            pi.image_path

        FROM products p

        LEFT JOIN categories c
            ON p.category_id = c.id

        LEFT JOIN product_images pi
            ON pi.product_id = p.id
            AND pi.is_primary = 1

        WHERE
            p.status = 'active'
            AND p.deleted_at IS NULL

        ORDER BY
            p.created_at DESC,
            p.id DESC

        LIMIT 8

    ");

    $newArrivals = $newArrivalStmt->fetchAll(PDO::FETCH_ASSOC);

}


// ==========================================
// FETCH SPECIAL OFFERS
// ==========================================

$specialOffers = [];

if (!$hasFilter) {

    $specialOfferStmt = $pdo->query("

        SELECT
            p.*,
            c.category_name,
            pi.image_path,

            ROUND(
                ((p.price - p.discount_price) / p.price) * 100
            ) AS discount_percentage

        FROM products p

        LEFT JOIN categories c
            ON p.category_id = c.id

        LEFT JOIN product_images pi
            ON pi.product_id = p.id
            AND pi.is_primary = 1

        WHERE
            p.status = 'active'
            AND p.deleted_at IS NULL
            AND p.price > 0
            AND p.discount_price > 0
            AND p.discount_price < p.price

        ORDER BY
            discount_percentage DESC,
            p.created_at DESC

        LIMIT 8

    ");

    $specialOffers = $specialOfferStmt->fetchAll(PDO::FETCH_ASSOC);

}


// ==========================================
// CART COUNT
// ==========================================

$cartCount = 0;

if (!empty($_SESSION['cart'])) {

    foreach ($_SESSION['cart'] as $quantity) {
        $cartCount += (int)$quantity;
    }

}


// ==========================================
// FETCH CUSTOMER WISHLIST
// ==========================================

$wishlistProductIds = [];

if (!empty($_SESSION['customer_id'])) {

    $stmt = $pdo->prepare("
        SELECT product_id
        FROM wishlists
        WHERE user_id = ?
    ");

    $stmt->execute([
        (int)$_SESSION['customer_id']
    ]);

    $wishlistProductIds = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );

}


// ==========================================
// CATEGORY IMAGES
// KEEPING YOUR ORIGINAL IMAGE PATHS
// ==========================================

function homepageCategoryImage($name) {

    $name = strtolower(trim($name));

    $images = [
        'baby wears' => 'babies.jpeg',
        'clothing and under wears' => 'sports.jpeg',
        'cosmetics' => 'cosmetics.jpeg',
        'hips and breasts' => 'hips.jpeg',
        'maganin basur' => 'Maganin_basur.jpeg',
        'maganin mata' => 'maganin_mata.jpeg',
        'maganin maza' => 'maganin_maza.jpeg',
        'maganin olsa' => 'ulcer.jpeg',
        'maganin sanyi' => 'maganin_sanyi.jpeg',
        'natural oils' => 'oils.jpeg',
        'other items' => 'other-items.png',
        'sport wears' => 'sports.jpeg',
        'typhoid' => 'Typhoid.jpeg'
    ];

    foreach ($images as $keyword => $image) {

        if (strpos($name, $keyword) !== false) {
            return 'assets/images/' . $image;
        }
    }

    return 'assets/images/other-items.png';
}


// ==========================================
// REUSABLE PRODUCT CARD
// ==========================================

function renderHomepageProductCard($product, $wishlistProductIds = [], $type = '') {

    $productId = (int)$product['id'];

    $productName = htmlspecialchars(
        $product['product_name'],
        ENT_QUOTES,
        'UTF-8'
    );

    $categoryName = htmlspecialchars(
        $product['category_name'] ?? 'General',
        ENT_QUOTES,
        'UTF-8'
    );

    $imagePath = $product['image_path'] ?? '';

    $price = (float)$product['price'];

    $discount = (float)($product['discount_price'] ?? 0);

    $hasDiscount = (
        $discount > 0 &&
        $discount < $price
    );

    $finalPrice = $hasDiscount ? $discount : $price;

    $percentage = 0;

    if ($hasDiscount && $price > 0) {

        $percentage = round(
            (($price - $discount) / $price) * 100
        );

    }

    $stock = (int)$product['stock_quantity'];

    $isWishlisted = in_array(
        $productId,
        $wishlistProductIds,
        true
    );

    ?>

    <div class="product-card">

        <div class="product-image">

            <?php if ($type === 'best'): ?>

                <span class="best-seller-badge">
                    🏆 BEST SELLER
                </span>

            <?php elseif ($type === 'new'): ?>

                <span class="new-arrival-badge">
                    NEW ARRIVAL
                </span>

            <?php elseif ($type === 'offer'): ?>

                <span class="offer-badge">
                    SAVE <?= (int)($product['discount_percentage'] ?? $percentage) ?>%
                </span>

            <?php endif; ?>


            <?php if ($percentage > 0 && $type !== 'offer'): ?>

                <span class="discount-badge">
                    -<?= $percentage ?>%
                </span>

            <?php endif; ?>


            <?php if (!empty($product['featured']) && $type === ''): ?>

                <span class="featured-badge">
                    FEATURED
                </span>

            <?php endif; ?>


            <?php if (!empty($imagePath)): ?>

                <img
                    src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= $productName ?>"
                    loading="lazy"
                >

            <?php else: ?>

                <div class="no-image">
                    No Image Available
                </div>

            <?php endif; ?>

        </div>


        <div class="product-info">

            <p class="product-category">
                <?= $categoryName ?>
            </p>


            <h3>
                <?= $productName ?>
            </h3>


            <p class="price">

                ₦<?= number_format($finalPrice, 2) ?>

                <?php if ($hasDiscount): ?>

                    <span class="old-price">
                        ₦<?= number_format($price, 2) ?>
                    </span>

                <?php endif; ?>

            </p>


            <?php if ($type === 'best'): ?>

                <p class="best-seller-quantity">
                    ✓ <?= (int)$product['total_sold'] ?> sold
                </p>

            <?php elseif ($type === 'new'): ?>

                <p class="best-seller-quantity">
                    Added:
                    <?= !empty($product['created_at'])
                        ? date('d M Y', strtotime($product['created_at']))
                        : 'Recently'
                    ?>
                </p>

            <?php endif; ?>


            <p class="stock <?= $stock <= 0 ? 'out' : '' ?>">

                <?= $stock > 0
                    ? '✓ In Stock'
                    : '✕ Out of Stock'
                ?>

            </p>


            <a
                href="product.php?id=<?= $productId ?>"
                class="view-button"
            >
                VIEW PRODUCT
            </a>


            <?php if ($stock > 0): ?>

                <form
                    method="POST"
                    action="add_to_cart.php"
                    class="homepage-cart-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(customer_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= $productId ?>"
                    >

                    <input
                        type="hidden"
                        name="quantity"
                        value="1"
                    >

                    <button
                        type="submit"
                        class="homepage-add-cart"
                    >
                        🛒 ADD TO CART
                    </button>

                </form>

            <?php else: ?>

                <button
                    type="button"
                    class="homepage-out-stock"
                    disabled
                >
                    OUT OF STOCK
                </button>

            <?php endif; ?>


            <?php if (!empty($_SESSION['customer_id'])): ?>

                <?php if ($isWishlisted): ?>

                    <a
                        href="wishlist.php"
                        class="homepage-wishlist-saved"
                    >
                        ♥ SAVED
                    </a>

                <?php else: ?>

                    <form
                        method="POST"
                        action="add_to_wishlist.php"
                        class="homepage-wishlist-form"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(customer_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= $productId ?>"
                        >

                        <button
                            type="submit"
                            class="homepage-wishlist-btn"
                        >
                            ♡ ADD TO WISHLIST
                        </button>

                    </form>

                <?php endif; ?>

            <?php else: ?>

                <a
                    href="login.php"
                    class="homepage-wishlist-login"
                >
                    ♡ LOGIN TO SAVE
                </a>

            <?php endif; ?>

        </div>

    </div>

    <?php
}


require_once 'includes/header.php';

?>


<style>

/* ==========================================
   GLOBAL HOMEPAGE STYLES
========================================== */

:root {
    --primary: #126b3a;
    --primary-dark: #094b28;
    --primary-light: #e9f5ed;
    --gold: #d6a629;
    --white: #ffffff;
    --background: #f5f7f5;
    --text: #242424;
    --muted: #777777;
    --border: #e8ece8;
    --shadow: 0 5px 20px rgba(0,0,0,0.06);
}

.homepage {
    background: var(--background);
    padding-bottom: 40px;
}

.homepage * {
    box-sizing: border-box;
}

.home-container {
    width: 94%;
    max-width: 1350px;
    margin: auto;
}

.homepage a {
    text-decoration: none;
}


/* ==========================================
   PROFESSIONAL HERO SLIDER
========================================== */

.hero-slider {
    position: relative;
    min-height: 430px;
    overflow: hidden;
    border-radius: 0 0 18px 18px;
    margin-bottom: 35px;
    background: #094b28;
}

.hero-slide {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    background-size: cover;
    background-position: center right;
    background-repeat: no-repeat;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.8s ease, visibility 0.8s ease;
}

.hero-slide.active {
    opacity: 1;
    visibility: visible;
    z-index: 1;
}

.hero-slide::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        rgba(5,58,30,0.97) 0%,
        rgba(5,58,30,0.88) 42%,
        rgba(5,58,30,0.45) 75%,
        rgba(5,58,30,0.15) 100%
    );
}

.hero-content {
    width: 94%;
    max-width: 1350px;
    margin: auto;
    position: relative;
    z-index: 2;
    padding: 65px 20px;
    color: white;
}

.hero-tag {
    display: inline-block;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.25);
    padding: 9px 17px;
    border-radius: 30px;
    font-size: 13px;
    margin-bottom: 20px;
    letter-spacing: 1px;
}

.hero-content h1 {
    font-size: clamp(30px, 5vw, 52px);
    max-width: 700px;
    line-height: 1.2;
    margin-bottom: 18px;
    font-weight: 800;
}

.hero-content h1 span {
    color: #f2c94c;
}

.hero-content p {
    font-size: 16px;
    line-height: 1.8;
    max-width: 600px;
    color: rgba(255,255,255,0.95);
    margin-bottom: 28px;
}

.hero-buttons {
    display: flex;
    gap: 13px;
    flex-wrap: wrap;
}

.hero-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 14px 27px;
    border-radius: 6px;
    font-weight: 700;
    transition: 0.3s;
}

.hero-primary {
    background: var(--gold);
    color: #202020;
}

.hero-primary:hover {
    background: #f0bd35;
    transform: translateY(-3px);
}

.hero-secondary {
    background: white;
    color: var(--primary);
}

.hero-secondary:hover {
    background: #eeeeee;
    transform: translateY(-3px);
}


/* SLIDER ARROWS */

.hero-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 5;
    width: 43px;
    height: 43px;
    border: none;
    border-radius: 50%;
    background: rgba(255,255,255,0.85);
    color: var(--primary);
    font-size: 24px;
    cursor: pointer;
    transition: 0.3s;
}

.hero-arrow:hover {
    background: var(--gold);
}

.hero-prev {
    left: 20px;
}

.hero-next {
    right: 20px;
}


/* SLIDER DOTS */

.hero-dots {
    position: absolute;
    bottom: 22px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 9px;
    z-index: 5;
}

.hero-dot {
    width: 11px;
    height: 11px;
    border: none;
    border-radius: 50%;
    background: rgba(255,255,255,0.55);
    cursor: pointer;
    transition: 0.3s;
}

.hero-dot.active {
    width: 28px;
    border-radius: 10px;
    background: var(--gold);
}


/* ==========================================
   TRUST SECTION
========================================== */

.trust-section {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 45px;
}

.trust-item {
    background: white;
    padding: 20px 12px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: var(--shadow);
}

.trust-icon {
    font-size: 27px;
}

.trust-item h4 {
    font-size: 13px;
    margin-bottom: 5px;
    color: var(--text);
}

.trust-item p {
    font-size: 11px;
    color: var(--muted);
    margin: 0;
}


/* ==========================================
   SECTION HEADINGS
========================================== */

.home-section {
    margin-bottom: 45px;
}

.home-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 22px;
}

.home-section-title {
    font-size: 23px;
    color: var(--text);
    font-weight: 800;
    position: relative;
    padding-left: 13px;
}

.home-section-title::before {
    content: "";
    position: absolute;
    left: 0;
    top: 3px;
    width: 4px;
    height: 25px;
    background: var(--primary);
    border-radius: 5px;
}

.home-view-all {
    color: var(--primary);
    font-size: 13px;
    font-weight: 700;
}


/* ==========================================
   CATEGORY SECTION
========================================== */

.category-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
}

.category-card {
    background: white;
    padding: 23px 12px;
    border-radius: 10px;
    border: 1px solid var(--border);
    text-align: center;
    transition: 0.3s;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 155px;
}

.category-card:hover {
    border-color: var(--primary);
    transform: translateY(-5px);
    box-shadow: var(--shadow);
}

.category-card.active {
    background: var(--primary-light);
    border: 2px solid var(--primary);
}

.category-icon {
    width: 100%;
    height: 105px;
    display: block;
    overflow: hidden;
    background: var(--primary-light);
    border-radius: 8px;
    margin-bottom: 12px;
}

.category-icon img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    transition: transform 0.35s ease;
}

.category-card:hover .category-icon img {
    transform: scale(1.07);
}

.category-card h3 {
    font-size: 12px;
    font-weight: 700;
    color: var(--text);
    line-height: 1.5;
}


/* ==========================================
   PROMOTIONAL BANNER
========================================== */

.promo-banner {
    background: linear-gradient(110deg, #0b512b, #198754);
    padding: 28px 30px;
    border-radius: 12px;
    margin-bottom: 45px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    color: white;
}

.promo-banner h2 {
    font-size: 23px;
    margin-bottom: 8px;
}

.promo-banner p {
    font-size: 13px;
    color: rgba(255,255,255,0.85);
}

.promo-banner a {
    background: var(--gold);
    color: #222;
    padding: 13px 23px;
    border-radius: 5px;
    font-weight: 700;
    white-space: nowrap;
}


/* ==========================================
   PRODUCT GRID
========================================== */

.product-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.product-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid var(--border);
    transition: 0.3s;
    position: relative;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.09);
}

.product-image {
    height: 220px;
    background: #f8f9f8;
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 12px;
    transition: 0.4s;
}

.product-card:hover .product-image img {
    transform: scale(1.06);
}

.discount-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #e53935;
    color: white;
    padding: 6px 9px;
    font-size: 11px;
    font-weight: 800;
    border-radius: 4px;
    z-index: 2;
}

.featured-badge {
    position: absolute;
    top: 12px;
    right: 10px;
    background: var(--gold);
    color: #222;
    padding: 5px 8px;
    font-size: 10px;
    font-weight: 800;
    border-radius: 4px;
    z-index: 2;
}

.best-seller-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #126b3a;
    color: #fff;
    padding: 6px 10px;
    font-size: 10px;
    font-weight: 800;
    border-radius: 4px;
    z-index: 3;
}

.new-arrival-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #1976d2;
    color: #fff;
    padding: 6px 10px;
    font-size: 10px;
    font-weight: 800;
    border-radius: 4px;
    z-index: 3;
}

.offer-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #e53935;
    color: #fff;
    padding: 6px 10px;
    font-size: 10px;
    font-weight: 800;
    border-radius: 4px;
    z-index: 3;
}

.best-seller-quantity {
    font-size: 11px;
    color: #198754;
    font-weight: 700;
    margin-top: 8px;
}

.no-image {
    color: #999;
    font-size: 13px;
}


/* ==========================================
   PRODUCT INFORMATION
========================================== */

.product-info {
    padding: 15px;
}

.product-category {
    font-size: 10px;
    color: var(--primary);
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.product-info h3 {
    font-size: 14px;
    font-weight: 600;
    line-height: 1.5;
    height: 42px;
    overflow: hidden;
    margin-bottom: 10px;
    color: #292929;
}

.price {
    font-size: 19px;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 5px;
}

.old-price {
    font-size: 12px;
    color: #999;
    text-decoration: line-through;
    font-weight: 400;
    margin-left: 5px;
}

.stock {
    font-size: 11px;
    color: #198754;
    margin-top: 8px;
}

.stock.out {
    color: #dc3545;
}

.product-info .view-button {
    display: block;
    width: 100%;
    padding: 11px;
    margin-top: 13px;
    background: var(--primary-light);
    color: var(--primary);
    border-radius: 5px;
    text-align: center;
    font-size: 12px;
    font-weight: 700;
    transition: 0.3s;
}

.product-info .view-button:hover {
    background: var(--primary);
    color: white;
}

.homepage-cart-form {
    margin-top: 9px;
}

.homepage-add-cart {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 5px;
    background: var(--primary);
    color: white;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.3s;
}

.homepage-add-cart:hover {
    background: var(--primary-dark);
}

.homepage-out-stock {
    width: 100%;
    padding: 12px;
    margin-top: 9px;
    border: none;
    border-radius: 5px;
    background: #eeeeee;
    color: #777;
    cursor: not-allowed;
    font-size: 12px;
}


/* ==========================================
   WISHLIST BUTTON
========================================== */

.homepage-wishlist-form {
    margin-top: 9px;
}

.homepage-wishlist-btn {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--primary);
    border-radius: 5px;
    background: white;
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.3s;
}

.homepage-wishlist-btn:hover {
    background: var(--primary-light);
}

.homepage-wishlist-saved {
    display: block;
    width: 100%;
    padding: 12px;
    margin-top: 9px;
    border-radius: 5px;
    background: var(--primary-light);
    color: var(--primary);
    text-align: center;
    font-size: 12px;
    font-weight: 700;
}

.homepage-wishlist-login {
    display: block;
    width: 100%;
    padding: 12px;
    margin-top: 9px;
    border: 1px solid var(--primary);
    border-radius: 5px;
    background: white;
    color: var(--primary);
    text-align: center;
    font-size: 12px;
    font-weight: 700;
}


/* ==========================================
   EMPTY PRODUCTS
========================================== */

.empty-message {
    background: white;
    padding: 55px 20px;
    border-radius: 10px;
    text-align: center;
}

.empty-message h3 {
    font-size: 22px;
    margin-bottom: 12px;
}

.empty-message p {
    color: var(--muted);
    font-size: 14px;
}

.empty-message a {
    display: inline-block;
    background: var(--primary);
    color: white;
    padding: 12px 25px;
    border-radius: 5px;
}


/* ==========================================
   SEARCH RESULTS
========================================== */

.search-result-info {
    background: white;
    padding: 15px 18px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
    color: var(--muted);
}


/* ==========================================
   RESPONSIVE DESIGN
========================================== */

@media(max-width: 1000px) {

    .product-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .category-grid {
        grid-template-columns: repeat(4, 1fr);
    }

    .trust-section {
        grid-template-columns: repeat(2, 1fr);
    }

}


@media(max-width: 650px) {

    .hero-slider {
        min-height: 390px;
    }

    .hero-slide {
        background-position: 68% center;
    }

    .hero-slide::before {
        background: linear-gradient(
            90deg,
            rgba(5,58,30,0.96) 0%,
            rgba(5,58,30,0.87) 55%,
            rgba(5,58,30,0.45) 100%
        );
    }

    .hero-content {
        padding: 45px 15px;
    }

    .hero-content h1 {
        font-size: 31px;
    }

    .hero-content p {
        font-size: 13px;
    }

    .hero-tag {
        font-size: 10px;
    }

    .hero-button {
        padding: 12px 17px;
        font-size: 12px;
    }

    .hero-arrow {
        width: 34px;
        height: 34px;
        font-size: 19px;
    }

    .hero-prev {
        left: 8px;
    }

    .hero-next {
        right: 8px;
    }

    .hero-dots {
        bottom: 13px;
    }

    .home-container {
        width: 94%;
    }

    .category-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 9px;
    }

    .category-card {
        min-height: 125px;
        padding: 10px 7px;
    }

    .category-card h3 {
        font-size: 10px;
    }

    .category-icon {
        height: 78px;
        margin-bottom: 9px;
    }

    .product-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .product-image {
        height: 155px;
    }

    .product-info {
        padding: 10px;
    }

    .product-info h3 {
        font-size: 12px;
    }

    .price {
        font-size: 16px;
    }

    .old-price {
        font-size: 10px;
    }

    .home-section-title {
        font-size: 18px;
    }

    .trust-section {
        gap: 9px;
    }

    .trust-item {
        padding: 13px 8px;
        gap: 7px;
    }

    .trust-icon {
        font-size: 20px;
    }

    .trust-item h4 {
        font-size: 10px;
    }

    .trust-item p {
        font-size: 9px;
    }

    .promo-banner {
        padding: 22px 17px;
        flex-direction: column;
        align-items: flex-start;
    }

    .promo-banner h2 {
        font-size: 19px;
    }

}


@media(max-width: 360px) {

    .category-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .hero-content h1 {
        font-size: 27px;
    }

    .hero-slider {
        min-height: 370px;
    }

}

</style>


<div class="homepage">


<!-- ==========================================
     PROFESSIONAL HERO SLIDER
========================================== -->
<section class="hero-slider" id="heroSlider">

    <!-- SLIDE 1: HERBAL PRODUCTS -->

    <div class="hero-slide active"
         style="background-image: url('assets/images/herbal-products.png');">

        <div class="hero-content">

            <span class="hero-tag">
                QUALITY HERBAL PRODUCTS
            </span>

            <h1>
                Quality Products. <span>Better Choices.</span>
            </h1>

            <p>
                Discover quality herbal products at affordable prices.
                Explore our collection and find products that meet your needs.
            </p>

            <div class="hero-buttons">

                <a href="#products" class="hero-button hero-primary">
                    SHOP NOW →
                </a>

                <a href="#categories" class="hero-button hero-secondary">
                    EXPLORE CATEGORIES
                </a>

            </div>

        </div>

    </div>


    <!-- SLIDE 2: MEN AND WOMEN PRODUCTS -->

    <div class="hero-slide"
         style="background-image: url('assets/images/men-women-products.png');">

        <div class="hero-content">

            <span class="hero-tag">
                FASHION FOR EVERYONE
            </span>

            <h1>
                Style That Fits <span>Your Lifestyle.</span>
            </h1>

            <p>
                Explore our collection of men's and women's products.
                Discover quality fashion items at affordable prices.
            </p>

            <div class="hero-buttons">

                <a href="#products" class="hero-button hero-primary">
                    EXPLORE PRODUCTS →
                </a>

                <a href="#categories" class="hero-button hero-secondary">
                    SHOP CATEGORIES
                </a>

            </div>

        </div>

    </div>


    <!-- SLIDE 3: NATURAL OILS -->

    <div class="hero-slide"
         style="background-image: url('assets/images/natural-oils.png');">

        <div class="hero-content">

            <span class="hero-tag">
                NATURAL OILS COLLECTION
            </span>

            <h1>
                Discover Our <span>Natural Oils.</span>
            </h1>

            <p>
                Explore our collection of natural oils and personal care
                products, carefully selected for your everyday needs.
            </p>

            <div class="hero-buttons">

                <a href="#products" class="hero-button hero-primary">
                    SHOP NOW →
                </a>

                <a href="#categories" class="hero-button hero-secondary">
                    VIEW CATEGORIES
                </a>

            </div>

        </div>

    </div>


    <!-- SLIDE 4: GENERAL STORE -->

    <div class="hero-slide"
         style="background-image: url('assets/images/general-store.png');">

        <div class="hero-content">

            <span class="hero-tag">
                YOUR ONE-STOP ONLINE STORE
            </span>

            <h1>
                Shop Smart. <span>Live Better.</span>
            </h1>

            <p>
                From fashion and beauty to everyday essentials,
                discover great products at affordable prices.
                Enjoy convenient online shopping with us.
            </p>

            <div class="hero-buttons">

                <a href="#products" class="hero-button hero-primary">
                    START SHOPPING →
                </a>

                <a href="https://wa.me/2349014415927"
                   target="_blank"
                   rel="noopener"
                   class="hero-button hero-secondary">
                    CONTACT US
                </a>

            </div>

        </div>

    </div>


    <!-- PREVIOUS BUTTON -->

    <button type="button"
            class="hero-arrow hero-prev"
            id="heroPrev"
            aria-label="Previous slide">
        &#10094;
    </button>


    <!-- NEXT BUTTON -->

    <button type="button"
            class="hero-arrow hero-next"
            id="heroNext"
            aria-label="Next slide">
        &#10095;
    </button>


    <!-- SLIDER DOTS -->

    <div class="hero-dots" id="heroDots">

        <button type="button"
                class="hero-dot active"
                aria-label="Go to slide 1">
        </button>

        <button type="button"
                class="hero-dot"
                aria-label="Go to slide 2">
        </button>

        <button type="button"
                class="hero-dot"
                aria-label="Go to slide 3">
        </button>

        <button type="button"
                class="hero-dot"
                aria-label="Go to slide 4">
        </button>

    </div>

</section>


<div class="home-container">


<!-- ==========================================
     TRUST SECTION
========================================== -->

<section class="trust-section">

    <div class="trust-item">

        <span class="trust-icon">🚚</span>

        <div>
            <h4>Convenient Delivery</h4>
            <p>Delivery options available</p>
        </div>

    </div>


    <div class="trust-item">

        <span class="trust-icon">🔒</span>

        <div>
            <h4>Secure Shopping</h4>
            <p>Shop with confidence</p>
        </div>

    </div>


    <div class="trust-item">

        <span class="trust-icon">💳</span>

        <div>
            <h4>Easy Payment</h4>
            <p>Convenient payment options</p>
        </div>

    </div>


    <div class="trust-item">

        <span class="trust-icon">🎧</span>

        <div>
            <h4>Customer Support</h4>
            <p>We are here to help</p>
        </div>

    </div>

</section>


<!-- ==========================================
     CATEGORIES SECTION
========================================== -->

<section class="home-section" id="categories">

    <div class="home-section-header">

        <h2 class="home-section-title">
            Shop By Categories
        </h2>

        <a href="#products" class="home-view-all">
            View Products →
        </a>

    </div>


    <div class="category-grid">

        <?php foreach ($categories as $category): ?>

            <a
                class="category-card <?= $categoryId == $category['id'] ? 'active' : '' ?>"
                href="index.php?category=<?= (int)$category['id'] ?>"
            >

                <div class="category-icon">

                    <img
                        src="<?= htmlspecialchars(homepageCategoryImage($category['category_name']), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>"
                        loading="lazy"
                    >

                </div>

                <h3>
                    <?= htmlspecialchars($category['category_name']) ?>
                </h3>

            </a>

        <?php endforeach; ?>

    </div>

</section>


<?php if (!$hasFilter): ?>


<!-- ==========================================
     BEST SELLERS SECTION
========================================== -->

<?php if (!empty($bestSellers)): ?>

<section class="home-section" id="best-sellers">

    <div class="home-section-header">

        <h2 class="home-section-title">
            🏆 Best Sellers
        </h2>

        <a href="#products" class="home-view-all">
            Explore More →
        </a>

    </div>

    <div class="product-grid">

        <?php foreach ($bestSellers as $product): ?>

            <?php
            renderHomepageProductCard(
                $product,
                $wishlistProductIds,
                'best'
            );
            ?>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>


<!-- ==========================================
     SPECIAL OFFERS SECTION
========================================== -->

<?php if (!empty($specialOffers)): ?>

<section class="home-section" id="special-offers">

    <div class="home-section-header">

        <h2 class="home-section-title">
            🔥 Special Offers
        </h2>

        <a href="#products" class="home-view-all">
            Shop Offers →
        </a>

    </div>

    <div class="product-grid">

        <?php foreach ($specialOffers as $product): ?>

            <?php
            renderHomepageProductCard(
                $product,
                $wishlistProductIds,
                'offer'
            );
            ?>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>


<!-- ==========================================
     NEW ARRIVALS SECTION
========================================== -->

<?php if (!empty($newArrivals)): ?>

<section class="home-section" id="new-arrivals">

    <div class="home-section-header">

        <h2 class="home-section-title">
            ✨ New Arrivals
        </h2>

        <a href="#products" class="home-view-all">
            Discover More →
        </a>

    </div>

    <div class="product-grid">

        <?php foreach ($newArrivals as $product): ?>

            <?php
            renderHomepageProductCard(
                $product,
                $wishlistProductIds,
                'new'
            );
            ?>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>


<!-- ==========================================
     PROMOTIONAL BANNER
========================================== -->

<section class="promo-banner">

    <div>

        <h2>
            Quality Products. Affordable Prices.
        </h2>

        <p>
            Explore our collection and discover great products
            for your everyday needs.
        </p>

    </div>

    <a href="#products">
        START SHOPPING →
    </a>

</section>


<?php endif; ?>


<!-- ==========================================
     PRODUCTS SECTION
========================================== -->

<section class="home-section" id="products">


    <div class="home-section-header">

        <h2 class="home-section-title">

            <?php if ($search !== ''): ?>

                Search Results

            <?php elseif ($categoryId > 0): ?>

                Category Products

            <?php else: ?>

                Explore Our Products

            <?php endif; ?>

        </h2>


        <?php if ($search !== '' || $categoryId > 0): ?>

            <a href="index.php" class="home-view-all">
                Clear Filters ×
            </a>

        <?php endif; ?>

    </div>


    <?php if ($search !== ''): ?>

        <div class="search-result-info">

            Showing products matching:

            <strong>
                <?= htmlspecialchars($search) ?>
            </strong>

        </div>

    <?php endif; ?>


    <?php if (!empty($products)): ?>


        <div class="product-grid">


            <?php foreach ($products as $product): ?>


                <?php

                $discount = (float)($product['discount_price'] ?? 0);

                $price = (float)$product['price'];

                $finalPrice = (

                    $discount > 0 && $discount < $price

                ) ? $discount : $price;


                $stock = (int)$product['stock_quantity'];


                $percentage = 0;

                if (
                    $discount > 0 &&
                    $discount < $price &&
                    $price > 0
                ) {

                    $percentage = round(
                        (($price - $discount) / $price) * 100
                    );

                }


                $productId = (int)$product['id'];

                $isWishlisted = in_array(
                    $productId,
                    $wishlistProductIds,
                    true
                );

                ?>


                <div class="product-card">


                    <div class="product-image">


                        <?php if ($percentage > 0): ?>

                            <span class="discount-badge">
                                -<?= $percentage ?>%
                            </span>

                        <?php endif; ?>


                        <?php if (!empty($product['featured'])): ?>

                            <span class="featured-badge">
                                FEATURED
                            </span>

                        <?php endif; ?>


                        <?php if (!empty($product['image_path'])): ?>

                            <img
                                src="<?= htmlspecialchars($product['image_path']) ?>"
                                alt="<?= htmlspecialchars($product['product_name']) ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                No Image Available
                            </div>

                        <?php endif; ?>


                    </div>


                    <div class="product-info">


                        <p class="product-category">

                            <?= htmlspecialchars($product['category_name'] ?? 'General') ?>

                        </p>


                        <h3>
                            <?= htmlspecialchars($product['product_name']) ?>
                        </h3>


                        <p class="price">

                            ₦<?= number_format($finalPrice, 2) ?>


                            <?php if ($percentage > 0): ?>

                                <span class="old-price">
                                    ₦<?= number_format($price, 2) ?>
                                </span>

                            <?php endif; ?>

                        </p>


                        <p class="stock <?= $stock <= 0 ? 'out' : '' ?>">

                            <?= $stock > 0
                                ? '✓ In Stock'
                                : '✕ Out of Stock'
                            ?>

                        </p>


                        <a
                            class="view-button"
                            href="product.php?id=<?= (int)$product['id'] ?>"
                        >
                            VIEW PRODUCT
                        </a>


                        <?php if ($stock > 0): ?>


                            <form
                                method="POST"
                                action="add_to_cart.php"
                                class="homepage-cart-form"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(customer_csrf_token()) ?>"
                                >


                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int)$product['id'] ?>"
                                >


                                <input
                                    type="hidden"
                                    name="quantity"
                                    value="1"
                                >


                                <button
                                    type="submit"
                                    class="homepage-add-cart"
                                >
                                    🛒 ADD TO CART
                                </button>

                            </form>


                        <?php else: ?>


                            <button
                                type="button"
                                class="homepage-out-stock"
                                disabled
                            >
                                OUT OF STOCK
                            </button>


                        <?php endif; ?>


                        <?php if (!empty($_SESSION['customer_id'])): ?>


                            <?php if ($isWishlisted): ?>


                                <a
                                    href="wishlist.php"
                                    class="homepage-wishlist-saved"
                                >
                                    ♥ SAVED
                                </a>


                            <?php else: ?>


                                <form
                                    method="POST"
                                    action="add_to_wishlist.php"
                                    class="homepage-wishlist-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(customer_csrf_token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $productId ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="homepage-wishlist-btn"
                                    >
                                        ♡ ADD TO WISHLIST
                                    </button>

                                </form>


                            <?php endif; ?>


                        <?php else: ?>


                            <a
                                href="login.php"
                                class="homepage-wishlist-login"
                            >
                                ♡ LOGIN TO SAVE
                            </a>


                        <?php endif; ?>


                    </div>


                </div>


            <?php endforeach; ?>


        </div>


    <?php else: ?>


        <div class="empty-message">

            <h3>
                No Products Found
            </h3>

            <p>
                Sorry, there are currently no products matching
                your search or selected category.
            </p>

            <br>

            <a href="index.php">
                View All Products
            </a>

        </div>


    <?php endif; ?>


</section>


</div>

</div>


<!-- ==========================================
     HERO SLIDER JAVASCRIPT
========================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const slider = document.getElementById('heroSlider');

    if (!slider) return;

    const slides = slider.querySelectorAll('.hero-slide');

    const dots = slider.querySelectorAll('.hero-dot');

    const previousButton = document.getElementById('heroPrev');

    const nextButton = document.getElementById('heroNext');

    let currentSlide = 0;

    let slideTimer;


    function showSlide(index) {

        slides[currentSlide].classList.remove('active');

        dots[currentSlide].classList.remove('active');

        currentSlide = (index + slides.length) % slides.length;

        slides[currentSlide].classList.add('active');

        dots[currentSlide].classList.add('active');

    }


    function nextSlide() {

        showSlide(currentSlide + 1);

    }


    function previousSlide() {

        showSlide(currentSlide - 1);

    }


    function startSlider() {

        clearInterval(slideTimer);

        slideTimer = setInterval(function () {

            nextSlide();

        }, 5000);

    }


    nextButton.addEventListener('click', function () {

        nextSlide();

        startSlider();

    });


    previousButton.addEventListener('click', function () {

        previousSlide();

        startSlider();

    });


    dots.forEach(function (dot, index) {

        dot.addEventListener('click', function () {

            showSlide(index);

            startSlider();

        });

    });


    slider.addEventListener('mouseenter', function () {

        clearInterval(slideTimer);

    });


    slider.addEventListener('mouseleave', function () {

        startSlider();

    });


    startSlider();

});

</script>


<?php

require_once 'includes/footer.php';

?>