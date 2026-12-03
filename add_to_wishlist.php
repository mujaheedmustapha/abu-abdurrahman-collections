<?php

require_once 'includes/customer_auth.php';

require_customer();


// ==========================================
// POST REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}


// ==========================================
// CSRF PROTECTION
// ==========================================

customer_verify_csrf();


// ==========================================
// GET PRODUCT ID
// ==========================================

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    header("Location: index.php");
    exit;
}

$userId = (int) $_SESSION['customer_id'];


// ==========================================
// CHECK PRODUCT
// ==========================================

try {

    $stmt = $pdo->prepare("
        SELECT id
        FROM products
        WHERE id = ?
        AND status = 'active'
        AND deleted_at IS NULL
        LIMIT 1
    ");

    $stmt->execute([$productId]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {

        $_SESSION['wishlist_message'] = [
            'type' => 'error',
            'text' => 'This product is currently unavailable.'
        ];

        header("Location: index.php");
        exit;
    }


    // ==========================================
    // ADD TO WISHLIST
    // ==========================================

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO wishlists
        (user_id, product_id)
        VALUES (?, ?)
    ");

    $stmt->execute([
        $userId,
        $productId
    ]);


    if ($stmt->rowCount() > 0) {

        $_SESSION['wishlist_message'] = [
            'type' => 'success',
            'text' => 'Product added to your wishlist successfully.'
        ];

    } else {

        $_SESSION['wishlist_message'] = [
            'type' => 'info',
            'text' => 'This product is already in your wishlist.'
        ];

    }


    header("Location: wishlist.php");
    exit;


} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION['wishlist_message'] = [
        'type' => 'error',
        'text' => 'Unable to add product to wishlist. Please try again.'
    ];

    header("Location: wishlist.php");
    exit;

}