<?php

require_once 'includes/customer_auth.php';

require_customer();

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    unset($_SESSION['applied_coupon']);
    header("Location: cart.php");
    exit;
}

// ==========================================
// VALIDATE CART
// ==========================================

$ids = array_map('intval', array_keys($cart));
$ids = array_filter($ids, fn($id) => $id > 0);

if (empty($ids)) {
    header("Location: cart.php");
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));

$sql = "
    SELECT
        p.id,
        p.product_name,
        p.sku,
        p.price,
        p.discount_price,
        p.stock_quantity,
        pi.image_path
    FROM products p
    LEFT JOIN product_images pi
        ON pi.product_id = p.id
        AND pi.is_primary = 1
    WHERE p.id IN ($placeholders)
    AND p.status = 'active'
";

$stmt = $pdo->prepare($sql);
$stmt->execute($ids);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cartItems = [];
$subtotal = 0;

foreach ($products as $product) {

    $id = (int)$product['id'];
    $quantity = max(1, (int)($cart[$id] ?? 1));

    if ($product['stock_quantity'] < $quantity) {

        $cartItems[] = [
            'error' => true,
            'name' => $product['product_name'],
            'message' => 'Available stock is less than your requested quantity.'
        ];

        continue;
    }

    $price = (float)$product['price'];

    if (
        !empty($product['discount_price']) &&
        $product['discount_price'] > 0 &&
        $product['discount_price'] < $product['price']
    ) {
        $price = (float)$product['discount_price'];
    }

    $itemSubtotal = $price * $quantity;

    $subtotal += $itemSubtotal;

    $product['quantity'] = $quantity;
    $product['unit_price'] = $price;
    $product['item_subtotal'] = $itemSubtotal;

    $cartItems[] = $product;
}

// ==========================================
// DELIVERY FEE
// ==========================================

$deliveryFee = 0;

// ==========================================
// COUPON INFORMATION
// ==========================================

$appliedCoupon = $_SESSION['applied_coupon'] ?? null;

$couponMessage = $_SESSION['coupon_message'] ?? null;

unset($_SESSION['coupon_message']);

$discountAmount = 0;

// ==========================================
// VERIFY SESSION COUPON AGAINST DATABASE
// ==========================================

if (!empty($appliedCoupon['id'])) {

    try {

        $stmt = $pdo->prepare("
            SELECT *
            FROM coupons
            WHERE id = ?
            AND coupon_code = ?
            AND status = 'active'
            LIMIT 1
        ");

        $stmt->execute([
            (int)$appliedCoupon['id'],
            $appliedCoupon['code']
        ]);

        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$coupon) {

            unset($_SESSION['applied_coupon']);

            $appliedCoupon = null;

            $couponMessage = [
                'type' => 'error',
                'text' => 'This coupon is no longer available.'
            ];

        } else {

            $invalidCoupon = false;

            if (
                !empty($coupon['expiry_date']) &&
                strtotime($coupon['expiry_date']) < time()
            ) {
                $invalidCoupon = true;
            }

            if (
                $coupon['usage_limit'] !== null &&
                $coupon['usage_limit'] !== ''
            ) {

                $usageStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM coupon_usages
                    WHERE coupon_id = ?
                ");

                $usageStmt->execute([(int)$coupon['id']]);

                if (
                    (int)$usageStmt->fetchColumn() >=
                    (int)$coupon['usage_limit']
                ) {
                    $invalidCoupon = true;
                }
            }

            if ($subtotal < (float)$coupon['minimum_order']) {
                $invalidCoupon = true;
            }

            if ($invalidCoupon) {

                unset($_SESSION['applied_coupon']);

                $appliedCoupon = null;

                $couponMessage = [
                    'type' => 'error',
                    'text' => 'This coupon is no longer valid for your order.'
                ];

            } else {

                $value = (float)$coupon['discount_value'];

                if ($coupon['discount_type'] === 'percentage') {

                    if ($value <= 0 || $value > 100) {
                        $discountAmount = 0;
                    } else {
                        $discountAmount = ($subtotal * $value) / 100;
                    }

                } else {

                    $discountAmount = max(0, $value);

                }

                $discountAmount = min($discountAmount, $subtotal);

                $discountAmount = round($discountAmount, 2);

                $_SESSION['applied_coupon']['discount_amount'] =
                    $discountAmount;
            }
        }

    } catch (Throwable $e) {

        unset($_SESSION['applied_coupon']);

        $appliedCoupon = null;

        $couponMessage = [
            'type' => 'error',
            'text' => 'Unable to verify coupon. Please try again.'
        ];

        error_log("Checkout Coupon Error: " . $e->getMessage());
    }
}

