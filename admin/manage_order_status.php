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
// CSRF TOKEN
// ==========================================

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['admin_csrf_token'];


// ==========================================
// GET ORDER ID
// ==========================================

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    die("Invalid Order ID.");
}


// ==========================================
// FETCH ORDER
// ==========================================

$stmt = $pdo->prepare("
    SELECT
        id,
        order_number,
        recipient_name,
        recipient_phone,
        delivery_address,
        delivery_city,
        delivery_state,
        total_amount,
        payment_method,
        payment_status,
        order_status,
        created_at
    FROM orders
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$orderId]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}


// ==========================================
// ORDER AND PAYMENT STATUSES
// ==========================================

$orderStatuses = [
    'pending',
    'confirmed',
    'processing',
    'shipped',
    'delivered',
    'cancelled'
];

$paymentStatuses = [
    'pending',
    'paid',
    'failed',
    'refunded'
];


// ==========================================
// FLASH MESSAGES
// ==========================================

$successMessage = $_SESSION['order_status_success'] ?? '';
$errorMessage = $_SESSION['order_status_error'] ?? '';

unset(
    $_SESSION['order_status_success'],
    $_SESSION['order_status_error']
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Order Status</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    background: #f4f7f5;
    font-family: Arial, sans-serif;
    color: #333;
}

.container {
    max-width: 900px;
    margin: 20px auto;
}

