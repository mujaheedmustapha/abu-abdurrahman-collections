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
// ORDER STATUS OPTIONS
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
// SEARCH AND FILTERS
// ==========================================

$search = trim($_GET['search'] ?? '');

$orderStatus = trim($_GET['order_status'] ?? '');

$paymentStatus = trim($_GET['payment_status'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;

$offset = ($page - 1) * $limit;


// Validate filters

if (!in_array($orderStatus, $orderStatuses, true)) {
    $orderStatus = '';
}

if (!in_array($paymentStatus, $paymentStatuses, true)) {
    $paymentStatus = '';
}


// ==========================================
// BUILD SQL CONDITIONS
// ==========================================

$where = [];

$params = [];

if ($search !== '') {

    $where[] = "(
        order_number LIKE :search
        OR recipient_name LIKE :search
        OR recipient_phone LIKE :search
    )";

    $params[':search'] = '%' . $search . '%';
}


if ($orderStatus !== '') {

    $where[] = "order_status = :order_status";

    $params[':order_status'] = $orderStatus;
}


if ($paymentStatus !== '') {

    $where[] = "payment_status = :payment_status";

    $params[':payment_status'] = $paymentStatus;
}


$whereSQL = '';

if (!empty($where)) {

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

}


// ==========================================
// ORDER STATISTICS
// ==========================================

$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,

        COALESCE(SUM(order_status = 'pending'), 0)
        AS pending_orders,

        COALESCE(SUM(order_status = 'processing'), 0)
        AS processing_orders,

        COALESCE(SUM(order_status = 'delivered'), 0)
        AS delivered_orders,

        COALESCE(SUM(payment_status = 'paid'), 0)
        AS paid_orders

    FROM orders
");

$statistics = $stmt->fetch(PDO::FETCH_ASSOC);


// ==========================================
// COUNT FILTERED ORDERS
// ==========================================

$countSQL = "
    SELECT COUNT(*)
    FROM orders
    $whereSQL
";

$countStmt = $pdo->prepare($countSQL);

$countStmt->execute($params);

$totalFilteredOrders = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalFilteredOrders / $limit));


// ==========================================
// FETCH ORDERS
// ==========================================

$sql = "
    SELECT
        id,
        order_number,
        user_id,
        recipient_name,
        recipient_phone,
        delivery_city,
        delivery_state,
        subtotal,
        delivery_fee,
        discount_amount,
        total_amount,
        payment_method,
        payment_status,
        order_status,
        created_at

    FROM orders

    $whereSQL

    ORDER BY created_at DESC

    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);


// Bind search and filters

foreach ($params as $key => $value) {

    $stmt->bindValue($key, $value);

}


// Bind pagination

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);

$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);


$stmt->execute();

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// STATUS BADGE CLASS
// ==========================================

function orderStatusClass($status) {

    $classes = [
        'pending'    => 'pending',
        'confirmed'  => 'confirmed',
        'processing' => 'processing',
        'shipped'    => 'shipped',
        'delivered'  => 'delivered',
        'cancelled'  => 'cancelled'
    ];

    return $classes[$status] ?? 'pending';
}


function paymentStatusClass($status) {

    $classes = [
        'pending'  => 'pending',
        'paid'     => 'paid',
        'failed'   => 'failed',
        'refunded' => 'refunded'
    ];

    return $classes[$status] ?? 'pending';
}


// ==========================================
// PAGINATION URL
// ==========================================

function paginationURL($pageNumber) {

    $query = $_GET;

    $query['page'] = $pageNumber;

    return '?' . http_build_query($query);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Orders | Admin</title>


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


/* ==================================
   HEADER
================================== */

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
    font-size: 22px;
}


.header a {
    color: white;
    text-decoration: none;
    background: #198754;
    padding: 10px 16px;
    border-radius: 5px;
    font-size: 14px;
}


.header a:hover {
    background: #0f5132;
}


/* ==================================
   MAIN CONTAINER
================================== */

.container {
    max-width: 1400px;
    margin: auto;
    padding: 25px;
}


.page-title {
    margin-bottom: 20px;
}


.page-title h2 {
    color: #126b3a;
    margin-bottom: 7px;
}


