<?php

session_start();

require_once "../config/database.php";

// ==========================================
// ADMIN AUTHENTICATION
// ==========================================

if (!isset($_SESSION["admin_id"])) {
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
// GET ORDER ID
// ==========================================

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    header("Location: orders.php");
    exit;
}


// ==========================================
// FETCH ORDER DETAILS
// ==========================================

$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$orderId]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$order) {
    header("Location: orders.php");
    exit;
}


// ==========================================
// FETCH ORDER ITEMS
// ==========================================

$stmt = $pdo->prepare("
    SELECT
        id,
        order_id,
        product_id,
        product_name,
        product_sku,
        quantity,
        unit_price,
        subtotal
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
");

$stmt->execute([$orderId]);

$items = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// ORDER STATUS CLASS
// ==========================================

$orderStatusClasses = [
    'pending'    => 'pending',
    'confirmed'  => 'confirmed',
    'processing' => 'processing',
    'shipped'    => 'shipped',
    'delivered'  => 'delivered',
    'cancelled'  => 'cancelled'
];

$orderStatus = $order['order_status'] ?? 'pending';

$orderStatusClass = $orderStatusClasses[$orderStatus] ?? 'pending';


// ==========================================
// PAYMENT STATUS CLASS
// ==========================================

$paymentStatusClasses = [
    'pending'  => 'pending',
    'paid'     => 'paid',
    'failed'   => 'failed',
    'refunded' => 'refunded'
];

$paymentStatus = $order['payment_status'] ?? 'pending';

$paymentStatusClass = $paymentStatusClasses[$paymentStatus] ?? 'pending';


// ==========================================
// PAYMENT METHOD
// ==========================================

$paymentMethod = str_replace(
    '_',
    ' ',
    $order['payment_method'] ?? ''
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Details | Admin</title>


<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7f5;
    color: #333;
}


/* HEADER */

.header {
    background: #126b3a;
    color: white;
    padding: 18px 25px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    flex-wrap: wrap;
    gap: 12px;
}

.header h2 {
    font-size: 21px;
}

.header a {
    background: #198754;
    color: white;
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 5px;
    font-size: 14px;
}

.header a:hover {
    background: #0f5132;
}


/* CONTAINER */

.container {
    max-width: 1200px;
    margin: auto;
    padding: 25px;
}

.page-title {
    margin-bottom: 22px;
}

.page-title h2 {
    color: #126b3a;
    margin-bottom: 7px;
}

.page-title p {
    color: #777;
    font-size: 14px;
}


/* CARDS */

.card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.card h3 {
    color: #126b3a;
    margin-bottom: 18px;
    font-size: 18px;
    border-bottom: 1px solid #eee;
    padding-bottom: 12px;
}


/* ORDER SUMMARY */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.summary-item small {
    display: block;
    color: #888;
    margin-bottom: 7px;
    font-size: 12px;
}

.summary-item strong {
    font-size: 14px;
    color: #333;
    word-break: break-word;
}

.order-number {
    color: #126b3a !important;
}


/* BADGES */

.badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: capitalize;
}

.pending {
    background: #fff3cd;
    color: #856404;
}

.confirmed {
    background: #cfe2ff;
    color: #084298;
}

.processing {
    background: #cff4fc;
    color: #055160;
}

.shipped {
    background: #e2d9f3;
    color: #432874;
}

.delivered,
.paid {
    background: #d1e7dd;
    color: #0f5132;
}

.cancelled,
.failed {
    background: #f8d7da;
    color: #842029;
}

.refunded {
    background: #e2d9f3;
    color: #432874;
}


/* CUSTOMER INFORMATION */

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.info-box {
    background: #f8faf9;
    padding: 17px;
    border-radius: 6px;
}

.info-box h4 {
    color: #126b3a;
    margin-bottom: 12px;
}

.info-box p {
    font-size: 14px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}


/* TABLE */

.table-responsive {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #eaf4ee;
    color: #126b3a;
    padding: 13px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

tbody tr:hover {
    background: #fafafa;
}

.product-name {
    font-weight: bold;
    color: #333;
}

.product-sku {
    color: #888;
    font-size: 11px;
    margin-top: 5px;
}


/* TOTALS */

.totals {
    max-width: 420px;
    margin-left: auto;
    margin-top: 20px;
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 11px 0;
    border-bottom: 1px solid #eee;
    font-size: 14px;
    gap: 15px;
}

.grand-total {
    color: #126b3a;
    font-size: 18px;
    font-weight: bold;
    border-bottom: none;
    padding-top: 16px;
}


/* CUSTOMER NOTE */

.note-box {
    background: #fffbea;
    border-left: 4px solid #ffc107;
    padding: 15px;
    line-height: 1.7;
    font-size: 14px;
    overflow-wrap: anywhere;
}


/* BUTTONS */

.action-buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    font-size: 14px;
    border: none;
    cursor: pointer;
}

.btn-back {
    background: #126b3a;
    color: white;
}

.btn-manage {
    background: #fd7e14;
    color: white;
}

.btn-print {
    background: #0d6efd;
    color: white;
}

.btn:hover {
    opacity: 0.9;
}


/* EMPTY ITEMS */

.empty-items {
    text-align: center;
    padding: 25px;
    color: #888;
}


/* FOOTER */

.footer {
    text-align: center;
    padding: 25px;
    color: #888;
    font-size: 13px;
}


/* RESPONSIVE */

@media(max-width: 850px) {

    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 600px) {

    .container {
        padding: 15px;
    }

    .header {
        padding: 15px;
    }

    .header h2 {
        font-size: 17px;
    }

    .summary-grid,
    .info-grid {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 16px;
    }

}


/* PRINT */

