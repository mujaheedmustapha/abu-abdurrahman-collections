<?php

require_once 'includes/customer_auth.php';

require_customer();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php");
    exit;
}

// Verify CSRF
customer_verify_csrf();

// Get coupon code
$couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));

// Remove previously applied coupon before validating a new one
unset($_SESSION['applied_coupon']);

if ($couponCode === '') {
    $_SESSION['coupon_message'] = [
        'type' => 'error',
        'text' => 'Please enter a coupon code.'
    ];

    header("Location: checkout.php");
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | 1. GET CUSTOMER CART
    |--------------------------------------------------------------------------
    */

    $cart = $_SESSION['cart'] ?? [];

    if (empty($cart)) {
        throw new Exception("Your shopping cart is empty.");
    }

    $cartQuantities = [];

    foreach ($cart as $productId => $quantity) {

        $productId = (int)$productId;
        $quantity = (int)$quantity;

        if ($productId <= 0 || $quantity <= 0) {
            throw new Exception("Invalid cart information.");
        }

        $cartQuantities[$productId] = $quantity;
    }

    $productIds = array_keys($cartQuantities);

    $placeholders = implode(
        ',',
        array_fill(0, count($productIds), '?')
    );

    /*
    |--------------------------------------------------------------------------
    | 2. CALCULATE CART SUBTOTAL
    |--------------------------------------------------------------------------
    */

    $sql = "
        SELECT
            id,
            price,
            discount_price,
            stock_quantity,
            status
        FROM products
        WHERE id IN ($placeholders)
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($productIds);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) !== count($productIds)) {
        throw new Exception(
            "One or more products are no longer available."
        );
    }

    $subtotal = 0;

    foreach ($products as $product) {

        $productId = (int)$product['id'];
        $quantity = $cartQuantities[$productId];

        if ($product['status'] !== 'active') {
            throw new Exception(
                "One or more products are no longer available."
            );
        }

        if ((int)$product['stock_quantity'] < $quantity) {
            throw new Exception(
                "Insufficient stock for one or more products."
            );
        }

        $price = (float)$product['price'];

        if (
            $product['discount_price'] !== null &&
            $product['discount_price'] > 0 &&
            $product['discount_price'] < $product['price']
        ) {
            $price = (float)$product['discount_price'];
        }

        $subtotal += $price * $quantity;
    }

    /*
    |--------------------------------------------------------------------------
    | 3. FIND COUPON
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT *
        FROM coupons
        WHERE coupon_code = ?
        AND status = 'active'
        LIMIT 1
    ");

    $stmt->execute([$couponCode]);

    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$coupon) {
        throw new Exception(
            "Invalid or inactive coupon code."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 4. CHECK EXPIRY DATE
    |--------------------------------------------------------------------------
    */

    if (
        !empty($coupon['expiry_date']) &&
        strtotime($coupon['expiry_date']) < time()
    ) {
        throw new Exception(
            "This coupon has expired."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 5. CHECK USAGE LIMIT
    |--------------------------------------------------------------------------
    */

    if ($coupon['usage_limit'] !== null) {

        $usageStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM coupon_usages
            WHERE coupon_id = ?
        ");

        $usageStmt->execute([(int)$coupon['id']]);

        $usedCount = (int)$usageStmt->fetchColumn();

        if ($usedCount >= (int)$coupon['usage_limit']) {
            throw new Exception(
                "This coupon has reached its usage limit."
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 6. CHECK MINIMUM ORDER
    |--------------------------------------------------------------------------
    */

    $minimumOrder = (float)($coupon['minimum_order'] ?? 0);

    if ($subtotal < $minimumOrder) {
        throw new Exception(
            "Your order must be at least ₦" .
            number_format($minimumOrder, 2) .
            " to use this coupon."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 7. CALCULATE DISCOUNT
    |--------------------------------------------------------------------------
    */

    $discountValue = (float)$coupon['discount_value'];

    if ($discountValue <= 0) {
        throw new Exception("This coupon has an invalid discount.");
    }

    if ($coupon['discount_type'] === 'percentage') {

        if ($discountValue > 100) {
            throw new Exception("Invalid coupon discount percentage.");
        }

        $discountAmount = ($subtotal * $discountValue) / 100;

    } elseif ($coupon['discount_type'] === 'fixed') {

        $discountAmount = $discountValue;

    } else {

        throw new Exception("Invalid coupon discount type.");

    }

    // Discount cannot exceed subtotal
    $discountAmount = min($discountAmount, $subtotal);

    $discountAmount = round($discountAmount, 2);

    /*
    |--------------------------------------------------------------------------
    | 8. SAVE COUPON IN SESSION
    |--------------------------------------------------------------------------
    */

    $_SESSION['applied_coupon'] = [
        'id' => (int)$coupon['id'],
        'code' => $coupon['coupon_code'],
        'discount_amount' => $discountAmount
    ];

    $_SESSION['coupon_message'] = [
        'type' => 'success',
        'text' => 'Coupon applied successfully! You saved ₦' .
                  number_format($discountAmount, 2) . '.'
    ];

} catch (Throwable $e) {

    unset($_SESSION['applied_coupon']);

    $_SESSION['coupon_message'] = [
        'type' => 'error',
        'text' => $e->getMessage()
    ];

}

header("Location: checkout.php");
exit;