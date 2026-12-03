<?php

require_once 'includes/customer_auth.php';

require_customer();

$userId = (int) $_SESSION['customer_id'];

$message = '';
$orders = [];


// ==========================================
// FETCH CUSTOMER ORDERS
// ==========================================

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
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");

    $stmt->execute([$userId]);

    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $message = "Unable to load your orders. Please try again.";

}


require_once 'includes/header.php';

?>

<style>

.my-orders-container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 20px;
}

.my-orders-box {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.07);
}

.my-orders-box h2 {
    color: #126b3a;
    margin-bottom: 10px;
}

.orders-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}

.orders-table th {
    background: #126b3a;
    color: white;
    padding: 15px;
    text-align: left;
}

.orders-table td {
    padding: 15px;
    border-bottom: 1px solid #eee;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    background: #fff3cd;
    color: #856404;
    border-radius: 20px;
    font-size: 12px;
    text-transform: capitalize;
}

.view-btn {
    display: inline-block;
    background: #126b3a;
    color: white;
    padding: 9px 13px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
    margin: 3px;
}

.view-btn:hover {
    background: #0b4d29;
}

.track-btn {
    display: inline-block;
    background: #0d6efd;
    color: white;
    padding: 9px 13px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
    margin: 3px;
}

.track-btn:hover {
    background: #084298;
}

.empty-orders {
    text-align: center;
    padding: 50px 15px;
}

.shop-btn {
    display: inline-block;
    background: #126b3a;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 6px;
}

.back-link {
    display: inline-block;
    margin-top: 25px;
    color: #126b3a;
    text-decoration: none;
    font-weight: bold;
}

.error-message {
    background: #ffe5e5;
    color: #b00020;
    padding: 12px;
    border-radius: 6px;
}

@media(max-width: 700px) {

    .my-orders-box {
        padding: 15px;
    }

    .orders-table th,
    .orders-table td {
        padding: 10px 7px;
        font-size: 12px;
    }

    .view-btn,
    .track-btn {
        display: block;
        text-align: center;
    }

}

</style>


<div class="my-orders-container">

    <div class="my-orders-box">

        <h2>My Orders</h2>

        <p>
            Welcome to your order history.
            Here you can view and track all your shopping orders.
        </p>

        <hr style="margin-top:20px;">


        <?php if ($message): ?>

            <p class="error-message">
                <?= customer_e($message) ?>
            </p>

        <?php elseif (!empty($orders)): ?>

            <div style="overflow-x:auto;">

                <table class="orders-table">

                    <thead>

                        <tr>
                            <th>Order Number</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Order Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= customer_e($order['order_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= date(
                                        'd M Y',
                                        strtotime($order['created_at'])
                                    ) ?>
                                </td>

                                <td>
                                    <strong>
                                        ₦<?= number_format(
                                            (float)$order['total_amount'],
                                            2
                                        ) ?>
                                    </strong>
                                </td>

                                <td>

                                    <span class="status-badge">
                                        <?= customer_e($order['order_status']) ?>
                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="success_order.php?order=<?= urlencode($order['order_number']) ?>"
                                        class="view-btn"
                                    >
                                        View Details
                                    </a>

                                    <a
                                        href="track_order.php?order=<?= urlencode($order['order_number']) ?>"
                                        class="track-btn"
                                    >
                                        Track Order
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-orders">

                <h3>No Orders Yet!</h3>

                <p>
                    You have not placed any orders yet.
                </p>

                <a href="index.php" class="shop-btn">
                    Start Shopping
                </a>

            </div>

        <?php endif; ?>


        <a href="account.php" class="back-link">
            ← Back to My Account
        </a>

    </div>

</div>


<?php require_once 'includes/footer.php'; ?>