.page-title p {
    color: #777;
    font-size: 14px;
}


/* ==================================
   STATISTICS CARDS
================================== */

.stats-grid {
    display: grid;

    grid-template-columns: repeat(5, 1fr);

    gap: 15px;

    margin-bottom: 25px;
}


.stat-card {
    background: white;
    padding: 20px;

    border-radius: 8px;

    box-shadow: 0 2px 8px rgba(0,0,0,0.05);

    border-left: 4px solid #198754;
}


.stat-card h4 {
    color: #777;
    font-size: 13px;
    margin-bottom: 12px;
}


.stat-card h2 {
    font-size: 27px;
    color: #126b3a;
}


.stat-card.pending-card {
    border-left-color: #ffc107;
}


.stat-card.processing-card {
    border-left-color: #0d6efd;
}


.stat-card.delivered-card {
    border-left-color: #198754;
}


.stat-card.paid-card {
    border-left-color: #20c997;
}


/* ==================================
   FILTER SECTION
================================== */

.filter-box {
    background: white;
    padding: 20px;

    border-radius: 8px;

    margin-bottom: 20px;

    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}


.filter-box h3 {
    color: #126b3a;
    margin-bottom: 15px;
}


.filter-form {
    display: grid;

    grid-template-columns: 2fr 1fr 1fr auto auto;

    gap: 10px;
}


.filter-form input,
.filter-form select {
    padding: 11px;

    border: 1px solid #ddd;

    border-radius: 5px;

    width: 100%;

    outline: none;

    background: white;
}


.filter-form input:focus,
.filter-form select:focus {
    border-color: #198754;
}


.btn {
    padding: 11px 17px;

    border: none;

    border-radius: 5px;

    cursor: pointer;

    text-decoration: none;

    text-align: center;

    font-size: 14px;
}


.btn-search {
    background: #198754;
    color: white;
}


.btn-reset {
    background: #6c757d;
    color: white;
}


/* ==================================
   ORDERS TABLE
================================== */

.table-box {
    background: white;

    border-radius: 8px;

    padding: 20px;

    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}


.table-heading {
    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 18px;

    flex-wrap: wrap;

    gap: 10px;
}


.table-heading h3 {
    color: #126b3a;
}


.table-heading span {
    color: #777;
    font-size: 13px;
}


.table-responsive {
    overflow-x: auto;
}


table {
    width: 100%;

    border-collapse: collapse;

    min-width: 1050px;
}


th {
    background: #eaf4ee;

    color: #126b3a;

    padding: 13px 10px;

    text-align: left;

    font-size: 13px;
}


td {
    padding: 13px 10px;

    border-bottom: 1px solid #eee;

    font-size: 13px;
}


tr:hover {
    background: #fafafa;
}


.order-number {
    color: #126b3a;

    font-weight: bold;
}


.customer-name {
    font-weight: bold;

    margin-bottom: 5px;
}


.customer-phone {
    color: #777;

    font-size: 12px;
}


/* ==================================
   STATUS BADGES
================================== */

.badge {
    display: inline-block;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: bold;

    text-transform: capitalize;

    white-space: nowrap;
}


.badge.pending {
    background: #fff3cd;
    color: #856404;
}


.badge.confirmed {
    background: #cfe2ff;
    color: #084298;
}


.badge.processing {
    background: #cff4fc;
    color: #055160;
}


.badge.shipped {
    background: #e2d9f3;
    color: #432874;
}


.badge.delivered {
    background: #d1e7dd;
    color: #0f5132;
}


.badge.cancelled {
    background: #f8d7da;
    color: #842029;
}


.badge.paid {
    background: #d1e7dd;
    color: #0f5132;
}


.badge.failed {
    background: #f8d7da;
    color: #842029;
}


.badge.refunded {
    background: #e2d9f3;
    color: #432874;
}


/* ==================================
   PAYMENT METHOD
================================== */

.payment-method {
    text-transform: capitalize;
    color: #555;
}


/* ==================================
   VIEW BUTTON
================================== */

.view-btn {
    display: inline-block;

    background: #126b3a;

    color: white;

    padding: 8px 13px;

    border-radius: 5px;

    text-decoration: none;

    font-size: 12px;
}


