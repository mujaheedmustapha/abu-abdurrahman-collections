<?php

require_once 'includes/customer_auth.php';

require_customer();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php");
    exit;
}

// Verify CSRF token
customer_verify_csrf();

// Get logged-in customer ID
$userId = (int) $_SESSION['customer_id'];

// Get delivery information
$recipientName = trim($_POST['recipient_name'] ?? '');
$recipientPhone = trim($_POST['recipient_phone'] ?? '');
$deliveryAddress = trim($_POST['delivery_address'] ?? '');
$deliveryCity = trim($_POST['delivery_city'] ?? '');
$deliveryState = trim($_POST['delivery_state'] ?? '');
$customerNote = trim($_POST['customer_note'] ?? '');
$paymentMethod = $_POST['payment_method'] ?? '';

// Validate required information
if (
    $recipientName === '' ||
    $recipientPhone === '' ||
    $deliveryAddress === ''
) {
    die("Please complete all required delivery information.");
}

if (
    mb_strlen($recipientName) > 150 ||
    mb_strlen($recipientPhone) > 20 ||
    mb_strlen($deliveryAddress) > 1000 ||
    mb_strlen($deliveryCity) > 100 ||
    mb_strlen($deliveryState) > 100
) {
    die("One or more fields exceed the allowed length.");
}

if (!preg_match('/^[0-9+\s()-]{7,20}$/', $recipientPhone)) {
    die("Please enter a valid phone number.");
}

if ($paymentMethod !== 'cash_on_delivery') {
    die("Invalid payment method.");
}

// Get shopping cart
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header("Location: cart.php");
    exit;
}

// Validate cart product IDs and quantities
$cartQuantities = [];

foreach ($cart as $productId => $quantity) {

    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if ($productId <= 0 || $quantity <= 0) {
        die("Invalid shopping cart information.");
    }

    $cartQuantities[$productId] = $quantity;
}

$productIds = array_keys($cartQuantities);

$placeholders = implode(
    ',',
    array_fill(0, count($productIds), '?')
);

