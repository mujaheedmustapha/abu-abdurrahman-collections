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
// DASHBOARD STATISTICS
// ==========================================

// Total Products
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$total_products = (int)$stmt->fetchColumn();


// Total Customers
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'customer'
");
$total_customers = (int)$stmt->fetchColumn();


// Total Website Orders
$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$total_orders = (int)$stmt->fetchColumn();


// Pending Orders
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE order_status = 'pending'
");
$pending_orders = (int)$stmt->fetchColumn();


// Processing Orders
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE order_status = 'processing'
");
$processing_orders = (int)$stmt->fetchColumn();


// Delivered Orders
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE order_status = 'delivered'
");
$delivered_orders = (int)$stmt->fetchColumn();


// Pending Reviews
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM reviews
    WHERE status = 'pending'
");
$pending_reviews = (int)$stmt->fetchColumn();


// Total Reviews
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM reviews
");
$total_reviews = (int)$stmt->fetchColumn();


// ==========================================
// BUSINESS OVERVIEW
// ==========================================


// 1. WEBSITE REVENUE
$stmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE payment_status = 'paid'
");

$website_revenue = (float)$stmt->fetchColumn();


// 2. PHYSICAL STORE REVENUE
$stmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM store_sales
");

$physical_store_revenue = (float)$stmt->fetchColumn();


// 3. COMBINED REVENUE
$combined_revenue = $website_revenue + $physical_store_revenue;


// 4. WEBSITE PROFIT
// Discount is deducted from the gross profit.