.view-btn:hover {
    background: #198754;
}


/* ==================================
   EMPTY STATE
================================== */

.empty-state {
    text-align: center;

    padding: 45px 15px;

    color: #777;
}


.empty-state h3 {
    color: #126b3a;

    margin-bottom: 10px;
}


/* ==================================
   PAGINATION
================================== */

.pagination {
    display: flex;

    justify-content: center;

    align-items: center;

    gap: 7px;

    margin-top: 25px;

    flex-wrap: wrap;
}


.pagination a,
.pagination span {
    padding: 9px 13px;

    border-radius: 5px;

    text-decoration: none;

    border: 1px solid #ddd;

    color: #126b3a;

    font-size: 13px;
}


.pagination a:hover,
.pagination .active {
    background: #126b3a;

    color: white;

    border-color: #126b3a;
}


.pagination .disabled {
    color: #aaa;

    background: #f5f5f5;
}


/* ==================================
   FOOTER
================================== */

.footer {
    text-align: center;

    padding: 25px;

    color: #888;

    font-size: 13px;
}


/* ==================================
   RESPONSIVE DESIGN
================================== */

@media(max-width: 1000px) {

    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .filter-form {
        grid-template-columns: 1fr 1fr;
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
        font-size: 18px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .stat-card {
        padding: 15px;
    }

    .stat-card h2 {
        font-size: 22px;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .table-box {
        padding: 12px;
    }

}

</style>

</head>


<body>


<!-- ==================================
     HEADER
================================== -->

<div class="header">

    <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

    <div>

        <a href="dashboard.php">
            Admin Dashboard
        </a>

    </div>

</div>



<div class="container">


    <!-- ==================================
         PAGE TITLE
    ================================== -->

    <div class="page-title">

        <h2>Order Management</h2>

        <p>
            View, search and manage all customer orders.
        </p>

    </div>



    <!-- ==================================
         STATISTICS
    ================================== -->

    <div class="stats-grid">


        <div class="stat-card">

            <h4>Total Orders</h4>

            <h2>
                <?= number_format($statistics['total_orders']) ?>
            </h2>

        </div>



        <div class="stat-card pending-card">

            <h4>Pending Orders</h4>

            <h2>
                <?= number_format($statistics['pending_orders']) ?>
            </h2>

        </div>



        <div class="stat-card processing-card">

            <h4>Processing Orders</h4>

            <h2>
                <?= number_format($statistics['processing_orders']) ?>
            </h2>

        </div>



        <div class="stat-card delivered-card">

            <h4>Delivered Orders</h4>

            <h2>
                <?= number_format($statistics['delivered_orders']) ?>
            </h2>

        </div>



        <div class="stat-card paid-card">

            <h4>Paid Orders</h4>

            <h2>
                <?= number_format($statistics['paid_orders']) ?>
            </h2>

        </div>


    </div>



    <!-- ==================================
         SEARCH AND FILTER
    ================================== -->

    <div class="filter-box">

        <h3>Search and Filter Orders</h3>


        <form method="GET" class="filter-form">


            <input
                type="text"
                name="search"
                placeholder="Search order number, customer name or phone..."
                value="<?= e($search) ?>"
            >



            <select name="order_status">

                <option value="">All Order Status</option>

                <?php foreach ($orderStatuses as $status): ?>

                    <option
                        value="<?= e($status) ?>"
                        <?= $orderStatus === $status ? 'selected' : '' ?>
                    >

                        <?= ucfirst($status) ?>

                    </option>

                <?php endforeach; ?>

            </select>



            <select name="payment_status">

                <option value="">All Payment Status</option>

                <?php foreach ($paymentStatuses as $status): ?>

                    <option
                        value="<?= e($status) ?>"
                        <?= $paymentStatus === $status ? 'selected' : '' ?>
                    >

                        <?= ucfirst($status) ?>

                    </option>

                <?php endforeach; ?>

            </select>



            <button type="submit" class="btn btn-search">
                Search
            </button>



            <a href="orders.php" class="btn btn-reset">
                Reset
            </a>


        </form>

    </div>



    <!-- ==================================
         ORDERS TABLE
    ================================== -->

    <div class="table-box">


        <div class="table-heading">

            <h3>Customer Orders</h3>

            <span>
                <?= number_format($totalFilteredOrders) ?> order(s) found
            </span>

        </div>



        <?php if (!empty($orders)): ?>


            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Order Number</th>

                            <th>Customer</th>

                            <th>Location</th>

                            <th>Total Amount</th>

                            <th>Payment Method</th>

                            <th>Payment Status</th>

                            <th>Order Status</th>

                            <th>Date</th>

                            <th>Action</th>

                        </tr>

                    </thead>



                    <tbody>


                    <?php

                    $counter = $offset + 1;

                    foreach ($orders as $order):

                    ?>


                        <tr>


                            <td>
                                <?= $counter++ ?>
                            </td>



                            <td>

                                <span class="order-number">

                                    <?= e($order['order_number']) ?>

                                </span>

                            </td>



                            <td>

                                <div class="customer-name">

                                    <?= e($order['recipient_name']) ?>

                                </div>

                                <div class="customer-phone">

                                    <?= e($order['recipient_phone']) ?>

                                </div>

                            </td>



                            <td>

                                <?= e($order['delivery_city'] ?: '-') ?>

                                <?php if (!empty($order['delivery_state'])): ?>

                                    , <?= e($order['delivery_state']) ?>

                                <?php endif; ?>

                            </td>



                            <td>

                                <strong>

                                    <?= money($order['total_amount']) ?>

                                </strong>

                            </td>



                            <td>

                                <span class="payment-method">

                                    <?= e(str_replace(
                                        '_',
                                        ' ',
                                        $order['payment_method']
                                    )) ?>

                                </span>

                            </td>



                            <td>

                                <span class="badge <?= e(paymentStatusClass($order['payment_status'])) ?>">

                                    <?= e($order['payment_status'] ?? 'pending') ?>

                                </span>

                            </td>



                            <td>

                                <span class="badge <?= e(orderStatusClass($order['order_status'])) ?>">

                                    <?= e($order['order_status'] ?? 'pending') ?>

                                </span>

                            </td>



                            <td>

                                <?= date(
                                    'd M Y',
                                    strtotime($order['created_at'])
                                ) ?>

                                <br>

                                <small style="color:#888;">

                                    <?= date(
                                        'h:i A',
                                        strtotime($order['created_at'])
                                    ) ?>

                                </small>

                            </td>



                            <td>

                                <a
                                    href="order_details.php?id=<?= (int)$order['id'] ?>"
                                    class="view-btn"
                                >

                                    View Details

                                </a>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                    </tbody>

                </table>

            </div>



            <!-- ==================================
                 PAGINATION
            ================================== -->

            <?php if ($totalPages > 1): ?>


                <div class="pagination">


                    <?php if ($page > 1): ?>

                        <a href="<?= e(paginationURL($page - 1)) ?>">
                            Previous
                        </a>

                    <?php else: ?>

                        <span class="disabled">
                            Previous
                        </span>

                    <?php endif; ?>



                    <?php

                    $startPage = max(1, $page - 2);

                    $endPage = min($totalPages, $page + 2);

                    for ($i = $startPage; $i <= $endPage; $i++):

                    ?>


                        <?php if ($i === $page): ?>

                            <span class="active">
                                <?= $i ?>
                            </span>

                        <?php else: ?>

                            <a href="<?= e(paginationURL($i)) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>


                    <?php endfor; ?>



                    <?php if ($page < $totalPages): ?>

                        <a href="<?= e(paginationURL($page + 1)) ?>">
                            Next
                        </a>

                    <?php else: ?>

                        <span class="disabled">
                            Next
                        </span>

                    <?php endif; ?>


                </div>


            <?php endif; ?>


        <?php else: ?>


            <div class="empty-state">

                <h3>No Orders Found</h3>

                <p>
                    There are no orders matching your search or filter.
                </p>

            </div>


        <?php endif; ?>


    </div>


</div>



<!-- ==================================
     FOOTER
================================== -->

<div class="footer">

    &copy; <?= date('Y') ?> ABU-ABDURRAHMAN COLLECTIONS.

    All Rights Reserved.

</div>


</body>

</html>