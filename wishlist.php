<?php

require_once 'includes/customer_auth.php';

require_customer();

$userId = (int) $_SESSION['customer_id'];

$message = $_SESSION['wishlist_message'] ?? null;

unset($_SESSION['wishlist_message']);

$products = [];


// ==========================================
// REMOVE PRODUCT FROM WISHLIST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_product'])) {

    customer_verify_csrf();

    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if ($productId && $productId > 0) {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM wishlists
                WHERE user_id = ?
                AND product_id = ?
            ");

            $stmt->execute([
                $userId,
                $productId
            ]);

            $_SESSION['wishlist_message'] = [
                'type' => 'success',
                'text' => 'Product removed from your wishlist.'
            ];

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['wishlist_message'] = [
                'type' => 'error',
                'text' => 'Unable to remove product. Please try again.'
            ];

        }

    }

    header("Location: wishlist.php");
    exit;

}


// ==========================================
// FETCH WISHLIST PRODUCTS
// ==========================================

try {

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.product_name,
            p.slug,
            p.price,
            p.discount_price,
            p.stock_quantity,
            p.status,
            w.created_at
        FROM wishlists w
        INNER JOIN products p
            ON w.product_id = p.id
        WHERE w.user_id = ?
        AND p.status = 'active'
        AND p.deleted_at IS NULL
        ORDER BY w.created_at DESC
    ");

    $stmt->execute([$userId]);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $message = [
        'type' => 'error',
        'text' => 'Unable to load your wishlist. Please try again.'
    ];

}


require_once 'includes/header.php';

?>

<style>

.wishlist-container {
    max-width: 1150px;
    margin: 40px auto;
    padding: 20px;
}

.wishlist-box {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.07);
}

.wishlist-box h2 {
    color: #126b3a;
    margin-bottom: 10px;
}

.wishlist-message {
    padding: 13px;
    border-radius: 6px;
    margin: 20px 0;
}

.wishlist-message.success {
    background: #e8f5ec;
    color: #126b3a;
}

.wishlist-message.error {
    background: #ffe5e5;
    color: #b00020;
}

.wishlist-message.info {
    background: #e7f1ff;
    color: #1456a0;
}

.wishlist-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}

.wishlist-table th {
    background: #126b3a;
    color: white;
    padding: 15px;
    text-align: left;
}

.wishlist-table td {
    padding: 15px;
    border-bottom: 1px solid #eee;
}

.wishlist-table tr:hover {
    background: #fafafa;
}

.wishlist-price {
    color: #126b3a;
    font-weight: bold;
}

.old-price {
    color: #999;
    text-decoration: line-through;
    font-size: 12px;
    display: block;
}

.wishlist-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.wishlist-btn {
    border: none;
    padding: 9px 12px;
    border-radius: 5px;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
}

.add-cart-btn {
    background: #126b3a;
    color: white;
}

.remove-btn {
    background: #ffe5e5;
    color: #b00020;
}

.out-stock {
    color: #b00020;
    font-size: 12px;
    font-weight: bold;
}

.empty-wishlist {
    text-align: center;
    padding: 55px 15px;
}

.shop-btn {
    display: inline-block;
    background: #126b3a;
    color: white;
    padding: 12px 20px;
    border-radius: 6px;
    text-decoration: none;
    margin-top: 15px;
}

.back-link {
    display: inline-block;
    margin-top: 25px;
    color: #126b3a;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width: 750px) {

    .wishlist-box {
        padding: 15px;
    }

    .wishlist-table th,
    .wishlist-table td {
        padding: 10px 7px;
        font-size: 12px;
    }

    .wishlist-actions {
        flex-direction: column;
    }

}

</style>


<div class="wishlist-container">

    <div class="wishlist-box">

        <h2>My Wishlist ❤️</h2>

        <p>
            Your favourite products are saved here.
            You can add them to your cart whenever you are ready.
        </p>


        <?php if ($message): ?>

            <div class="wishlist-message <?= customer_e($message['type']) ?>">

                <?= customer_e($message['text']) ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($products)): ?>

            <div style="overflow-x:auto;">

                <table class="wishlist-table">

                    <thead>

                        <tr>
                            <th>Product Name</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <?php

                            $price = (float) $product['price'];

                            $discountPrice = (float) $product['discount_price'];

                            $finalPrice = (
                                $discountPrice > 0 &&
                                $discountPrice < $price
                            ) ? $discountPrice : $price;

                            $inStock = (int) $product['stock_quantity'] > 0;

                            ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= customer_e($product['product_name']) ?>
                                    </strong>

                                </td>


                                <td>

                                    <span class="wishlist-price">

                                        ₦<?= number_format($finalPrice, 2) ?>

                                    </span>

                                    <?php if ($finalPrice < $price): ?>

                                        <span class="old-price">
                                            ₦<?= number_format($price, 2) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <?php if ($inStock): ?>

                                        <span style="color:#126b3a;">
                                            In Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="out-stock">
                                            Out of Stock
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <div class="wishlist-actions">

                                        <?php if ($inStock): ?>

                                            <form
                                                method="POST"
                                                action="update_cart.php"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= customer_e(customer_csrf_token()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="product_id"
                                                    value="<?= (int) $product['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="quantity"
                                                    value="1"
                                                >

                                                <button
                                                    type="submit"
                                                    class="wishlist-btn add-cart-btn"
                                                >
                                                    Add to Cart
                                                </button>

                                            </form>

                                        <?php endif; ?>


                                        <form method="POST" action="wishlist.php">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= customer_e(customer_csrf_token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= (int) $product['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="remove_product"
                                                value="1"
                                                class="wishlist-btn remove-btn"
                                                onclick="return confirm('Remove this product from your wishlist?');"
                                            >
                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


        <?php else: ?>

            <div class="empty-wishlist">

                <h3>Your Wishlist is Empty!</h3>

                <p>
                    You have not saved any products yet.
                </p>

                <a href="index.php" class="shop-btn">
                    Start Shopping
                </a>

            </div>

        <?php endif; ?>


        <a href="account.php" class="back-link">
            ← Back to My Account
        </a>

    </div>

</div>


<?php require_once 'includes/footer.php'; ?>