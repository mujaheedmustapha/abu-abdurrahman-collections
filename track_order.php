<?php

require_once 'includes/customer_auth.php';

require_customer();

$userId = (int) $_SESSION['customer_id'];

$orderNumber = trim($_GET['order'] ?? '');

$order = null;
$message = '';


// ==========================================
// FETCH CUSTOMER ORDER
// ==========================================

if ($orderNumber !== '') {

    try {

        $stmt = $pdo->prepare("
            SELECT
                id,
                order_number,
                order_status,
                payment_status,
                total_amount,
                created_at
            FROM orders
            WHERE order_number = ?
            AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $orderNumber,
            $userId
        ]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $message = "Order not found.";
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $message = "Unable to load order tracking. Please try again.";

    }

} else {

    $message = "Invalid order reference.";

}


// ==========================================
// ORDER STATUS
// ==========================================

$status = strtolower(trim($order['order_status'] ?? ''));

$statuses = [
    'pending',
    'confirmed',
    'processing',
    'shipped',
    'delivered'
];

$statusLabels = [
    'pending' => 'Order Received',
    'confirmed' => 'Order Confirmed',
    'processing' => 'Processing Order',
    'shipped' => 'Order Shipped',
    'delivered' => 'Order Delivered'
];

$currentStep = array_search($status, $statuses, true);

if ($currentStep === false) {
    $currentStep = -1;
}

require_once 'includes/header.php';

?>

<style>

.tracking-container {
    max-width: 950px;
    margin: 40px auto;
    padding: 20px;
}

.tracking-box {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.07);
}

.tracking-box h2 {
    color: #126b3a;
    margin-bottom: 10px;
}

.order-info {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 25px;
}

.info-item {
    padding: 8px;
}

.info-item small {
    display: block;
    color: #777;
    margin-bottom: 7px;
}

.info-item strong {
    color: #222;
}

.tracking-progress {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 60px 0 40px;
}

.tracking-progress::before {
    content: '';
    position: absolute;
    top: 18px;
    left: 0;
    width: 100%;
    height: 5px;
    background: #ddd;
    z-index: 1;
}

.progress-line {
    position: absolute;
    top: 18px;
    left: 0;
    height: 5px;
    background: #126b3a;
    z-index: 2;
    transition: width 0.4s ease;
}

.progress-step {
    position: relative;
    z-index: 3;
    text-align: center;
    width: 20%;
}

.step-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #ddd;
    color: #555;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 12px;
    font-weight: bold;
    border: 4px solid #fff;
}

.progress-step.completed .step-circle {
    background: #126b3a;
    color: white;
}

.progress-step.current .step-circle {
    background: #f0b429;
    color: #222;
    box-shadow: 0 0 0 4px rgba(240,180,41,0.2);
}

.progress-step small {
    display: block;
    font-size: 12px;
    color: #777;
}

.progress-step.completed small,
.progress-step.current small {
    color: #126b3a;
    font-weight: bold;
}

.cancelled-box {
    background: #ffe5e5;
    color: #b00020;
    padding: 20px;
    border-radius: 8px;
    margin-top: 30px;
    text-align: center;
}

.cancelled-box h3 {
    margin-bottom: 8px;
}

.current-status {
    background: #e8f5ec;
    color: #126b3a;
    padding: 18px;
    border-radius: 8px;
    margin-top: 30px;
    text-align: center;
}

.current-status h3 {
    margin-bottom: 8px;
}