try {

    // Start database transaction
    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | 1. FETCH AND LOCK PRODUCTS
    |--------------------------------------------------------------------------
    */

    $sql = "
        SELECT
            id,
            product_name,
            sku,
            price,
            discount_price,
            cost_price,
            stock_quantity,
            status
        FROM products
        WHERE id IN ($placeholders)
        FOR UPDATE
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($productIds);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) !== count($productIds)) {
        throw new Exception(
            "One or more products are no longer available."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 2. CALCULATE ORDER SUBTOTAL
    |--------------------------------------------------------------------------
    */

    $subtotal = 0;
    $orderItems = [];

    foreach ($products as $product) {

        $productId = (int) $product['id'];
        $quantity = $cartQuantities[$productId];

        if ($product['status'] !== 'active') {
            throw new Exception(
                $product['product_name'] . " is no longer available."
            );
        }

        if ((int) $product['stock_quantity'] < $quantity) {
            throw new Exception(
                "Insufficient stock for " . $product['product_name'] .
                ". Please update your cart."
            );
        }

        $price = (float) $product['price'];

        if (
            $product['discount_price'] !== null &&
            $product['discount_price'] > 0 &&
            $product['discount_price'] < $product['price']
        ) {
            $price = (float) $product['discount_price'];
        }

        $itemSubtotal = round($price * $quantity, 2);

        $subtotal += $itemSubtotal;

        $orderItems[] = [
            'product_id' => $productId,
            'product_name' => $product['product_name'],
            'product_sku' => $product['sku'],
            'quantity' => $quantity,
            'unit_price' => $price,
            'unit_cost' => (float)($product['cost_price'] ?? 0),
            'subtotal' => $itemSubtotal
        ];
    }

    $subtotal = round($subtotal, 2);

    /*
    |--------------------------------------------------------------------------
    | 3. VALIDATE AND APPLY COUPON
    |--------------------------------------------------------------------------
    */

    $deliveryFee = 0;
    $discountAmount = 0;
    $couponId = null;
    $couponCode = null;

    $appliedCoupon = $_SESSION['applied_coupon'] ?? null;

    if (!empty($appliedCoupon)) {

        $sessionCouponId = (int)($appliedCoupon['id'] ?? 0);
        $sessionCouponCode = strtoupper(
            trim($appliedCoupon['code'] ?? '')
        );

        if ($sessionCouponId <= 0 || $sessionCouponCode === '') {
            throw new Exception(
                "Invalid coupon information. Please apply your coupon again."
            );
        }

        // Lock coupon row to prevent simultaneous usage-limit conflicts
        $couponStmt = $pdo->prepare("
            SELECT
                id,
                coupon_code,
                discount_type,
                discount_value,
                minimum_order,
                expiry_date,
                usage_limit,
                status
            FROM coupons
            WHERE id = ?
              AND coupon_code = ?
              AND status = 'active'
            LIMIT 1
            FOR UPDATE
        ");

        $couponStmt->execute([
            $sessionCouponId,
            $sessionCouponCode
        ]);

        $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);

        if (!$coupon) {
            throw new Exception(
                "This coupon is no longer available. Please apply another coupon."
            );
        }

        // Check expiry date
        if (
            !empty($coupon['expiry_date']) &&
            strtotime($coupon['expiry_date']) < time()
        ) {
            throw new Exception(
                "This coupon has expired. Please remove it and try another coupon."
            );
        }

        // Check usage limit
        if ($coupon['usage_limit'] !== null) {

            $usageStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM coupon_usages
                WHERE coupon_id = ?
            ");

            $usageStmt->execute([
                $coupon['id']
            ]);

            $usageCount = (int)$usageStmt->fetchColumn();

            if ($usageCount >= (int)$coupon['usage_limit']) {
                throw new Exception(
                    "This coupon has reached its usage limit."
                );
            }
        }

        // Check minimum order
        $minimumOrder = (float)($coupon['minimum_order'] ?? 0);

        if ($subtotal < $minimumOrder) {
            throw new Exception(
                "Your order does not meet the minimum order amount for this coupon."
            );
        }

        // Calculate discount
        $discountValue = (float)$coupon['discount_value'];

        if ($discountValue <= 0) {
            throw new Exception(
                "This coupon has an invalid discount value."
            );
        }

        if ($coupon['discount_type'] === 'percentage') {

            if ($discountValue > 100) {
                throw new Exception(
                    "This coupon has an invalid percentage discount."
                );
            }

            $discountAmount = round(
                ($subtotal * $discountValue) / 100,
                2
            );

        } elseif ($coupon['discount_type'] === 'fixed') {

            $discountAmount = round($discountValue, 2);

        } else {

            throw new Exception(
                "Invalid coupon discount type."
            );
        }

        // Discount cannot exceed subtotal
        $discountAmount = min($discountAmount, $subtotal);

        $couponId = (int)$coupon['id'];
        $couponCode = $coupon['coupon_code'];
    }

    /*
    |--------------------------------------------------------------------------
    | 4. CALCULATE FINAL TOTAL
    |--------------------------------------------------------------------------
    */

    $totalAmount = round(
        $subtotal + $deliveryFee - $discountAmount,
        2
    );

    if ($totalAmount < 0) {
        $totalAmount = 0;
    }

    /*
    |--------------------------------------------------------------------------
    | 5. GENERATE UNIQUE ORDER NUMBER
    |--------------------------------------------------------------------------
    */

    $orderNumber = 'AAC-' . date('Ymd') . '-' .
                   strtoupper(bin2hex(random_bytes(4)));

    /*
    |--------------------------------------------------------------------------
    | 6. INSERT ORDER
    |--------------------------------------------------------------------------
    */

    $orderSql = "
        INSERT INTO orders (
            order_number,
            user_id,
            address_id,
            recipient_name,
            recipient_phone,
            delivery_address,
            delivery_city,
            delivery_state,
            subtotal,
            delivery_fee,
            discount_amount,
            coupon_id,
            coupon_code,
            total_amount,
            payment_method,
            payment_status,
            order_status,
            customer_note
        ) VALUES (
            ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            'pending',
            'pending',
            ?
        )
    ";

    $orderStmt = $pdo->prepare($orderSql);

    $orderStmt->execute([
        $orderNumber,
        $userId,
        $recipientName,
        $recipientPhone,
        $deliveryAddress,
        $deliveryCity ?: null,
        $deliveryState ?: null,
        $subtotal,
        $deliveryFee,
        $discountAmount,
        $couponId,
        $couponCode,
        $totalAmount,
        $paymentMethod,
        $customerNote ?: null
    ]);

    $orderId = (int)$pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | 7. INSERT ORDER ITEMS AND REDUCE STOCK
    |--------------------------------------------------------------------------
    */

    $itemSql = "
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name,
            product_sku,
            quantity,
            unit_price,
            unit_cost,
            subtotal
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $itemStmt = $pdo->prepare($itemSql);

    $stockSql = "
        UPDATE products
        SET stock_quantity = stock_quantity - ?
        WHERE id = ?
          AND stock_quantity >= ?
    ";

    $stockStmt = $pdo->prepare($stockSql);

    foreach ($orderItems as $item) {

        // Save order item
        $itemStmt->execute([
            $orderId,
            $item['product_id'],
            $item['product_name'],
            $item['product_sku'],
            $item['quantity'],
            $item['unit_price'],
            $item['unit_cost'],
            $item['subtotal']
        ]);

        // Reduce available stock
        $stockStmt->execute([
            $item['quantity'],
            $item['product_id'],
            $item['quantity']
        ]);

        if ($stockStmt->rowCount() !== 1) {
            throw new Exception(
                "Stock could not be updated. Please try again."
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 8. RECORD COUPON USAGE
    |--------------------------------------------------------------------------
    */

    if ($couponId !== null) {

        $usageStmt = $pdo->prepare("
            INSERT INTO coupon_usages (
                coupon_id,
                user_id,
                order_id
            ) VALUES (?, ?, ?)
        ");

        $usageStmt->execute([
            $couponId,
            $userId,
            $orderId
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 9. INSERT PAYMENT RECORD
    |--------------------------------------------------------------------------
    */

    $paymentSql = "
        INSERT INTO payments (
            order_id,
            payment_reference,
            payment_method,
            amount,
            status,
            paid_at
        ) VALUES (?, NULL, ?, ?, 'pending', NULL)
    ";

    $paymentStmt = $pdo->prepare($paymentSql);

    $paymentStmt->execute([
        $orderId,
        $paymentMethod,
        $totalAmount
    ]);

    /*
    |--------------------------------------------------------------------------
    | 10. COMMIT TRANSACTION
    |--------------------------------------------------------------------------
    */

    $pdo->commit();

    // Clear shopping cart and applied coupon after successful order
    unset($_SESSION['cart']);
    unset($_SESSION['applied_coupon']);
    unset($_SESSION['coupon_message']);

    // Save order number for success page
    $_SESSION['last_order_number'] = $orderNumber;

    // Redirect to order success page
    header(
        "Location: order_success.php?order=" .
        urlencode($orderNumber)
    );

    exit;

} catch (Throwable $e) {

    // Roll back all database changes
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Checkout Error: " . $e->getMessage());

    http_response_code(400);

    ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Order Error</title>

        <link rel="stylesheet" href="assets/css/style.css">
    </head>

    <body>

        <?php include 'includes/header.php'; ?>

        <div style="
            max-width:600px;
            margin:60px auto;
            padding:30px;
            background:white;
            text-align:center;
            border-radius:10px;
            box-shadow:0 2px 12px rgba(0,0,0,0.08);
        ">

            <h2 style="color:#b00020;">
                Order Could Not Be Completed
            </h2>

            <p style="margin:20px 0;">
                <?= customer_e($e->getMessage()) ?>
            </p>

            <a href="checkout.php"
               style="
                   display:inline-block;
                   padding:12px 25px;
                   background:#126b3a;
                   color:white;
                   text-decoration:none;
                   border-radius:6px;
               ">
                Return to Checkout
            </a>

        </div>

        <?php include 'includes/footer.php'; ?>

    </body>
    </html>

    <?php
    exit;
}