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
// HELPER FUNCTIONS
// ==========================================

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($amount) {
    return '₦' . number_format((float)$amount, 2);
}


// ==========================================
// GET SALE ID
// ==========================================

$saleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$saleId || $saleId <= 0) {
    die("Invalid receipt request.");
}


// ==========================================
// FETCH SALE
// ==========================================

$stmt = $pdo->prepare("
    SELECT
        id,
        sale_number,
        total_amount,
        total_cost,
        total_profit,
        payment_method,
        admin_id,
        created_at
    FROM store_sales
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$saleId]);

$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    die("Sale record not found.");
}


// ==========================================
// FETCH SALE ITEMS
// ==========================================

$stmt = $pdo->prepare("
    SELECT
        product_name,
        sku,
        quantity,
        unit_price,
        unit_cost,
        subtotal,
        item_profit
    FROM store_sale_items
    WHERE sale_id = ?
    ORDER BY id ASC
");

$stmt->execute([$saleId]);

$items = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// PAYMENT METHOD
// ==========================================

$paymentMethods = [
    'cash' => 'Cash',
    'bank_transfer' => 'Bank Transfer',
    'pos' => 'POS Terminal'
];

$paymentMethod = $paymentMethods[$sale['payment_method']]
    ?? ucfirst($sale['payment_method']);

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Receipt <?= e($sale['sale_number']) ?></title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f2f5f3;
    color: #333;
    margin: 0;
    padding: 25px;
}

.receipt {
    max-width: 650px;
    margin: auto;
    background: white;
    padding: 35px;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.07);
}

.store-header {
    text-align: center;
    border-bottom: 2px dashed #ccc;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.store-header h1 {
    color: #104d2d;
    font-size: 23px;
    margin-bottom: 5px;
}

.store-header p {
    color: #777;
    font-size: 12px;
    margin: 5px 0;
}

.receipt-title {
    text-align: center;
    color: #198754;
    font-size: 18px;
    margin-bottom: 20px;
}

.sale-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 25px;
}

.info-box {
    font-size: 13px;
}

.info-box strong {
    display: block;
    color: #777;
    font-size: 11px;
    margin-bottom: 5px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

th {
    background: #104d2d;
    color: white;
    padding: 12px 8px;
    font-size: 11px;
    text-align: left;
}

td {
    padding: 12px 8px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
}

.text-right {
    text-align: right;
}

.summary {
    border-top: 2px dashed #ccc;
    padding-top: 15px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 7px 0;
    font-size: 13px;
}

.grand-total {
    background: #104d2d;
    color: white;
    padding: 15px;
    border-radius: 6px;
    margin-top: 12px;
    display: flex;
    justify-content: space-between;
    font-size: 18px;
    font-weight: bold;
}

.payment-info {
    margin-top: 20px;
    padding: 13px;
    background: #eaf5ee;
    border-radius: 6px;
    font-size: 13px;
}

.thank-you {
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px dashed #ccc;
    color: #104d2d;
}

.thank-you h3 {
    margin-bottom: 7px;
}

.thank-you p {
    font-size: 12px;
    color: #777;
}

.actions {
    max-width: 650px;
    margin: 20px auto;
    display: flex;
    gap: 10px;
}

.actions a,
.actions button {
    flex: 1;
    text-align: center;
    padding: 13px;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    cursor: pointer;
    text-decoration: none;
}

.print-btn {
    background: #198754;
    color: white;
}

.back-btn {
    background: #104d2d;
    color: white;
}

@media(max-width: 500px) {

    body {
        padding: 10px;
    }

    .receipt {
        padding: 18px;
    }

    .store-header h1 {
        font-size: 18px;
    }

    .sale-info {
        grid-template-columns: 1fr 1fr;
    }

    th,
    td {
        padding: 9px 5px;
        font-size: 10px;
    }

    .actions {
        flex-direction: column;
    }

}

@media print {

    body {
        background: white;
        padding: 0;
    }

    .receipt {
        box-shadow: none;
        border-radius: 0;
        max-width: 100%;
        padding: 15px;
    }

    .actions {
        display: none;
    }

}

</style>

</head>

<body>


<div class="receipt">


    <div class="store-header">

        <h1>ABU-ABDURRAHMAN COLLECTIONS</h1>

        <p>Physical Store Sales Receipt</p>

        <p>Thank you for shopping with us.</p>

    </div>


    <h2 class="receipt-title">SALES RECEIPT</h2>


    <div class="sale-info">

        <div class="info-box">

            <strong>SALE NUMBER</strong>

            <?= e($sale['sale_number']) ?>

        </div>


        <div class="info-box">

            <strong>DATE & TIME</strong>

            <?= e(date('d M Y, h:i A', strtotime($sale['created_at']))) ?>

        </div>


        <div class="info-box">

            <strong>PAYMENT METHOD</strong>

            <?= e($paymentMethod) ?>

        </div>


        <div class="info-box">

            <strong>PROCESSED BY</strong>

            <?= e($adminName) ?>

        </div>

    </div>



    <table>

        <thead>

            <tr>

                <th>Product</th>

                <th>Qty</th>

                <th>Price</th>

                <th class="text-right">Subtotal</th>

            </tr>

        </thead>


        <tbody>

            <?php foreach ($items as $item): ?>

                <tr>

                    <td>

                        <strong><?= e($item['product_name']) ?></strong>

                        <?php if (!empty($item['sku'])): ?>

                            <br>

                            <small>SKU: <?= e($item['sku']) ?></small>

                        <?php endif; ?>

                    </td>


                    <td>
                        <?= number_format((int)$item['quantity']) ?>
                    </td>


                    <td>
                        <?= money($item['unit_price']) ?>
                    </td>


                    <td class="text-right">
                        <?= money($item['subtotal']) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>



    <div class="summary">


        <div class="summary-row">

            <span>Total Items</span>

            <strong><?= number_format(array_sum(array_column($items, 'quantity'))) ?></strong>

        </div>


        <div class="grand-total">

            <span>TOTAL PAID</span>

            <span><?= money($sale['total_amount']) ?></span>

        </div>


        <div class="payment-info">

            <strong>Payment:</strong>

            <?= e($paymentMethod) ?>

            <br><br>

            <strong>Sale Status:</strong>

            Completed / Paid

        </div>


    </div>



    <div class="thank-you">

        <h3>Thank You!</h3>

        <p>We appreciate your patronage.</p>

        <p>ABU-ABDURRAHMAN COLLECTIONS</p>

    </div>


</div>



<div class="actions">

    <button
        type="button"
        class="print-btn"
        onclick="window.print()"
    >
        Print Receipt
    </button>


    <a href="pos.php" class="back-btn">
        New Sale
    </a>


    <a href="dashboard.php" class="back-btn">
        Dashboard
    </a>

</div>


</body>
</html>