@media print {

    body {
        background: white;
    }

    .header a,
    .action-buttons,
    .footer {
        display: none;
    }

    .container {
        max-width: 100%;
        padding: 0;
    }

    .card {
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
    }

}

</style>

</head>


<body>


<!-- HEADER -->

<div class="header">

    <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

    <a href="orders.php">Back to Orders</a>

</div>


<div class="container">


    <!-- PAGE TITLE -->

    <div class="page-title">

        <h2>Order Details</h2>

        <p>
            Complete information about this customer order.
        </p>

    </div>


    <!-- ORDER SUMMARY -->

    <div class="card">

        <h3>Order Information</h3>

        <div class="summary-grid">


            <div class="summary-item">

                <small>Order Number</small>

                <strong class="order-number">
                    <?= e($order['order_number']) ?>
                </strong>

            </div>


            <div class="summary-item">

                <small>Order Date</small>

                <strong>
                    <?= date(
                        'd M Y, h:i A',
                        strtotime($order['created_at'])
                    ) ?>
                </strong>

            </div>


            <div class="summary-item">

                <small>Order Status</small>

                <strong>

                    <span class="badge <?= e($orderStatusClass) ?>">

                        <?= e($orderStatus) ?>

                    </span>

                </strong>

            </div>


            <div class="summary-item">

                <small>Payment Status</small>

                <strong>

                    <span class="badge <?= e($paymentStatusClass) ?>">

                        <?= e($paymentStatus) ?>

                    </span>

                </strong>

            </div>


            <div class="summary-item">

                <small>Payment Method</small>

                <strong>
                    <?= e(ucwords($paymentMethod)) ?>
                </strong>

            </div>


            <div class="summary-item">

                <small>Customer ID</small>

                <strong>
                    <?= (int)$order['user_id'] ?>
                </strong>

            </div>


        </div>

    </div>



    <!-- CUSTOMER AND DELIVERY INFORMATION -->

    <div class="card">

        <h3>Customer & Delivery Information</h3>

        <div class="info-grid">


            <div class="info-box">

                <h4>Customer Information</h4>

                <p>

                    <strong>Name:</strong>

                    <?= e($order['recipient_name']) ?>

                </p>


                <p>

                    <strong>Phone:</strong>

                    <?= e($order['recipient_phone']) ?>

                </p>


            </div>



            <div class="info-box">

                <h4>Delivery Address</h4>

                <p>

                    <strong>Address:</strong><br>

                    <?= nl2br(e($order['delivery_address'])) ?>

                </p>


                <p>

                    <strong>City:</strong>

                    <?= e($order['delivery_city'] ?: 'Not specified') ?>

                </p>


                <p>

                    <strong>State:</strong>

                    <?= e($order['delivery_state'] ?: 'Not specified') ?>

                </p>


            </div>


        </div>

    </div>



    <!-- ORDER ITEMS -->

    <div class="card">

        <h3>Products Ordered</h3>


        <?php if (!empty($items)): ?>


            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Product</th>

                            <th>Quantity</th>

                            <th>Unit Price</th>

                            <th>Subtotal</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php

                    $counter = 1;

                    foreach ($items as $item):

                    ?>


                        <tr>


                            <td>
                                <?= $counter++ ?>
                            </td>


                            <td>

                                <div class="product-name">

                                    <?= e($item['product_name']) ?>

                                </div>


                                <?php if (!empty($item['product_sku'])): ?>

                                    <div class="product-sku">

                                        SKU: <?= e($item['product_sku']) ?>

                                    </div>

                                <?php endif; ?>


                            </td>


                            <td>
                                <?= (int)$item['quantity'] ?>
                            </td>


                            <td>
                                <?= money($item['unit_price']) ?>
                            </td>


                            <td>

                                <strong>

                                    <?= money($item['subtotal']) ?>

                                </strong>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                    </tbody>

                </table>

            </div>


        <?php else: ?>


            <div class="empty-items">

                No products found for this order.

            </div>


        <?php endif; ?>



        <!-- ORDER TOTALS -->

        <div class="totals">


            <div class="total-row">

                <span>Subtotal</span>

                <strong>
                    <?= money($order['subtotal']) ?>
                </strong>

            </div>


            <div class="total-row">

                <span>Delivery Fee</span>

                <strong>
                    <?= money($order['delivery_fee']) ?>
                </strong>

            </div>


            <div class="total-row">

                <span>Discount</span>

                <strong>
                    <?= money($order['discount_amount']) ?>
                </strong>

            </div>


            <div class="total-row grand-total">

                <span>Grand Total</span>

                <strong>
                    <?= money($order['total_amount']) ?>
                </strong>

            </div>


        </div>


    </div>



    <!-- CUSTOMER NOTE -->

    <?php if (!empty($order['customer_note'])): ?>


        <div class="card">

            <h3>Customer Note</h3>

            <div class="note-box">

                <?= nl2br(e($order['customer_note'])) ?>

            </div>

        </div>


    <?php endif; ?>



    <!-- ACTION BUTTONS -->

    <div class="card">

        <div class="action-buttons">


            <a href="orders.php" class="btn btn-back">

                Back to Orders

            </a>


            <!-- MANAGE ORDER STATUS BUTTON -->

            <a
                href="manage_order_status.php?id=<?= (int)$order['id'] ?>"
                class="btn btn-manage"
            >

                Manage Order Status

            </a>


            <button
                type="button"
                onclick="window.print()"
                class="btn btn-print"
            >

                Print Order

            </button>


        </div>

    </div>


</div>


<div class="footer">

    &copy; <?= date('Y') ?> ABU-ABDURRAHMAN COLLECTIONS.

    All Rights Reserved.

</div>


</body>

</html>