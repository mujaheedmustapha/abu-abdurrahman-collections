<?php

require_once 'includes/customer_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

customer_verify_csrf();

$product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$product_id || !$quantity || $quantity < 1) {
    header('Location: index.php');
    exit;
}

// Check product
$stmt = $pdo->prepare("
    SELECT id, product_name, price, discount_price,
           stock_quantity, status
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product || $product['status'] !== 'active') {
    die('This product is currently unavailable.');
}

if ($product['stock_quantity'] < 1) {
    die('Sorry, this product is out of stock.');
}

if ($quantity > $product['stock_quantity']) {
    die('Requested quantity is greater than available stock.');
}

// Create cart if it does not exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Existing quantity
$current_quantity = $_SESSION['cart'][$product_id] ?? 0;

$new_quantity = $current_quantity + $quantity;

if ($new_quantity > $product['stock_quantity']) {
    die('You cannot add more than the available stock.');
}

// Add product
$_SESSION['cart'][$product_id] = $new_quantity;

header('Location: cart.php');
exit;