.header {
    background: #126b3a;
    color: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.header h2 {
    margin: 0;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.card h3 {
    margin-top: 0;
    color: #126b3a;
    border-bottom: 1px solid #eee;
    padding-bottom: 12px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.info-item {
    padding: 12px;
    background: #f8faf8;
    border-radius: 5px;
}

.info-item strong {
    display: block;
    margin-bottom: 6px;
    color: #555;
}

select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
    margin: 10px 0 15px;
    background: white;
}

.btn {
    display: inline-block;
    border: none;
    padding: 12px 18px;
    border-radius: 5px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    color: white;
    text-align: center;
}

.btn-green {
    background: #198754;
}

.btn-green:hover {
    background: #126b3a;
}

.btn-blue {
    background: #0d6efd;
}

.btn-blue:hover {
    background: #084db0;
}

.btn-orange {
    background: #fd7e14;
}

.btn-gray {
    background: #6c757d;
}

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.alert {
    padding: 14px;
    border-radius: 5px;
    margin-bottom: 18px;
}

.alert-success {
    background: #d1e7dd;
    color: #0f5132;
}

.alert-error {
    background: #f8d7da;
    color: #842029;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    background: #e9ecef;
    color: #333;
}

.note {
    background: #fff3cd;
    color: #664d03;
    padding: 12px;
    border-radius: 5px;
    margin-top: 12px;
    font-size: 13px;
    line-height: 1.5;
}

@media(max-width: 600px) {

    body {
        padding: 10px;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 18px;
    }

    .actions {
        flex-direction: column;
    }

    .btn {
        width: 100%;
    }

}

</style>

</head>

<body>

<div class="container">

    <div class="header">
        <h2>Manage Order Status</h2>
        <p>Manage order approval and payment confirmation.</p>
    </div>


    <!-- ======================================
         FLASH MESSAGES
    ======================================= -->

    <?php if ($successMessage): ?>

        <div class="alert alert-success">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>


    <?php if ($errorMessage): ?>

        <div class="alert alert-error">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>


    <!-- ======================================
         ORDER INFORMATION
    ======================================= -->

    <div class="card">

        <h3>Order Information</h3>

        <div class="info-grid">

            <div class="info-item">
                <strong>Order Number</strong>
                <?= e($order['order_number']) ?>
            </div>

            <div class="info-item">
                <strong>Customer Name</strong>
                <?= e($order['recipient_name']) ?>
            </div>

            <div class="info-item">
                <strong>Phone Number</strong>
                <?= e($order['recipient_phone']) ?>
            </div>

            <div class="info-item">
                <strong>Total Amount</strong>
                <?= money($order['total_amount']) ?>
            </div>

            <div class="info-item">
                <strong>Payment Method</strong>
                <?= e(ucwords(str_replace('_', ' ', $order['payment_method']))) ?>
            </div>

            <div class="info-item">
                <strong>Order Date</strong>
                <?= e($order['created_at']) ?>
            </div>

            <div class="info-item">
                <strong>Current Order Status</strong>
                <span class="status">
                    <?= e(ucwords($order['order_status'])) ?>
                </span>
            </div>

            <div class="info-item">
                <strong>Current Payment Status</strong>
                <span class="status">
                    <?= e(ucwords($order['payment_status'])) ?>
                </span>
            </div>

            <div class="info-item">
                <strong>Delivery Address</strong>
                <?= e($order['delivery_address']) ?>
            </div>

            <div class="info-item">
                <strong>City / State</strong>
                <?= e($order['delivery_city'] ?? '') ?>
                /
                <?= e($order['delivery_state'] ?? '') ?>
            </div>

        </div>

    </div>


    <!-- ======================================
         ORDER STATUS MANAGEMENT
    ======================================= -->

    <div class="card">

        <h3>Order Status Management</h3>

        <p>
            Current Status:
            <strong><?= e(ucwords($order['order_status'])) ?></strong>
        </p>


        <!-- APPROVE ORDER BUTTON -->

        <?php if ($order['order_status'] === 'pending'): ?>

            <form
                method="POST"
                action="update_order_status.php"
                onsubmit="return confirm('Are you sure you want to approve this order?');"
            >

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= (int)$order['id'] ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="order_status"
                    value="confirmed"
                >

                <button type="submit" class="btn btn-green">
                    Approve Order
                </button>

            </form>

        <?php elseif ($order['order_status'] === 'confirmed'): ?>

            <div class="alert alert-success">
                This order has already been approved.
            </div>

        <?php endif; ?>


        <hr style="margin: 22px 0; border: 0; border-top: 1px solid #eee;">


        <!-- UPDATE ORDER STATUS FORM -->

        <form method="POST" action="update_order_status.php">

            <input
                type="hidden"
                name="order_id"
                value="<?= (int)$order['id'] ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($csrfToken) ?>"
            >

            <label><strong>Change Order Status</strong></label>

            <select name="order_status" required>

                <?php foreach ($orderStatuses as $status): ?>

                    <option
                        value="<?= e($status) ?>"
                        <?= $order['order_status'] === $status ? 'selected' : '' ?>
                    >
                        <?= e(ucwords($status)) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-orange">
                Update Order Status
            </button>

        </form>

    </div>


    <!-- ======================================
         PAYMENT STATUS MANAGEMENT
    ======================================= -->

    <div class="card">

        <h3>Payment Status Management</h3>

        <p>
            Current Payment Status:
            <strong><?= e(ucwords($order['payment_status'])) ?></strong>
        </p>


        <!-- APPROVE PAYMENT BUTTON -->

        <?php if ($order['payment_status'] === 'pending'): ?>

            <form
                method="POST"
                action="update_payment_status.php"
                onsubmit="return confirm('Have you verified that the payment has actually been received?');"
            >

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= (int)$order['id'] ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="payment_status"
                    value="paid"
                >

                <button type="submit" class="btn btn-blue">
                    Approve Payment
                </button>

            </form>

        <?php elseif ($order['payment_status'] === 'paid'): ?>

            <div class="alert alert-success">
                Payment has already been approved.
            </div>

        <?php endif; ?>


        <div class="note">
            Important: Only approve payment after confirming that the money
            has actually been received. For Cash on Delivery orders, do not
            approve payment before collecting the money.
        </div>


        <hr style="margin: 22px 0; border: 0; border-top: 1px solid #eee;">


        <!-- UPDATE PAYMENT STATUS FORM -->

        <form method="POST" action="update_payment_status.php">

            <input
                type="hidden"
                name="order_id"
                value="<?= (int)$order['id'] ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($csrfToken) ?>"
            >

            <label><strong>Change Payment Status</strong></label>

            <select name="payment_status" required>

                <?php foreach ($paymentStatuses as $status): ?>

                    <option
                        value="<?= e($status) ?>"
                        <?= $order['payment_status'] === $status ? 'selected' : '' ?>
                    >
                        <?= e(ucwords($status)) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-orange">
                Update Payment Status
            </button>

        </form>

    </div>


    <!-- ======================================
         NAVIGATION BUTTONS
    ======================================= -->

    <div class="card">

        <div class="actions">

            <a
                href="order_details.php?id=<?= (int)$order['id'] ?>"
                class="btn btn-gray"
            >
                View Order Details
            </a>

            <a
                href="orders.php"
                class="btn btn-green"
            >
                All Orders
            </a>

        </div>

    </div>

</div>

</body>
</html>