.tracking-actions {
    margin-top: 30px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.tracking-btn {
    display: inline-block;
    padding: 12px 18px;
    border-radius: 6px;
    text-decoration: none;
    background: #126b3a;
    color: white;
}

.tracking-btn:hover {
    background: #0b4d29;
}

.secondary-btn {
    background: #555;
}

.secondary-btn:hover {
    background: #333;
}

.error-message {
    background: #ffe5e5;
    color: #b00020;
    padding: 15px;
    border-radius: 6px;
    margin-top: 20px;
}

.payment-paid {
    color: #126b3a;
}

.payment-pending {
    color: #856404;
}

.payment-failed {
    color: #b00020;
}

@media(max-width: 650px) {

    .tracking-box {
        padding: 18px;
    }

    .order-info {
        grid-template-columns: 1fr;
    }

    .tracking-progress {
        margin-top: 45px;
    }

    .step-circle {
        width: 32px;
        height: 32px;
        font-size: 12px;
    }

    .progress-step small {
        font-size: 9px;
    }

    .tracking-progress::before,
    .progress-line {
        top: 14px;
    }

    .tracking-actions {
        flex-direction: column;
    }

    .tracking-btn {
        text-align: center;
    }

}

</style>


<div class="tracking-container">

    <div class="tracking-box">

        <h2>Track Your Order</h2>

        <p>
            Follow the progress of your order from confirmation
            until delivery.
        </p>

        <hr style="margin-top:20px;">


        <?php if ($message): ?>

            <div class="error-message">
                <?= customer_e($message) ?>
            </div>

            <div class="tracking-actions">

                <a href="my_orders.php" class="tracking-btn">
                    Back to My Orders
                </a>

            </div>


        <?php elseif ($order): ?>


            <!-- ORDER INFORMATION -->

            <div class="order-info">

                <div class="info-item">

                    <small>Order Number</small>

                    <strong>
                        <?= customer_e($order['order_number']) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Order Date</small>

                    <strong>
                        <?= date(
                            'd M Y',
                            strtotime($order['created_at'])
                        ) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Total Amount</small>

                    <strong>
                        ₦<?= number_format(
                            (float)$order['total_amount'],
                            2
                        ) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Payment Status</small>

                    <strong class="<?php
                        $paymentStatus = strtolower(
                            $order['payment_status']
                        );

                        echo $paymentStatus === 'paid'
                            ? 'payment-paid'
                            : ($paymentStatus === 'failed'
                                ? 'payment-failed'
                                : 'payment-pending');
                    ?>">

                        <?= customer_e(ucfirst($paymentStatus)) ?>

                    </strong>

                </div>

            </div>


            <?php if ($status === 'cancelled'): ?>


                <!-- CANCELLED ORDER -->

                <div class="cancelled-box">

                    <h3>Order Cancelled</h3>

                    <p>
                        Unfortunately, this order has been cancelled.
                        Please contact our support team if you need
                        further information.
                    </p>

                </div>


            <?php elseif ($currentStep >= 0): ?>


                <!-- ORDER PROGRESS -->

                <?php

                $progressWidth = ($currentStep / 4) * 100;

                ?>

                <h3 style="margin-top:40px; color:#126b3a;">
                    Order Progress
                </h3>


                <div class="tracking-progress">

                    <div
                        class="progress-line"
                        style="width:<?= $progressWidth ?>%;"
                    ></div>


                    <?php foreach ($statuses as $index => $step): ?>

                        <?php

                        $stepClass = '';

                        if ($index < $currentStep) {

                            $stepClass = 'completed';

                        } elseif ($index === $currentStep) {

                            $stepClass = 'current';

                        }

                        ?>


                        <div class="progress-step <?= $stepClass ?>">

                            <div class="step-circle">

                                <?php if ($index < $currentStep): ?>

                                    &#10003;

                                <?php else: ?>

                                    <?= $index + 1 ?>

                                <?php endif; ?>

                            </div>

                            <small>
                                <?= customer_e($statusLabels[$step]) ?>
                            </small>

                        </div>


                    <?php endforeach; ?>

                </div>


                <div class="current-status">

                    <h3>
                        Current Status:
                        <?= customer_e(ucfirst($status)) ?>
                    </h3>

                    <p>

                        <?php if ($status === 'pending'): ?>

                            Your order has been received.
                            We are waiting to confirm it.

                        <?php elseif ($status === 'confirmed'): ?>

                            Your order has been confirmed.
                            We will prepare it for processing.

                        <?php elseif ($status === 'processing'): ?>

                            Your order is currently being prepared.

                        <?php elseif ($status === 'shipped'): ?>

                            Your order has been shipped.
                            It is on its way to you.

                        <?php elseif ($status === 'delivered'): ?>

                            Your order has been successfully delivered.
                            Thank you for shopping with us!

                        <?php endif; ?>

                    </p>

                </div>


            <?php else: ?>


                <div class="error-message">

                    Unknown order status.
                    Please contact customer support.

                </div>


            <?php endif; ?>


            <div class="tracking-actions">

                <a href="my_orders.php" class="tracking-btn">
                    ← Back to My Orders
                </a>

                <a href="index.php" class="tracking-btn secondary-btn">
                    Continue Shopping
                </a>

            </div>


        <?php endif; ?>

    </div>

</div>


<?php require_once 'includes/footer.php'; ?>