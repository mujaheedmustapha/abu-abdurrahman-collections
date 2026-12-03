<?php

require_once 'includes/customer_auth.php';


// ==========================================
// GET PRODUCT ID
// ==========================================

$productId = (int)($_GET['id'] ?? 0);

if ($productId <= 0) {
    header("Location: index.php");
    exit;
}


// ==========================================
// GET PRODUCT DETAILS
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

    WHERE p.id = ?
    AND p.status = 'active'
    AND p.deleted_at IS NULL

    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$productId]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

$notFound = !$product;

if ($notFound) {
    http_response_code(404);
}


// ==========================================
// RECENTLY VIEWED PRODUCTS
// ==========================================

$recentlyViewedProducts = [];

if (!$notFound) {

    // Get previously viewed product IDs
    $recentlyViewed = $_SESSION['recently_viewed'] ?? [];

    if (!is_array($recentlyViewed)) {
        $recentlyViewed = [];
    }

    // Remove invalid IDs and duplicates
    $recentlyViewed = array_values(array_unique(array_filter(
        array_map('intval', $recentlyViewed),
        function ($id) {
            return $id > 0;
        }
    )));

    // Remove current product if already present
    $recentlyViewed = array_values(array_filter(
        $recentlyViewed,
        function ($id) use ($productId) {
            return $id !== $productId;
        }
    ));

    // Add current product to the beginning
    array_unshift($recentlyViewed, $productId);

    // Keep only the latest 9 viewed products
    $recentlyViewed = array_slice($recentlyViewed, 0, 9);

    // Save to session
    $_SESSION['recently_viewed'] = $recentlyViewed;


    // Exclude the current product from display
    $displayProductIds = array_values(array_filter(
        $recentlyViewed,
        function ($id) use ($productId) {
            return $id !== $productId;
        }
    ));

    // Display maximum 8 previous products
    $displayProductIds = array_slice($displayProductIds, 0, 8);


    if (!empty($displayProductIds)) {

        $placeholders = implode(
            ',',
            array_fill(0, count($displayProductIds), '?')
        );

        $recentSql = "
            SELECT
                p.id,
                p.product_name,
                p.price,
                p.discount_price,

                (
                    SELECT pi.image_path
                    FROM product_images pi
                    WHERE pi.product_id = p.id
                    AND pi.is_primary = 1
                    LIMIT 1
                ) AS image_path

            FROM products p

            WHERE p.id IN ($placeholders)
            AND p.status = 'active'
            AND p.deleted_at IS NULL

            ORDER BY FIELD(
                p.id,
                " . implode(',', array_map('intval', $displayProductIds)) . "
            )
        ";

        $recentStmt = $pdo->prepare($recentSql);
        $recentStmt->execute($displayProductIds);

        $recentlyViewedProducts = $recentStmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }
}


// ==========================================
// CUSTOMER LOGIN STATUS
// ==========================================

$isCustomerLoggedIn = !empty($_SESSION['customer_id']);

$userId = $isCustomerLoggedIn
    ? (int)$_SESSION['customer_id']
    : 0;


// ==========================================
// CHECK CUSTOMER WISHLIST
// ==========================================

$isWishlisted = false;

