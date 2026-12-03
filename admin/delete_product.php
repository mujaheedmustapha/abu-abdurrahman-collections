<?php

require_once 'auth.php';


// ==========================================
// POST REQUEST CHECK
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: products.php");
    exit;

}


// ==========================================
// CSRF VALIDATION
// ==========================================

if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {

    die("Invalid request. Please refresh the page and try again.");

}


// ==========================================
// GET PRODUCT ID AND ACTION
// ==========================================

$product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$action = $_POST['action'] ?? '';


if (!$product_id || $product_id <= 0) {

    header("Location: products.php");
    exit;

}


// ==========================================
// CHECK PRODUCT
// ==========================================

$stmt = $pdo->prepare("

    SELECT id, status, deleted_at

    FROM products

    WHERE id = ?

    LIMIT 1

");

$stmt->execute([$product_id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$product || $product['deleted_at'] !== null) {

    header("Location: products.php");
    exit;

}


// ==========================================
// DEACTIVATE PRODUCT
// ==========================================

if ($action === 'deactivate') {

    $stmt = $pdo->prepare("

        UPDATE products

        SET status = 'inactive'

        WHERE id = ?

    ");

    $stmt->execute([$product_id]);

    header("Location: products.php?success=deactivated");
    exit;

}


// ==========================================
// ACTIVATE PRODUCT
// ==========================================

if ($action === 'activate') {

    $stmt = $pdo->prepare("

        UPDATE products

        SET status = 'active'

        WHERE id = ?

    ");

    $stmt->execute([$product_id]);

    header("Location: products.php?success=activated");
    exit;

}


// ==========================================
// DELETE PRODUCT (SOFT DELETE)
// ==========================================

if ($action === 'delete') {

    $stmt = $pdo->prepare("

        UPDATE products

        SET
            status = 'inactive',
            deleted_at = NOW()

        WHERE id = ?

    ");

    $stmt->execute([$product_id]);

    header("Location: products.php?success=deleted");
    exit;

}


// ==========================================
// INVALID ACTION
// ==========================================

header("Location: products.php");
exit;

?>