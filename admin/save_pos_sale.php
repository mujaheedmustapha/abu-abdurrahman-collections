<?php

session_start();

require_once "../config/database.php";

// ==========================================
// ADMIN AUTHENTICATION
// ==========================================

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}


// ==========================================
// ONLY POST REQUEST
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pos.php");
    exit;
}


// ==========================================
// CSRF VALIDATION
// ==========================================

if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['pos_csrf']) ||
    !hash_equals($_SESSION['pos_csrf'], $_POST['csrf_token'])
) {
    $_SESSION['pos_error'] = "Invalid request. Please try again.";
    header("Location: pos.php");
    exit;
}


// ==========================================
// GET FORM DATA
// ==========================================

$productIds = $_POST['product_ids'] ?? [];
$quantities = $_POST['quantities'] ?? [];

$paymentMethod = $_POST['payment_method'] ?? 'cash';

$adminId = (int) $_SESSION['admin_id'];


// ==========================================
// VALIDATE PAYMENT METHOD
// ==========================================

$allowedMethods = [
    'cash',
    'bank_transfer',
    'pos'
];

if (!in_array($paymentMethod, $allowedMethods, true)) {

    $_SESSION['pos_error'] = "Invalid payment method.";

    header("Location: pos.php");
    exit;
}


// ==========================================
// VALIDATE PRODUCTS
// ==========================================

if (
    !is_array($productIds) ||
    !is_array($quantities) ||
    count($productIds) === 0 ||
    count($productIds) !== count($quantities) ||
    count($productIds) > 100
) {

    $_SESSION['pos_error'] = "Please select valid products.";

    header("Location: pos.php");
    exit;
}


// ==========================================
// COMBINE DUPLICATE PRODUCTS
// ==========================================

$requestedProducts = [];

foreach ($productIds as $index => $productId) {

    $productId = filter_var(
        $productId,
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $quantities[$index] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $productId === false ||
        $productId <= 0 ||
        $quantity === false ||
        $quantity <= 0
    ) {

        $_SESSION['pos_error'] = "Invalid product or quantity.";

        header("Location: pos.php");
        exit;
    }

    if (!isset($requestedProducts[$productId])) {
        $requestedProducts[$productId] = 0;
    }

    $requestedProducts[$productId] += $quantity;

    if ($requestedProducts[$productId] > 100000) {

        $_SESSION['pos_error'] = "Invalid quantity.";

        header("Location: pos.php");
        exit;
    }
}


// ==========================================
// START DATABASE TRANSACTION
// ==========================================

try {

    $pdo->beginTransaction();


    // ======================================
    // PREPARE PRODUCT QUERY
    // ======================================

    $productStmt = $pdo->prepare("
        SELECT
            id,
            product_name,
            sku,
            price,
            cost_price,
            stock_quantity
        FROM products
        WHERE id = ?
          AND status = 'active'
          AND deleted_at IS NULL
        FOR UPDATE
    ");


    // ======================================
    // PREPARE STOCK UPDATE
    // ======================================

    $stockStmt = $pdo->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity - ?
        WHERE id = ?
          AND stock_quantity >= ?
    ");


    // ======================================
    // PREPARE SALE ITEMS INSERT
    // ======================================

    $itemStmt = $pdo->prepare("
        INSERT INTO store_sale_items (
            sale_id,
            product_id,
            product_name,
            sku,
            quantity,
            unit_price,
            unit_cost,
            subtotal,
            item_profit
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");


    // ======================================
    // CALCULATE SALE TOTALS
    // ======================================

    $totalAmount = 0;

    $totalCost = 0;

    $totalProfit = 0;

    $saleItems = [];


    foreach ($requestedProducts as $productId => $quantity) {

        $productStmt->execute([$productId]);

        $product = $productStmt->fetch(PDO::FETCH_ASSOC);


        if (!$product) {

            throw new Exception(
                "One of the selected products is unavailable."
            );
        }


        // Check available stock

        $availableStock = (int) $product['stock_quantity'];

        if ($quantity > $availableStock) {

            throw new Exception(
                $product['product_name'] .
                " has only " . $availableStock .
                " item(s) available in stock."
            );
        }


        // Get actual database prices

        $unitPrice = (float) $product['price'];

        $unitCost = (float) $product['cost_price'];


        if ($unitPrice < 0 || $unitCost < 0) {

            throw new Exception(
                "Invalid product price detected."
            );
        }


        // Calculate totals

        $subtotal = round($unitPrice * $quantity, 2);

        $itemCost = round($unitCost * $quantity, 2);

        $itemProfit = round($subtotal - $itemCost, 2);


        $totalAmount += $subtotal;

        $totalCost += $itemCost;

        $totalProfit += $itemProfit;


        $saleItems[] = [

            'product' => $product,

            'product_id' => $productId,

            'quantity' => $quantity,

            'unit_price' => $unitPrice,

            'unit_cost' => $unitCost,

            'subtotal' => $subtotal,

            'item_cost' => $itemCost,

            'item_profit' => $itemProfit

        ];

    }


    // Round final totals

    $totalAmount = round($totalAmount, 2);

    $totalCost = round($totalCost, 2);

    $totalProfit = round($totalProfit, 2);


    if ($totalAmount <= 0 || empty($saleItems)) {

        throw new Exception("Invalid sale amount.");
    }


    // ======================================
    // GENERATE SALE NUMBER
    // ======================================

    $saleNumber = 'POS-' .
        date('Ymd') . '-' .
        strtoupper(bin2hex(random_bytes(4)));


    // ======================================
    // SAVE MAIN SALE RECORD
    // ======================================

    $saleStmt = $pdo->prepare("
        INSERT INTO store_sales (
            sale_number,
            total_amount,
            total_cost,
            total_profit,
            payment_method,
            admin_id
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $saleStmt->execute([

        $saleNumber,

        $totalAmount,

        $totalCost,

        $totalProfit,

        $paymentMethod,

        $adminId

    ]);


    $saleId = (int) $pdo->lastInsertId();


    // ======================================
    // SAVE SALE ITEMS AND REDUCE STOCK
    // ======================================

    foreach ($saleItems as $item) {

        $productId = $item['product_id'];

        $quantity = $item['quantity'];


        // Reduce inventory stock

        $stockStmt->execute([

            $quantity,

            $productId,

            $quantity

        ]);


        if ($stockStmt->rowCount() !== 1) {

            throw new Exception(
                "Unable to update stock for " .
                $item['product']['product_name']
            );
        }


        // Save sale item

        $itemStmt->execute([

            $saleId,

            $productId,

            $item['product']['product_name'],

            $item['product']['sku'],

            $quantity,

            $item['unit_price'],

            $item['unit_cost'],

            $item['subtotal'],

            $item['item_profit']

        ]);

    }


    // ======================================
    // COMMIT TRANSACTION
    // ======================================

    $pdo->commit();


    // Generate a new CSRF token

    $_SESSION['pos_csrf'] = bin2hex(random_bytes(32));


    // Save success message

    $_SESSION['pos_success'] =

        "Sale completed successfully. Sale Number: " .
        $saleNumber;


    // Redirect to receipt page

    header(
        "Location: pos_receipt.php?id=" . $saleId
    );

    exit;


} catch (Throwable $e) {


    // Roll back all database changes

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }


    // Save error message

    $_SESSION['pos_error'] = $e->getMessage();


    // Redirect back to POS

    header("Location: pos.php");

    exit;

}