if (!$notFound && $isCustomerLoggedIn) {

    $stmt = $pdo->prepare("
        SELECT id
        FROM wishlists
        WHERE user_id = ?
        AND product_id = ?
        LIMIT 1
    ");

    $stmt->execute([$userId, $productId]);

    $isWishlisted = (bool)$stmt->fetchColumn();
}


// ==========================================
// REVIEW STATISTICS
// ==========================================

$averageRating = 0;
$totalReviews = 0;
$reviews = [];

if (!$notFound) {

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_reviews,
            AVG(rating) AS average_rating
        FROM reviews
        WHERE product_id = ?
        AND status = 'approved'
    ");

    $stmt->execute([$productId]);

    $reviewStats = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalReviews = (int)($reviewStats['total_reviews'] ?? 0);

    $averageRating = (float)($reviewStats['average_rating'] ?? 0);


    // FETCH APPROVED REVIEWS

    $stmt = $pdo->prepare("
        SELECT
            r.rating,
            r.comment,
            r.created_at,
            u.full_name

        FROM reviews r

        INNER JOIN users u
            ON r.user_id = u.id

        WHERE r.product_id = ?
        AND r.status = 'approved'

        ORDER BY r.created_at DESC

        LIMIT 30
    ");

    $stmt->execute([$productId]);

    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// ==========================================
// CUSTOMER REVIEW ELIGIBILITY
// ==========================================

$canReview = false;
$existingReview = null;
$hasDeliveredOrder = false;

if (!$notFound && $isCustomerLoggedIn) {

    // Check delivered order

    $stmt = $pdo->prepare("
        SELECT oi.id

        FROM order_items oi

        INNER JOIN orders o
            ON oi.order_id = o.id

        WHERE o.user_id = ?
        AND oi.product_id = ?
        AND o.order_status = 'delivered'

        LIMIT 1
    ");

    $stmt->execute([$userId, $productId]);

    $hasDeliveredOrder = (bool)$stmt->fetch(PDO::FETCH_ASSOC);


    // Check existing review

    $stmt = $pdo->prepare("
        SELECT id, status, rating, comment

        FROM reviews

        WHERE user_id = ?
        AND product_id = ?

        LIMIT 1
    ");

    $stmt->execute([$userId, $productId]);

    $existingReview = $stmt->fetch(PDO::FETCH_ASSOC);


    if (
        $hasDeliveredOrder &&
        (
            !$existingReview ||
            $existingReview['status'] === 'rejected'
        )
    ) {
        $canReview = true;
    }
}


// ==========================================
// REVIEW MESSAGE
// ==========================================

$reviewMessage = $_SESSION['review_message'] ?? '';

unset($_SESSION['review_message']);


// ==========================================
// PAGE TITLE
// ==========================================

$pageTitle = $notFound
    ? "Product Not Found"
    : $product['product_name'] . " | ABU-ABDURRAHMAN COLLECTIONS";


// ==========================================
// CART COUNT
// ==========================================

$cartCount = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {

    foreach ($_SESSION['cart'] as $quantity) {
        $cartCount += (int)$quantity;
    }
}


require_once 'includes/header.php';

?>


<style>

/* ==========================================
   PRODUCT DETAILS
========================================== */

.product-details-container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 20px;
}

.product-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 35px;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

.product-details-image {
    width: 100%;
    min-height: 350px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f7f5;
    border-radius: 10px;
    overflow: hidden;
}

.product-details-image img {
    width: 100%;
    height: 400px;
    object-fit: contain;
}

.product-details-image .no-image {
    color: #777;
    font-size: 18px;
}

.product-details-info {
    padding: 10px;
}

.product-details-info h1 {
    font-size: 28px;
    margin-bottom: 15px;
    color: #222;
}

.product-category {
    color: #777;
    margin-bottom: 15px;
}

.product-description {
    line-height: 1.8;
    color: #555;
    margin: 20px 0;
}

.product-detail-price {
    font-size: 27px;
    color: #198754;
    font-weight: bold;
    margin: 15px 0;
}

.product-detail-old-price {
    font-size: 17px;
    color: #999;
    text-decoration: line-through;
    margin-left: 10px;
    font-weight: normal;
}

.product-detail-stock {
    margin: 15px 0;
    font-weight: bold;
}

.quantity-form {
    margin-top: 25px;
}

.quantity-form label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

.quantity-form input {
    width: 100px;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 16px;
}

.detail-add-cart {
    display: block;
    width: 100%;
    max-width: 300px;
    padding: 14px;
    margin-top: 18px;
    background: #198754;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.detail-add-cart:hover {
    background: #146c43;
}


/* ==========================================
   WISHLIST BUTTON
========================================== */

.wishlist-form {
    margin-top: 15px;
}

.wishlist-btn {
    display: block;
    width: 100%;
    max-width: 300px;
    padding: 13px;
    border: 2px solid #dc3545;
    border-radius: 5px;
    background: white;
    color: #dc3545;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    box-sizing: border-box;
}

.wishlist-btn:hover {
    background: #fff0f1;
}

.wishlist-saved {
    background: #fff0f1;
    color: #dc3545;
}

.wishlist-login {
    display: block;
    width: 100%;
    max-width: 300px;
    padding: 13px;
    border: 2px solid #dc3545;
    border-radius: 5px;
    background: white;
    color: #dc3545;
    font-size: 15px;
    font-weight: bold;
    text-align: center;
    text-decoration: none;
    box-sizing: border-box;
    margin-top: 15px;
}

.wishlist-login:hover {
    background: #fff0f1;
}


/* ==========================================
   PRODUCT RATINGS
========================================== */

.product-rating-summary {
    margin: 15px 0;
    padding: 12px;
    background: #fffbea;
    border-radius: 7px;
}

.rating-stars {
    color: #f4b400;
    font-size: 21px;
    letter-spacing: 2px;
}

.rating-number {
    font-size: 17px;
    font-weight: bold;
    color: #333;
}

.rating-count {
    color: #777;
    font-size: 13px;
}


/* ==========================================
   REVIEW SECTION
========================================== */

.reviews-container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 25px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

.reviews-container h2 {
    color: #198754;
    margin-bottom: 20px;
}

.review-message {
    padding: 13px;
    margin-bottom: 20px;
    background: #e8f5e9;
    color: #146c43;
    border-radius: 5px;
}

.review-item {
    padding: 20px 0;
    border-bottom: 1px solid #eee;
}

.review-item:last-child {
    border-bottom: none;
}

.review-name {
    font-weight: bold;
    color: #222;
}

.review-date {
    color: #888;
    font-size: 13px;
}

.review-comment {
    margin-top: 10px;
    line-height: 1.7;
    color: #555;
}

.no-reviews {
    padding: 20px;
    background: #f8f9fa;
    color: #777;
    border-radius: 5px;
}


/* ==========================================
   REVIEW FORM
========================================== */

.review-form-container {
    margin-top: 30px;
    padding: 22px;
    background: #f8f9fa;
    border-radius: 8px;
}

.review-form-container h3 {
    margin-bottom: 15px;
    color: #198754;
}

.review-form label {
    display: block;
    margin: 12px 0 7px;
    font-weight: bold;
}

.review-form select,
.review-form textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-family: inherit;
    font-size: 15px;
    box-sizing: border-box;
}

.review-form textarea {
    min-height: 120px;
    resize: vertical;
}

.submit-review-btn {
    margin-top: 15px;
    padding: 13px 22px;
    background: #198754;
    color: white;
    border: none;
    border-radius: 5px;
    font-weight: bold;
    cursor: pointer;
}

.submit-review-btn:hover {
    background: #146c43;
}

.review-notice {
    margin-top: 20px;
    padding: 15px;
    background: #fffbea;
    color: #856404;
    border-radius: 5px;
}


/* ==========================================
   RECENTLY VIEWED PRODUCTS
========================================== */

.recently-viewed-container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 25px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

.recently-viewed-container h2 {
    color: #198754;
    margin-bottom: 8px;
    font-size: 24px;
}

.recently-viewed-subtitle {
    color: #777;
    margin-bottom: 22px;
    font-size: 14px;
}

.recent-products-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.recent-product-card {
    display: block;
    text-decoration: none;
    color: #333;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 8px;
    overflow: hidden;
    transition: 0.3s ease;
}

.recent-product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.10);
}

.recent-product-image {
    width: 100%;
    height: 180px;
    background: #f5f7f5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.recent-product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.recent-no-image {
    color: #888;
    font-size: 13px;
}

.recent-product-info {
    padding: 13px;
}

.recent-product-name {
    font-size: 15px;
    font-weight: bold;
    line-height: 1.5;
    min-height: 45px;
    margin-bottom: 10px;
}

.recent-product-price {
    color: #198754;
    font-weight: bold;
    font-size: 17px;
}

.recent-product-old-price {
    color: #999;
    text-decoration: line-through;
    font-size: 12px;
    margin-left: 5px;
    font-weight: normal;
}


/* ==========================================
   OTHER
========================================== */

.continue-shopping {
    display: inline-block;
    margin-top: 25px;
    color: #198754;
    text-decoration: none;
    font-weight: bold;
}

.product-not-found {
    max-width: 600px;
    margin: 70px auto;
    padding: 35px;
    text-align: center;
    background: white;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

.product-not-found h2 {
    color: #dc3545;
}

.back-home {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 20px;
    background: #198754;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}


@media(max-width: 768px) {

    .product-details {
        grid-template-columns: 1fr;
    }

    .product-details-image img {
        height: 300px;
    }

    .product-details-info h1 {
        font-size: 23px;
    }

    .product-detail-price {
        font-size: 23px;
    }

    .reviews-container {
        margin: 20px;
        padding: 18px;
    }

    .recently-viewed-container {
        margin: 20px;
        padding: 18px;
    }

    .recent-products-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .recent-product-image {
        height: 140px;
    }

}

</style>


<?php if ($notFound): ?>

    <div class="product-not-found">

        <h2>Product Not Found</h2>

        <p>
            Sorry, this product is unavailable or may have been removed.
        </p>

        <a href="index.php" class="back-home">
            Return to Shopping
        </a>

    </div>

<?php else: ?>


    <?php

    $price = (float)$product['price'];

    $discount = (float)($product['discount_price'] ?? 0);

    $hasDiscount = (
        $discount > 0 &&
        $discount < $price
    );

    $finalPrice = $hasDiscount ? $discount : $price;

    $stock = (int)$product['stock_quantity'];

    ?>


    <div class="product-details-container">

        <div class="product-details">


            <!-- PRODUCT IMAGE -->

            <div class="product-details-image">

                <?php if (!empty($product['image_path'])): ?>

                    <img
                        src="<?= customer_e($product['image_path']) ?>"
                        alt="<?= customer_e($product['product_name']) ?>"
                    >

                <?php else: ?>

                    <div class="no-image">
                        No Image Available
                    </div>

                <?php endif; ?>

            </div>


            <!-- PRODUCT INFORMATION -->

            <div class="product-details-info">

                <h1>
                    <?= customer_e($product['product_name']) ?>
                </h1>


                <p class="product-category">

                    Category:

                    <?= customer_e(
                        $product['category_name'] ?? 'Uncategorized'
                    ) ?>

                </p>


                <!-- PRODUCT RATING -->

                <div class="product-rating-summary">

                    <?php if ($totalReviews > 0): ?>

                        <div class="rating-stars">

                            <?php

                            $roundedRating = (int)round($averageRating);

                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $roundedRating ? '★' : '☆';
                            }

                            ?>

                        </div>

                        <span class="rating-number">
                            <?= number_format($averageRating, 1) ?>/5
                        </span>

                        <span class="rating-count">

                            (<?= $totalReviews ?>
                            <?= $totalReviews === 1 ? 'review' : 'reviews' ?>)

                        </span>

                    <?php else: ?>

                        <span class="rating-count">
                            No ratings yet. Be the first to review!
                        </span>

                    <?php endif; ?>

                </div>


                <!-- PRICE -->

                <div class="product-detail-price">

                    ₦<?= number_format($finalPrice, 2) ?>

                    <?php if ($hasDiscount): ?>

                        <span class="product-detail-old-price">
                            ₦<?= number_format($price, 2) ?>
                        </span>

                    <?php endif; ?>

                </div>


                <!-- STOCK -->

                <p class="product-detail-stock">

                    <?php if ($stock > 0): ?>

                        <span style="color:#198754;">
                            In Stock (<?= $stock ?> available)
                        </span>

                    <?php else: ?>

                        <span style="color:#dc3545;">
                            Out of Stock
                        </span>

                    <?php endif; ?>

                </p>


                <!-- DESCRIPTION -->

                <div class="product-description">

                    <h3>Product Description</h3>

                    <p>

                        <?= nl2br(
                            customer_e(
                                $product['description'] ?? 'No description available.'
                            )
                        ) ?>

                    </p>

                </div>


                <!-- ADD TO CART -->

                <?php if ($stock > 0): ?>

                    <form
                        method="POST"
                        action="add_to_cart.php"
                        class="quantity-form"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= customer_e(customer_csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)$product['id'] ?>"
                        >

                        <label for="quantity">
                            Select Quantity:
                        </label>

                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            value="1"
                            min="1"
                            max="<?= $stock ?>"
                            required
                        >

                        <button
                            type="submit"
                            class="detail-add-cart"
                        >
                            🛒 Add to Cart
                        </button>

                    </form>

                <?php else: ?>

                    <button
                        type="button"
                        class="detail-add-cart"
                        disabled
                        style="background:#999; cursor:not-allowed;"
                    >
                        Out of Stock
                    </button>

                <?php endif; ?>


                <!-- ADD TO WISHLIST -->

                <?php if ($isCustomerLoggedIn): ?>

                    <?php if ($isWishlisted): ?>

                        <a
                            href="wishlist.php"
                            class="wishlist-btn wishlist-saved"
                        >
                            ♥ Saved to Wishlist
                        </a>

                    <?php else: ?>

                        <form
                            method="POST"
                            action="add_to_wishlist.php"
                            class="wishlist-form"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= customer_e(customer_csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="product_id"
                                value="<?= (int)$product['id'] ?>"
                            >

                            <button
                                type="submit"
                                class="wishlist-btn"
                            >
                                ♡ Add to Wishlist
                            </button>

                        </form>

                    <?php endif; ?>

                <?php else: ?>

                    <a
                        href="login.php"
                        class="wishlist-login"
                    >
                        ♡ Login to Add to Wishlist
                    </a>

                <?php endif; ?>


                <a href="index.php" class="continue-shopping">
                    ← Continue Shopping
                </a>

            </div>

        </div>

    </div>


    <!-- ======================================
         CUSTOMER REVIEWS SECTION
    ======================================= -->

    <div class="reviews-container">

        <h2>Customer Reviews & Ratings</h2>


        <?php if (!empty($reviewMessage)): ?>

            <div class="review-message">

                <?= customer_e($reviewMessage) ?>

            </div>

        <?php endif; ?>


        <!-- APPROVED REVIEWS -->

        <?php if (!empty($reviews)): ?>

            <?php foreach ($reviews as $review): ?>

                <div class="review-item">

                    <div class="review-name">

                        <?= customer_e($review['full_name']) ?>

                    </div>


                    <div class="rating-stars">

                        <?php

                        $reviewRating = (int)$review['rating'];

                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $reviewRating ? '★' : '☆';
                        }

                        ?>

                    </div>


                    <div class="review-date">

                        <?= date(
                            'd M Y',
                            strtotime($review['created_at'])
                        ) ?>

                    </div>


                    <?php if (!empty($review['comment'])): ?>

                        <div class="review-comment">

                            <?= nl2br(customer_e($review['comment'])) ?>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-reviews">

                No approved reviews yet for this product.

            </div>

        <?php endif; ?>


        <!-- REVIEW SUBMISSION FORM -->

        <?php if ($isCustomerLoggedIn): ?>


            <?php if ($canReview): ?>

                <div class="review-form-container">

                    <h3>Write Your Review</h3>

                    <p>
                        Share your experience with this product.
                    </p>


                    <form
                        method="POST"
                        action="submit_review.php"
                        class="review-form"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= customer_e(customer_csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)$product['id'] ?>"
                        >


                        <label for="rating">
                            Your Rating
                        </label>

                        <select
                            name="rating"
                            id="rating"
                            required
                        >

                            <option value="">
                                Select Rating
                            </option>

                            <option value="5">
                                5 Stars - Excellent
                            </option>

                            <option value="4">
                                4 Stars - Very Good
                            </option>

                            <option value="3">
                                3 Stars - Good
                            </option>

                            <option value="2">
                                2 Stars - Fair
                            </option>

                            <option value="1">
                                1 Star - Poor
                            </option>

                        </select>


                        <label for="comment">
                            Your Comment
                        </label>

                        <textarea
                            name="comment"
                            id="comment"
                            maxlength="6000"
                            placeholder="Write your experience about this product..."
                        ></textarea>


                        <button
                            type="submit"
                            class="submit-review-btn"
                        >
                            Submit Review
                        </button>

                    </form>

                </div>


            <?php elseif ($existingReview): ?>


                <div class="review-notice">

                    <?php if ($existingReview['status'] === 'pending'): ?>

                        Your review has been submitted and is waiting for admin approval.

                    <?php elseif ($existingReview['status'] === 'approved'): ?>

                        Thank you! You have already reviewed this product.

                    <?php endif; ?>

                </div>


            <?php elseif (!$hasDeliveredOrder): ?>


                <div class="review-notice">

                    You can write a review after purchasing and receiving this product.

                </div>


            <?php endif; ?>


        <?php else: ?>


            <div class="review-notice">

                Please

                <a href="login.php">
                    login
                </a>

                to write a review.

            </div>


        <?php endif; ?>

    </div>


    <!-- ======================================
         RECENTLY VIEWED PRODUCTS
    ======================================= -->

    <?php if (!empty($recentlyViewedProducts)): ?>

        <section class="recently-viewed-container">

            <h2>Recently Viewed Products</h2>

            <p class="recently-viewed-subtitle">
                Products you have viewed recently.
            </p>


            <div class="recent-products-grid">

                <?php foreach ($recentlyViewedProducts as $recentProduct): ?>

                    <?php

                    $recentPrice = (float)$recentProduct['price'];

                    $recentDiscount = (float)(
                        $recentProduct['discount_price'] ?? 0
                    );

                    $recentHasDiscount = (
                        $recentDiscount > 0 &&
                        $recentDiscount < $recentPrice
                    );

                    $recentFinalPrice = $recentHasDiscount
                        ? $recentDiscount
                        : $recentPrice;

                    ?>


                    <a
                        href="product.php?id=<?= (int)$recentProduct['id'] ?>"
                        class="recent-product-card"
                    >


                        <div class="recent-product-image">

                            <?php if (!empty($recentProduct['image_path'])): ?>

                                <img
                                    src="<?= customer_e($recentProduct['image_path']) ?>"
                                    alt="<?= customer_e($recentProduct['product_name']) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <span class="recent-no-image">
                                    No Image Available
                                </span>

                            <?php endif; ?>

                        </div>


                        <div class="recent-product-info">

                            <div class="recent-product-name">

                                <?= customer_e(
                                    $recentProduct['product_name']
                                ) ?>

                            </div>


                            <div class="recent-product-price">

                                ₦<?= number_format($recentFinalPrice, 2) ?>


                                <?php if ($recentHasDiscount): ?>

                                    <span class="recent-product-old-price">

                                        ₦<?= number_format($recentPrice, 2) ?>

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


<?php endif; ?>


<?php

require_once 'includes/footer.php';

?>