<?php

require_once 'auth.php';


// ==========================================
// CHECK POST REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: deleted_products.php");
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
// GET PRODUCT ID
// ==========================================

$product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);


if (!$product_id || $product_id <= 0) {

    header("Location: deleted_products.php?error=failed");
    exit;

}


// ==========================================
// CHECK DELETED PRODUCT
// ==========================================

$stmt = $pdo->prepare("

    SELECT id

    FROM products

    WHERE id = ?

    AND deleted_at IS NOT NULL

    LIMIT 1

");

$stmt->execute([$product_id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$product) {

    header("Location: deleted_products.php?error=failed");
    exit;

}


// ==========================================
// RESTORE PRODUCT
// ==========================================

try {

    $stmt = $pdo->prepare("

        UPDATE products

        SET

            deleted_at = NULL,

            status = 'inactive'

        WHERE id = ?

        AND deleted_at IS NOT NULL

    ");

    $stmt->execute([$product_id]);


    if ($stmt->rowCount() > 0) {

        header("Location: deleted_products.php?success=restored");
        exit;

    }


    header("Location: deleted_products.php?error=failed");
    exit;


} catch (PDOException $e) {

    error_log("Product restore error: " . $e->getMessage());

    header("Location: deleted_products.php?error=failed");
    exit;

}

?>