$stmt = $pdo->query("
    SELECT
        COALESCE(
            SUM(
                (oi.unit_price - oi.unit_cost) * oi.quantity
            ),
            0
        )
    FROM order_items oi
    INNER JOIN orders o
        ON o.id = oi.order_id
    WHERE o.payment_status = 'paid'
");

$website_gross_profit = (float)$stmt->fetchColumn();


// Total discounts on paid website orders
$stmt = $pdo->query("
    SELECT COALESCE(SUM(discount_amount), 0)
    FROM orders
    WHERE payment_status = 'paid'
");

$website_discounts = (float)$stmt->fetchColumn();

$website_profit = $website_gross_profit - $website_discounts;


// 5. PHYSICAL STORE PROFIT
$stmt = $pdo->query("
    SELECT COALESCE(SUM(total_profit), 0)
    FROM store_sales
");

$physical_store_profit = (float)$stmt->fetchColumn();


// 6. TOTAL BUSINESS PROFIT
$total_business_profit = $website_profit + $physical_store_profit;


// 7. TOTAL POS TRANSACTIONS
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM store_sales
");

$total_pos_transactions = (int)$stmt->fetchColumn();


// 8. TOTAL BUSINESS TRANSACTIONS
$total_business_transactions = $total_orders + $total_pos_transactions;


// ==========================================
// BEST-SELLING PRODUCTS
// ==========================================

$stmt = $pdo->query("

    SELECT
        sales.product_id,
        COALESCE(p.product_name, 'Product Unavailable') AS product_name,
        SUM(sales.quantity) AS total_quantity,
        SUM(sales.revenue) AS total_revenue

    FROM (

        SELECT
            oi.product_id,
            oi.quantity,
            (oi.unit_price * oi.quantity) AS revenue

        FROM order_items oi

        INNER JOIN orders o
            ON o.id = oi.order_id

        WHERE o.payment_status = 'paid'


        UNION ALL


        SELECT
            ssi.product_id,
            ssi.quantity,
            ssi.subtotal AS revenue

        FROM store_sale_items ssi

        INNER JOIN store_sales ss
            ON ss.id = ssi.sale_id

    ) AS sales

    LEFT JOIN products p
        ON p.id = sales.product_id

    GROUP BY
        sales.product_id,
        p.product_name

    ORDER BY total_quantity DESC

    LIMIT 5

");

$best_selling_products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// RECENT ORDERS
// ==========================================

$stmt = $pdo->query("
    SELECT
        id,
        order_number,
        recipient_name,
        total_amount,
        order_status,
        payment_status,
        created_at
    FROM orders
    ORDER BY created_at DESC
    LIMIT 5
");

$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// ADMIN INFORMATION
// ==========================================

$adminName = $_SESSION["admin_name"] ?? "Administrator";
$adminRole = $_SESSION["admin_role"] ?? "Admin";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | ABU-ABDURRAHMAN COLLECTIONS</title>

<style>

/* GENERAL */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f4f7f5;
    color: #263238;
}

a {
    text-decoration: none;
}


/* LAYOUT */

.dashboard {
    display: flex;
    min-height: 100vh;
}


/* SIDEBAR */

.sidebar {
    width: 250px;
    background: #104d2d;
    color: white;
    padding: 25px 16px;
    flex-shrink: 0;
}

.brand {
    padding: 5px 10px 25px;
    border-bottom: 1px solid rgba(255,255,255,0.15);
    margin-bottom: 25px;
}

.brand h2 {
    font-size: 19px;
    line-height: 1.5;
}

.brand p {
    font-size: 11px;
    color: #c9e5d3;
    margin-top: 5px;
    letter-spacing: 1px;
}

.nav-title {
    font-size: 11px;
    color: #a9cbb7;
    text-transform: uppercase;
    margin: 20px 10px 10px;
    letter-spacing: 1px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #e5f3e9;
    padding: 13px 12px;
    border-radius: 7px;
    font-size: 14px;
    margin-bottom: 5px;
    transition: 0.3s;
}

.nav-link:hover,
.nav-link.active {
    background: #198754;
    color: white;
}

.nav-icon {
    width: 22px;
    text-align: center;
    font-size: 17px;
}


/* MAIN CONTENT */

.main-content {
    flex: 1;
    min-width: 0;
}


/* TOPBAR */

.topbar {
    background: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e8eeea;
    gap: 15px;
}

.topbar h2 {
    font-size: 21px;
    color: #183b29;
}

.admin-profile {
    text-align: right;
}

.admin-profile strong {
    display: block;
    font-size: 14px;
}

.admin-profile span {
    font-size: 12px;
    color: #777;
}


/* CONTENT AREA */

.content {
    padding: 30px;
    max-width: 1600px;
    margin: auto;
}

.welcome-section {
    margin-bottom: 28px;
}

.welcome-section h2 {
    font-size: 24px;
    color: #183b29;
    margin-bottom: 8px;
}

.welcome-section p {
    color: #777;
    font-size: 14px;
}


/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    border: 1px solid #edf1ee;
    position: relative;
    overflow: hidden;
}

.stat-card::after {
    content: "";
    position: absolute;
    width: 5px;
    height: 100%;
    top: 0;
    left: 0;
    background: #198754;
}

.stat-card.orange::after {
    background: #fd7e14;
}

.stat-card.blue::after {
    background: #0d6efd;
}

.stat-card.purple::after {
    background: #7952b3;
}

.stat-card.red::after {
    background: #dc3545;
}

.stat-card h3 {
    color: #777;
    font-size: 13px;
    font-weight: normal;
    margin-bottom: 15px;
}

.stat-card .number {
    font-size: 27px;
    font-weight: bold;
    color: #183b29;
    word-break: break-word;
}

.stat-card .description {
    font-size: 11px;
    color: #999;
    margin-top: 9px;
}


/* REVENUE CARD */

.revenue-card {
    background: linear-gradient(120deg, #126b3a, #198754);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    box-shadow: 0 5px 15px rgba(18,107,58,0.15);
}

.revenue-card h3 {
    font-size: 14px;
    font-weight: normal;
    margin-bottom: 12px;
    color: #e1f2e7;
}

.revenue-card .amount {
    font-size: 30px;
    font-weight: bold;
}

.revenue-card p {
    font-size: 12px;
    margin-top: 9px;
    color: #d6eadc;
}

.revenue-icon {
    font-size: 42px;
    opacity: 0.8;
}


/* BUSINESS OVERVIEW */

.business-heading {
    margin: 30px 0 17px;
}

.business-heading h3 {
    font-size: 19px;
    color: #183b29;
}

.business-heading p {
    font-size: 12px;
    color: #888;
    margin-top: 6px;
}

.business-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 25px;
}

.business-card {
    background: white;
    border: 1px solid #edf1ee;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    position: relative;
    overflow: hidden;
}

.business-card h4 {
    font-size: 13px;
    font-weight: normal;
    color: #777;
    margin-bottom: 13px;
}

.business-card .business-number {
    font-size: 23px;
    font-weight: bold;
    color: #183b29;
    overflow-wrap: anywhere;
}

.business-card p {
    font-size: 11px;
    color: #999;
    margin-top: 9px;
}

.business-card .business-icon {
    position: absolute;
    right: 18px;
    top: 17px;
    font-size: 25px;
    opacity: 0.55;
}

.business-card.website {
    border-left: 5px solid #0d6efd;
}

.business-card.physical {
    border-left: 5px solid #fd7e14;
}

.business-card.combined {
    border-left: 5px solid #198754;
}

.business-card.profit {
    border-left: 5px solid #7952b3;
}

.business-card.transactions {
    border-left: 5px solid #17a2b8;
}

.business-card.pos {
    border-left: 5px solid #dc3545;
}


/* SECTION HEADING */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
    gap: 10px;
}

.section-heading h3 {
    font-size: 18px;
    color: #183b29;
}


/* QUICK ACTIONS */

.quick-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 30px;
}

.action-card {
    background: white;
    border: 1px solid #edf1ee;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    color: #333;
    transition: 0.3s;
}

.action-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.07);
    border-color: #198754;
}

