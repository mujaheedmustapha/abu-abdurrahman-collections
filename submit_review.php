<?php

require_once 'includes/customer_auth.php';


// ==========================================
// REQUIRE CUSTOMER LOGIN
// ==========================================

require_customer();


// ==========================================
// POST REQUEST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}


// ==========================================
// VERIFY CSRF
// ==========================================

customer_verify_csrf();


// ==========================================
// GET CUSTOMER AND PRODUCT DETAILS
// ==========================================

$userId = (int) $_SESSION['customer_id'];

$productId = (int) ($_POST['product_id'] ?? 0);

$rating = (int) ($_POST['rating'] ?? 0);

$comment = trim($_POST['comment'] ?? '');


// ==========================================
// VALIDATE INPUT
// ==========================================

if ($productId <= 0) {
    die('Invalid product.');
}

if ($rating < 1 || $rating > 5) {
    die('Please select a rating between 1 and 5.');
}

if (strlen($comment) > 6000) {
    die('Your review is too long.');
}


// ==========================================
// CHECK PRODUCT
// ==========================================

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
    die('This product is unavailable.');
}


// ==========================================
// VERIFY DELIVERED ORDER
// ==========================================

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

$stmt->execute([
    $userId,
    $productId
]);

$hasPurchased = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hasPurchased) {
    die('You can only review products you have purchased and received.');
}


// ==========================================
// CHECK EXISTING REVIEW
// ==========================================

$stmt = $pdo->prepare("
    SELECT id, status
    FROM reviews
    WHERE user_id = ?
    AND product_id = ?
    LIMIT 1
");

$stmt->execute([
    $userId,
    $productId
]);

$existingReview = $stmt->fetch(PDO::FETCH_ASSOC);


// ==========================================
// HANDLE EXISTING REVIEW
// ==========================================

if ($existingReview) {

    if ($existingReview['status'] !== 'rejected') {

        $_SESSION['review_message'] =
            'You have already submitted a review for this product.';

        header("Location: product.php?id=" . $productId);
        exit;

    }

    // Allow rejected review to be corrected and resubmitted.

    $stmt = $pdo->prepare("
        UPDATE reviews

        SET rating = ?,
            comment = ?,
            status = 'pending',
            created_at = CURRENT_TIMESTAMP

        WHERE id = ?
        AND user_id = ?
    ");

    $stmt->execute([
        $rating,
        $comment,
        $existingReview['id'],
        $userId
    ]);

} else {

    // ==========================================
    // INSERT NEW REVIEW
    // ==========================================

    $stmt = $pdo->prepare("
        INSERT INTO reviews
        (
            user_id,
            product_id,
            rating,
            comment,
            status
        )

        VALUES (?, ?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $userId,
        $productId,
        $rating,
        $comment
    ]);

}


// ==========================================
// SUCCESS MESSAGE
// ==========================================

$_SESSION['review_message'] =
    'Your review has been submitted successfully. It will appear after admin approval.';


// ==========================================
// REDIRECT
// ==========================================

header("Location: product.php?id=" . $productId);
exit;

?>