// ==========================================
// FINAL TOTAL
// ==========================================

$totalAmount = max(
    0,
    $subtotal + $deliveryFee - $discountAmount
);

// ==========================================
// CHECK STOCK ERRORS
// ==========================================

$hasError = false;

foreach ($cartItems as $item) {

    if (!empty($item['error'])) {
        $hasError = true;
        break;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | ABU-ABDURRAHMAN COLLECTIONS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>

        .checkout-container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 20px;
        }

        .checkout-title {
            color: #126b3a;
            margin-bottom: 25px;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 25px;
        }

        .checkout-box {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            margin-bottom: 20px;
        }

        .checkout-box h3 {
            color: #126b3a;
            margin-bottom: 20px;
        }

        .checkout-form label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        .checkout-form input,
        .checkout-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 17px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .checkout-form textarea {
            min-height: 100px;
            resize: vertical;
        }

        .checkout-form input:focus,
        .checkout-form textarea:focus {
            outline: none;
            border-color: #126b3a;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            border-bottom: 1px solid #eee;
            padding: 12px 0;
        }

        .order-item strong {
            color: #126b3a;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 15px 0;
        }

        .total-row {
            border-top: 2px solid #eee;
            padding-top: 15px;
            font-size: 20px;
            font-weight: bold;
            color: #126b3a;
        }

        .payment-option {
            background: #f3f9f5;
            border: 1px solid #126b3a;
            padding: 15px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .place-order-btn {
            width: 100%;
            padding: 15px;
            background: #126b3a;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .place-order-btn:hover {
            background: #0b512b;
        }

        .checkout-error {
            background: #ffecec;
            color: #a40000;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        /* COUPON DESIGN */

        .coupon-box {
            background: #f3f9f5;
            border: 1px dashed #126b3a;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .coupon-box h4 {
            color: #126b3a;
            margin: 0 0 12px;
            font-size: 17px;
        }

        .coupon-form {
            display: flex;
            gap: 10px;
        }

        .coupon-form input {
            flex: 1;
            min-width: 0;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .coupon-form button {
            padding: 12px 18px;
            background: #126b3a;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .coupon-form button:hover {
            background: #0b512b;
        }

        .coupon-message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .coupon-success {
            background: #e6f7ec;
            color: #126b3a;
        }

        .coupon-error {
            background: #ffecec;
            color: #a40000;
        }

        .applied-coupon {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            background: #e6f7ec;
            padding: 12px;
            border-radius: 6px;
            color: #126b3a;
        }

        .remove-coupon-btn {
            background: #b00020;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .discount-text {
            color: #126b3a;
            font-weight: bold;
        }

        @media(max-width: 768px) {

            .checkout-grid {
                grid-template-columns: 1fr;
            }

            .coupon-form {
                flex-direction: column;
            }

            .coupon-form button {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<?php include 'includes/header.php'; ?>

<div class="checkout-container">

    <h2 class="checkout-title">Complete Your Order</h2>

    <div class="checkout-grid">

        <!-- DELIVERY INFORMATION -->

        <div>

            <div class="checkout-box">

                <h3>Delivery Information</h3>

                <form
                    action="place_order.php"
                    method="POST"
                    class="checkout-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= customer_e(customer_csrf_token()) ?>"
                    >

                    <label>Recipient Full Name</label>

                    <input
                        type="text"
                        name="recipient_name"
                        value="<?= customer_e($_SESSION['customer_name'] ?? '') ?>"
                        required
                        maxlength="150"
                        placeholder="Enter recipient name"
                    >

                    <label>Phone Number</label>

                    <input
                        type="tel"
                        name="recipient_phone"
                        required
                        maxlength="20"
                        placeholder="Enter phone number"
                    >

                    <label>Delivery Address</label>

                    <textarea
                        name="delivery_address"
                        required
                        placeholder="Enter complete delivery address"
                    ></textarea>

                    <label>City</label>

                    <input
                        type="text"
                        name="delivery_city"
                        maxlength="100"
                        placeholder="Enter city"
                    >

                    <label>State</label>

                    <input
                        type="text"
                        name="delivery_state"
                        maxlength="100"
                        placeholder="Enter state"
                    >

                    <label>Additional Information (Optional)</label>

                    <textarea
                        name="customer_note"
                        placeholder="Any additional delivery instructions?"
                    ></textarea>

                    <h3>Payment Method</h3>

                    <div class="payment-option">

                        <label>

                            <input
                                type="radio"
                                name="payment_method"
                                value="cash_on_delivery"
                                checked
                                required
                            >

                            Cash on Delivery

                        </label>

                        <small>
                            Pay for your order when it is delivered.
                        </small>

                    </div>

                    <?php if ($hasError): ?>

                        <div class="checkout-error">

                            Some products have insufficient stock.
                            Please return to your cart and update your quantities.

                        </div>

                        <a href="cart.php">Return to Cart</a>

                    <?php else: ?>

                        <button
                            type="submit"
                            class="place-order-btn"
                        >
                            Place Order - ₦<?= number_format($totalAmount, 2) ?>
                        </button>

                    <?php endif; ?>

                </form>

            </div>

        </div>


        <!-- ORDER SUMMARY -->

        <div>

            <div class="checkout-box">

                <h3>Your Order Summary</h3>

                <!-- COUPON SECTION -->

                <div class="coupon-box">

                    <h4>🎟️ Have a Coupon Code?</h4>

                    <?php if ($couponMessage): ?>

                        <div class="coupon-message <?= 
                            $couponMessage['type'] === 'success'
                                ? 'coupon-success'
                                : 'coupon-error'
                        ?>">

                            <?= customer_e($couponMessage['text']) ?>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($appliedCoupon)): ?>

                        <div class="applied-coupon">

                            <div>

                                <strong>
                                    ✓ <?= customer_e($appliedCoupon['code']) ?>
                                </strong>

                                <br>

                                <small>Coupon successfully applied.</small>

                            </div>

                            <form action="remove_coupon.php" method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= customer_e(customer_csrf_token()) ?>"
                                >

                                <button
                                    type="submit"
                                    class="remove-coupon-btn"
                                >
                                    Remove
                                </button>

                            </form>

                        </div>

                    <?php else: ?>

                        <form
                            action="apply_coupon.php"
                            method="POST"
                            class="coupon-form"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= customer_e(customer_csrf_token()) ?>"
                            >

                            <input
                                type="text"
                                name="coupon_code"
                                placeholder="Enter coupon code"
                                maxlength="50"
                                required
                            >

                            <button type="submit">
                                Apply Coupon
                            </button>

                        </form>

                    <?php endif; ?>

                </div>


                <!-- ORDER ITEMS -->

                <?php foreach ($cartItems as $item): ?>

                    <?php if (!empty($item['error'])): ?>

                        <div class="checkout-error">

                            <?= customer_e($item['name']) ?>:

                            <?= customer_e($item['message']) ?>

                        </div>

                    <?php else: ?>

                        <div class="order-item">

                            <div>

                                <strong>
                                    <?= customer_e($item['product_name']) ?>
                                </strong>

                                <br>

                                <small>
                                    Quantity: <?= (int)$item['quantity'] ?>
                                </small>

                            </div>

                            <div>

                                ₦<?= number_format($item['item_subtotal'], 2) ?>

                            </div>

                        </div>

                    <?php endif; ?>

                <?php endforeach; ?>


                <!-- SUBTOTAL -->

                <div class="summary-row">

                    <span>Subtotal</span>

                    <strong>
                        ₦<?= number_format($subtotal, 2) ?>
                    </strong>

                </div>


                <!-- DELIVERY -->

                <div class="summary-row">

                    <span>Delivery Fee</span>

                    <strong>
                        ₦<?= number_format($deliveryFee, 2) ?>
                    </strong>

                </div>


                <!-- DISCOUNT -->

                <?php if ($discountAmount > 0): ?>

                    <div class="summary-row discount-text">

                        <span>
                            Coupon Discount
                        </span>

                        <span>
                            -₦<?= number_format($discountAmount, 2) ?>
                        </span>

                    </div>

                <?php endif; ?>


                <!-- TOTAL -->

                <div class="summary-row total-row">

                    <span>Total</span>

                    <span>
                        ₦<?= number_format($totalAmount, 2) ?>
                    </span>

                </div>

                <p style="font-size:13px; color:#777; margin-top:15px;">

                    Delivery fee is currently set to ₦0.00.
                    This can be configured later.

                </p>

            </div>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>