.action-icon {
    font-size: 27px;
    margin-bottom: 12px;
}

.action-card h4 {
    font-size: 14px;
    color: #126b3a;
    margin-bottom: 7px;
}

.action-card p {
    font-size: 11px;
    color: #888;
}


/* REVIEW QUICK ACTION */

.review-action {
    border-color: #f0dca7;
    position: relative;
}

.review-count {
    display: inline-block;
    background: #dc3545;
    color: white;
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    margin-top: 10px;
}


/* POS QUICK ACTION */

.pos-action {
    border-color: #b9dfc8;
    background: #fafffb;
}

.pos-history-action {
    border-color: #c8d9f5;
    background: #fbfcff;
}


/* TABLE SECTIONS */

.orders-section {
    background: white;
    padding: 22px;
    border-radius: 12px;
    border: 1px solid #edf1ee;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    margin-bottom: 25px;
}

.view-all {
    background: #e5f3e9;
    color: #126b3a;
    padding: 9px 13px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: bold;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #f5f8f6;
    color: #666;
    font-size: 12px;
    text-align: left;
    padding: 14px 12px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf1ee;
    font-size: 12px;
}

tr:last-child td {
    border-bottom: none;
}


/* STATUS */

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
    text-transform: capitalize;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-confirmed,
.status-paid,
.status-delivered {
    background: #d1e7dd;
    color: #0f5132;
}

.status-processing {
    background: #cfe2ff;
    color: #084298;
}

.status-shipped {
    background: #e2d9f3;
    color: #59359a;
}

.status-cancelled,
.status-failed {
    background: #f8d7da;
    color: #842029;
}

.status-refunded {
    background: #e9ecef;
    color: #495057;
}

.view-order {
    color: #198754;
    font-weight: bold;
}

.empty-state {
    text-align: center;
    padding: 35px;
    color: #888;
}


/* BEST SELLING PRODUCTS */

.best-product-name {
    font-weight: bold;
    color: #183b29;
}

.product-units {
    display: inline-block;
    background: #e5f3e9;
    color: #126b3a;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}


/* FOOTER */

footer {
    padding: 20px 30px;
    text-align: center;
    color: #999;
    font-size: 12px;
}


/* RESPONSIVE */

@media(max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }

    .business-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 750px) {

    .dashboard {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 15px;
    }

    .brand {
        padding-bottom: 12px;
        margin-bottom: 12px;
    }

    .sidebar nav {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 5px;
    }

    .nav-title {
        grid-column: 1 / -1;
        margin-top: 12px;
    }

    .nav-link {
        margin: 0;
        font-size: 12px;
        padding: 11px 8px;
    }

    .topbar {
        padding: 17px;
    }

    .topbar h2 {
        font-size: 17px;
    }

    .content {
        padding: 18px;
    }

}

