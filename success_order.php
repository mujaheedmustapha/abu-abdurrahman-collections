```php
<?php

require_once 'includes/customer_auth.php';

require_customer();

$userId = (int) $_SESSION['customer_id'];

$orderNumber = trim($_GET['order'] ?? '');

if ($orderNumber === '') {
    header("Location: account.php");
    exit;
}

// Get order belonging to the logged-in customer
$orderSql = "
    SELECT *
    FROM orders
    WHERE order_number = ?
    AND user_id = ?
    LIMIT 1
";

$orderStmt = $pdo->prepare($orderSql);
$orderStmt->execute([$orderNumber, $userId]);

$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: account.php");
    exit;
}

// Get order items
$itemSql = "
    SELECT *
    FROM order_items
    WHERE order_id = ?
";

$itemStmt = $pdo->prepare($itemSql);
$itemStmt->execute([$order['id']]);

$orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Successful | ABU-ABDURRAHMAN COLLECTIONS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>

        .success-container {
            max-width: 850px;
            margin: 45px auto;
            padding: 20px;
        }

        .success-box {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        }

        .success-icon {
            width: 75px;
            height: 75px;
            background: #e6f5eb;
            color: #126b3a;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 20px;
        }

        .success-box h2 {
            color: #126b3a;
            margin-bottom: 12px;
        }

        .order-number {
            background: #f3f9f5;
            padding: 15px;
            border-radius: 7px;
            margin: 20px 0;
        }

        .order-number strong {
            color: #126b3a;
            font-size: 19px;
        }

        .order-details {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .order-details h3 {
            color: #126b3a;
            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row span:first-child {
            color: #666;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 14px 0;
            border-bottom: 1px solid #eee;
        }

        .order-total {
            font-size: 20px;
            font-weight: bold;
            color: #126b3a;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            background: #fff3cd;
            color: #856404;
            font-size: 13px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .success-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 25px;
        }

        .success-btn {
            display: inline-block;
            padding: 13px 22px;
            background: #126b3a;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }

        .success-btn.secondary {
            background: #333;
        }

        @media(max-width: 600px) {

            .success-box {
                padding: 22px;
            }

            .detail-row,
            .order-item {
                font-size: 14px;
            }

        }

    </style>

</head>

<body>

<?php include 'includes/header.php'; ?>

<div class="success-container">

    <div class="success-box">

        <div class="success-icon">
            ✓
        </div>

        <h2>Order Placed Successfully!</h2>

        <p>
            Thank you for shopping with
            <strong>ABU-ABDURRAHMAN COLLECTIONS</strong>.
        </p>

        <p>
            Your order has been received successfully.
            We will process it shortly.
        </p>

        <div class="order-number">

            <p>Your Order Number</p>

            <strong>
                <?= customer_e($order['order_number']) ?>
            </strong>

        </div>

        <p>
            Please keep your Order Number for future reference.
        </p>

    </div>


    <div class="order-details">

        <h3>Order Information</h3>

        <div class="detail-row">

            <span>Order Status</span>

            <span class="status-badge">
                <?= customer_e($order['order_status']) ?>
            </span>

        </div>

        <div class="detail-row">

            <span>Payment Method</span>

            <strong>Cash on Delivery</strong>

        </div>

        <div class="detail-row">

            <span>Payment Status</span>

            <strong>
                <?= customer_e($order['payment_status']) ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>Order Date</span>

            <strong>
                <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
            </strong>

        </div>

        <br>

        <h3>Delivery Information</h3>

        <div class="detail-row">

            <span>Recipient</span>

            <strong>
                <?= customer_e($order['recipient_name']) ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>Phone</span>

            <strong>
                <?= customer_e($order['recipient_phone']) ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>Address</span>

            <strong>
                <?= nl2br(customer_e($order['delivery_address'])) ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>City</span>

            <strong>
                <?= customer_e($order['delivery_city'] ?? '') ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>State</span>

            <strong>
                <?= customer_e($order['delivery_state'] ?? '') ?>
            </strong>

        </div>

        <br>

        <h3>Items Ordered</h3>

        <?php if (!empty($orderItems)): ?>

            <?php foreach ($orderItems as $item): ?>

                <div class="order-item">

                    <div>

                        <strong>
                            <?= customer_e($item['product_name']) ?>
                        </strong>

                        <br>

                        <small>
                            Quantity: <?= (int)$item['quantity'] ?>
                        </small>

                    </div>

                    <strong>
                        ₦<?= number_format((float)$item['subtotal'], 2) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No order items found.</p>

        <?php endif; ?>


        <br>

        <div class="detail-row">

            <span>Subtotal</span>

            <strong>
                ₦<?= number_format((float)$order['subtotal'], 2) ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>Delivery Fee</span>

            <strong>
                ₦<?= number_format((float)$order['delivery_fee'], 2) ?>
            </strong>

        </div>

        <div class="detail-row">

            <span>Discount</span>

            <strong>
                ₦<?= number_format((float)$order['discount_amount'], 2) ?>
            </strong>

        </div>

        <div class="detail-row order-total">

            <span>Total Amount</span>

            <span>
                ₦<?= number_format((float)$order['total_amount'], 2) ?>
            </span>

        </div>


        <div class="success-actions">

            <a href="index.php" class="success-btn">
                Continue Shopping
            </a>

            <a href="account.php" class="success-btn secondary">
                My Account
            </a>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>
```