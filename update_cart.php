<?php

require_once 'includes/customer_auth.php';

// ==========================================
// ONLY ALLOW POST REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit;
}


// ==========================================
// VERIFY CSRF TOKEN
// ==========================================

customer_verify_csrf();


// ==========================================
// GET PRODUCT ID AND QUANTITY
// ==========================================

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity  = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);


// ==========================================
// VALIDATE INPUT
// ==========================================

if (!$productId || $productId <= 0) {
    header("Location: cart.php");
    exit;
}

if (!$quantity || $quantity <= 0) {
    header("Location: cart.php");
    exit;
}


// ==========================================
// CHECK IF PRODUCT EXISTS
// ==========================================

$stmt = $pdo->prepare("
    SELECT
        id,
        product_name,
        stock_quantity,
        status
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$productId]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);


// ==========================================
// CHECK PRODUCT AVAILABILITY
// ==========================================

if (!$product || $product['status'] !== 'active') {

    unset($_SESSION['cart'][$productId]);

    header("Location: cart.php");
    exit;
}


// ==========================================
// CHECK AVAILABLE STOCK
// ==========================================

$availableStock = (int)$product['stock_quantity'];


// If product has no stock
if ($availableStock <= 0) {

    unset($_SESSION['cart'][$productId]);

    header("Location: cart.php");
    exit;
}


// If requested quantity exceeds available stock
if ($quantity > $availableStock) {

    $quantity = $availableStock;

}


// ==========================================
// UPDATE SHOPPING CART
// ==========================================

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$_SESSION['cart'][$productId] = $quantity;


// ==========================================
// REDIRECT BACK TO CART
// ==========================================

header("Location: cart.php?updated=1");
exit;

?>