@media(max-width: 480px) {

    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 16px 12px;
    }

    .stat-card .number {
        font-size: 21px;
    }

    .stat-card h3 {
        font-size: 11px;
    }

    .quick-actions {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .action-card {
        padding: 15px 8px;
    }

    .revenue-card {
        padding: 19px;
    }

    .revenue-card .amount {
        font-size: 22px;
    }

    .revenue-icon {
        font-size: 30px;
    }

    .welcome-section h2 {
        font-size: 20px;
    }

    .business-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .business-card {
        padding: 16px 12px;
    }

    .business-card .business-number {
        font-size: 17px;
    }

    .business-card h4 {
        font-size: 11px;
    }

}

</style>

</head>


<body>

<div class="dashboard">


    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="brand">

            <h2>ABU-ABDURRAHMAN</h2>

            <p>COLLECTIONS</p>

        </div>


        <nav>

            <p class="nav-title">Main Menu</p>

            <a href="dashboard.php" class="nav-link active">
                <span class="nav-icon">⌂</span>
                Dashboard
            </a>


            <p class="nav-title">Store Management</p>

            <a href="products.php" class="nav-link">
                <span class="nav-icon">▣</span>
                Products
            </a>

            <a href="add_product.php" class="nav-link">
                <span class="nav-icon">＋</span>
                Add New Product
            </a>

            <a href="inventory.php" class="nav-link">
                <span class="nav-icon">▤</span>
                Inventory
            </a>

            <a href="reviews.php" class="nav-link">
                <span class="nav-icon">⭐</span>
                Manage Reviews

                <?php if ($pending_reviews > 0): ?>

                    <span style="
                        background:#dc3545;
                        color:white;
                        padding:3px 7px;
                        border-radius:20px;
                        font-size:10px;
                        margin-left:auto;
                    ">
                        <?= number_format($pending_reviews) ?>
                    </span>

                <?php endif; ?>

            </a>


            <p class="nav-title">Sales & Orders</p>

            <a href="orders.php" class="nav-link">
                <span class="nav-icon">🛒</span>
                Manage Orders
            </a>

            <a href="sales_report.php" class="nav-link">
                <span class="nav-icon">▥</span>
                Sales Report
            </a>

            <a href="pos.php" class="nav-link">
                <span class="nav-icon">🧾</span>
                Physical Store POS
            </a>

            <a href="pos_sales.php" class="nav-link">
                <span class="nav-icon">▤</span>
                POS Sales History
            </a>

        </nav>

    </aside>



    <!-- MAIN CONTENT -->

    <main class="main-content">


        <!-- TOPBAR -->

        <div class="topbar">

            <h2>Admin Dashboard</h2>

            <div class="admin-profile">

                <strong><?= e($adminName) ?></strong>

                <span><?= e(ucfirst($adminRole)) ?></span>

            </div>

        </div>



        <div class="content">


            <!-- WELCOME -->

            <div class="welcome-section">

                <h2>Welcome back, <?= e($adminName) ?>!</h2>

                <p>
                    Here's an overview of your store's performance.
                </p>

            </div>



            <!-- STATISTICS -->

            <div class="stats-grid">


                <div class="stat-card">

                    <h3>Total Products</h3>

                    <div class="number">
                        <?= number_format($total_products) ?>
                    </div>

                    <div class="description">
                        Products available in your store
                    </div>

                </div>



                <div class="stat-card blue">

                    <h3>Total Customers</h3>

                    <div class="number">
                        <?= number_format($total_customers) ?>
                    </div>

                    <div class="description">
                        Registered customers
                    </div>

                </div>



                <div class="stat-card purple">

                    <h3>Total Orders</h3>

                    <div class="number">
                        <?= number_format($total_orders) ?>
                    </div>

                    <div class="description">
                        All website orders received
                    </div>

                </div>



                <div class="stat-card orange">

                    <h3>Pending Orders</h3>

                    <div class="number">
                        <?= number_format($pending_orders) ?>
                    </div>

                    <div class="description">
                        Orders waiting for approval
                    </div>

                </div>


            </div>



            <!-- BUSINESS OVERVIEW -->

            <div class="business-heading">

                <h3>Business Overview</h3>

                <p>
                    Combined performance of your online website and physical store.
                </p>

            </div>


            <div class="business-grid">


                <div class="business-card website">

                    <div class="business-icon">🌐</div>

                    <h4>Website Revenue</h4>

                    <div class="business-number">
                        <?= money($website_revenue) ?>
                    </div>

                    <p>Revenue from paid website orders</p>

                </div>



                <div class="business-card physical">

                    <div class="business-icon">🏪</div>

                    <h4>Physical Store Revenue</h4>

                    <div class="business-number">
                        <?= money($physical_store_revenue) ?>
                    </div>

                    <p>Revenue from physical shop sales</p>

                </div>



                <div class="business-card combined">

                    <div class="business-icon">💰</div>

                    <h4>Combined Revenue</h4>

                    <div class="business-number">
                        <?= money($combined_revenue) ?>
                    </div>

                    <p>Website and physical store revenue</p>

                </div>



                <div class="business-card profit">

                    <div class="business-icon">📈</div>

                    <h4>Total Business Profit</h4>

                    <div class="business-number">
                        <?= money($total_business_profit) ?>
                    </div>

                    <p>Estimated profit after website discounts</p>

                </div>



                <div class="business-card transactions">

                    <div class="business-icon">📦</div>

                    <h4>Total Business Transactions</h4>

                    <div class="business-number">
                        <?= number_format($total_business_transactions) ?>
                    </div>

                    <p>Website orders plus POS transactions</p>

                </div>



                <div class="business-card pos">

                    <div class="business-icon">🧾</div>

                    <h4>POS Transactions</h4>

                    <div class="business-number">
                        <?= number_format($total_pos_transactions) ?>
                    </div>

                    <p>Recorded physical store sales</p>

                </div>


            </div>



            <!-- QUICK ACTIONS -->

            <div class="section-heading">

                <h3>Quick Actions</h3>

            </div>


            <div class="quick-actions">


                <a href="add_product.php" class="action-card">

                    <div class="action-icon">＋</div>

                    <h4>Add Product</h4>

                    <p>Add a new product to your store</p>

                </a>



                <a href="inventory.php" class="action-card">

                    <div class="action-icon">▤</div>

                    <h4>Manage Inventory</h4>

                    <p>Monitor your available stock</p>

                </a>



                <a href="orders.php" class="action-card">

                    <div class="action-icon">🛒</div>

                    <h4>Manage Orders</h4>

                    <p>Review and approve customer orders</p>

                </a>



                <a href="sales_report.php" class="action-card">

                    <div class="action-icon">▥</div>

                    <h4>Sales Report</h4>

                    <p>View sales and payment reports</p>

                </a>


                <a href="pos.php" class="action-card pos-action">

                    <div class="action-icon">🧾</div>

                    <h4>Physical Store POS</h4>

                    <p>Record a new physical store sale</p>

                </a>


                <a href="pos_sales.php" class="action-card pos-history-action">

                    <div class="action-icon">📋</div>

                    <h4>POS Sales History</h4>

                    <p>View physical store sales and receipts</p>

                </a>


                <a href="reviews.php" class="action-card review-action">

                    <div class="action-icon">⭐</div>

                    <h4>Manage Reviews</h4>

                    <p>Review and approve customer ratings</p>

                    <?php if ($pending_reviews > 0): ?>

                        <span class="review-count">

                            <?= number_format($pending_reviews) ?> Pending

                        </span>

                    <?php else: ?>

                        <span class="review-count" style="background:#198754;">

                            No Pending Reviews

                        </span>

                    <?php endif; ?>

                </a>


            </div>



            <!-- ORDER OVERVIEW -->

            <div class="section-heading">

                <h3>Order Overview</h3>

            </div>


            <div class="stats-grid">


                <div class="stat-card blue">

                    <h3>Processing Orders</h3>

                    <div class="number">
                        <?= number_format($processing_orders) ?>
                    </div>

                    <div class="description">
                        Orders being processed
                    </div>

                </div>



                <div class="stat-card">

                    <h3>Delivered Orders</h3>

                    <div class="number">
                        <?= number_format($delivered_orders) ?>
                    </div>

                    <div class="description">
                        Successfully delivered orders
                    </div>

                </div>


                <div class="stat-card red">

                    <h3>Pending Reviews</h3>

                    <div class="number">
                        <?= number_format($pending_reviews) ?>
                    </div>

                    <div class="description">
                        Reviews waiting for approval
                    </div>

                </div>


                <div class="stat-card purple">

                    <h3>Total Reviews</h3>

                    <div class="number">
                        <?= number_format($total_reviews) ?>
                    </div>

                    <div class="description">
                        Customer reviews received
                    </div>

                </div>


            </div>



            <!-- BEST-SELLING PRODUCTS -->

            <div class="orders-section">

                <div class="section-heading">

                    <h3>Best-Selling Products</h3>

                    <a href="products.php" class="view-all">
                        View Products
                    </a>

                </div>


                <div class="table-wrapper">

                    <?php if (!empty($best_selling_products)): ?>

                        <table>

                            <thead>

                                <tr>

                                    <th>Rank</th>

                                    <th>Product Name</th>

                                    <th>Units Sold</th>

                                    <th>Sales Revenue</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php $rank = 1; ?>

                                <?php foreach ($best_selling_products as $product): ?>

                                    <tr>

                                        <td>
                                            <strong>#<?= $rank++ ?></strong>
                                        </td>

                                        <td class="best-product-name">
                                            <?= e($product['product_name']) ?>
                                        </td>

                                        <td>
                                            <span class="product-units">
                                                <?= number_format((int)$product['total_quantity']) ?> sold
                                            </span>
                                        </td>

                                        <td>
                                            <?= money($product['total_revenue']) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>


                    <?php else: ?>

                        <div class="empty-state">

                            No sales records available yet.

                        </div>

                    <?php endif; ?>

                </div>

            </div>



            <!-- RECENT ORDERS -->

            <div class="orders-section">

                <div class="section-heading">

                    <h3>Recent Orders</h3>

                    <a href="orders.php" class="view-all">
                        View All Orders
                    </a>

                </div>


                <div class="table-wrapper">

                    <?php if (!empty($recent_orders)): ?>

                        <table>

                            <thead>

                                <tr>

                                    <th>Order Number</th>

                                    <th>Customer</th>

                                    <th>Amount</th>

                                    <th>Order Status</th>

                                    <th>Payment</th>

                                    <th>Date</th>

                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($recent_orders as $order): ?>

                                    <?php

                                    $orderStatus = strtolower($order['order_status'] ?? 'pending');

                                    $paymentStatus = strtolower($order['payment_status'] ?? 'pending');

                                    ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?= e($order['order_number']) ?>
                                            </strong>
                                        </td>


                                        <td>
                                            <?= e($order['recipient_name']) ?>
                                        </td>


                                        <td>
                                            <?= money($order['total_amount']) ?>
                                        </td>


                                        <td>

                                            <span class="status status-<?= e($orderStatus) ?>">

                                                <?= e($orderStatus) ?>

                                            </span>

                                        </td>


                                        <td>

                                            <span class="status status-<?= e($paymentStatus) ?>">

                                                <?= e($paymentStatus) ?>

                                            </span>

                                        </td>


                                        <td>
                                            <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                                        </td>


                                        <td>

                                            <a
                                                href="order_details.php?id=<?= (int)$order['id'] ?>"
                                                class="view-order"
                                            >
                                                View
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>


                    <?php else: ?>

                        <div class="empty-state">

                            No orders have been received yet.

                        </div>

                    <?php endif; ?>

                </div>

            </div>


        </div>



        <!-- FOOTER -->

        <footer>

            &copy; <?= date("Y") ?> ABU-ABDURRAHMAN COLLECTIONS.

            All Rights Reserved.

        </footer>


    </main>

</div>

</body>

</html>