<?php

require_once 'includes/customer_auth.php';

$cart = $_SESSION['cart'] ?? [];

$products = [];
$grand_total = 0;

if (!empty($cart)) {

    $product_ids = array_keys($cart);

    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.product_name,
            p.price,
            p.discount_price,
            p.stock_quantity,
            pi.image_path
        FROM products p
        LEFT JOIN product_images pi
            ON p.id = pi.product_id
            AND pi.is_primary = 1
        WHERE p.id IN ($placeholders)
        AND p.status = 'active'
    ");

    $stmt->execute($product_ids);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Remove unavailable products
    $available_ids = [];

    foreach ($products as $product) {
        $available_ids[] = $product['id'];
    }

    foreach ($cart as $id => $quantity) {
        if (!in_array($id, $available_ids)) {
            unset($_SESSION['cart'][$id]);
        }
    }

    $cart = $_SESSION['cart'];

}

require_once 'includes/header.php';

?>

<div class="container">

    <h2 class="section-title">My Shopping Cart</h2>

    <?php if (empty($products)): ?>

        <div class="empty-message">

            <h3>Your Shopping Cart is Empty</h3>

            <p>You have not added any products yet.</p>

            <a href="index.php" class="view-button">
                Continue Shopping
            </a>

        </div>

    <?php else: ?>

        <div class="cart-layout">

            <div class="cart-items">

                <?php foreach ($products as $product): ?>

                    <?php

                    $id = $product['id'];

                    $quantity = $cart[$id] ?? 0;

                    $price = (
                        $product['discount_price'] > 0
                    )
                        ? $product['discount_price']
                        : $product['price'];

                    // Ensure quantity does not exceed stock
                    $quantity = min(
                        $quantity,
                        (int)$product['stock_quantity']
                    );

                    $_SESSION['cart'][$id] = $quantity;

                    $subtotal = $price * $quantity;

                    $grand_total += $subtotal;

                    ?>

                    <div class="cart-item">

                        <div class="cart-image">

                            <?php if (!empty($product['image_path'])): ?>

                                <img
                                    src="<?= customer_e($product['image_path']) ?>"
                                    alt="<?= customer_e($product['product_name']) ?>"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    No Image
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="cart-info">

                            <h3>
                                <?= customer_e($product['product_name']) ?>
                            </h3>

                            <p class="price">
                                ₦<?= number_format($price, 2) ?>
                            </p>

                            <p>
                                Subtotal:
                                <strong>
                                    ₦<?= number_format($subtotal, 2) ?>
                                </strong>
                            </p>

                            <form
                                method="POST"
                                action="update_cart.php"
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
                                    value="<?= (int)$id ?>"
                                >

                                <label>Quantity:</label>

                                <input
                                    type="number"
                                    name="quantity"
                                    value="<?= (int)$quantity ?>"
                                    min="1"
                                    max="<?= (int)$product['stock_quantity'] ?>"
                                    required
                                >

                                <button type="submit">
                                    Update
                                </button>

                            </form>

                            <form
                                method="POST"
                                action="remove_from_cart.php"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= customer_e(customer_csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int)$id ?>"
                                >

                                <button
                                    type="submit"
                                    class="remove-button"
                                >
                                    Remove
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <div class="cart-summary">

                <h3>Order Summary</h3>

                <hr>

                <p>
                    Total Items:
                    <strong><?= array_sum($cart) ?></strong>
                </p>

                <p class="summary-total">
                    Total:
                    <strong>
                        ₦<?= number_format($grand_total, 2) ?>
                    </strong>
                </p>

                <a href="index.php" class="continue-button">
                    Continue Shopping
                </a>

                <a href="checkout.php" class="checkout-button">
                    Proceed to Checkout
                </a>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>