```php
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
// DATE PERIODS
// ==========================================

$today = date('Y-m-d');

$tomorrow = date('Y-m-d', strtotime('+1 day'));

$weekStart = date('Y-m-d', strtotime('monday this week'));

$nextWeek = date('Y-m-d', strtotime($weekStart . ' +7 days'));

$monthStart = date('Y-m-01');

$nextMonth = date('Y-m-d', strtotime($monthStart . ' +1 month'));


// ==========================================
// WEBSITE SALES SUMMARY
// ==========================================

function getWebsiteSalesSummary($pdo, $startDate, $endDate) {

    $sql = "
        SELECT

            COUNT(DISTINCT o.id) AS total_orders,

            COALESCE(
                SUM(
                    oi.subtotal -
                    CASE
                        WHEN o.subtotal > 0
                        THEN COALESCE(o.discount_amount, 0) *
                             (oi.subtotal / o.subtotal)
                        ELSE 0
                    END
                ), 0
            ) AS total_sales,

            COALESCE(
                SUM(COALESCE(oi.unit_cost, 0) * oi.quantity),
                0
            ) AS total_cost,

            COALESCE(
                SUM(
                    oi.subtotal -
                    CASE
                        WHEN o.subtotal > 0
                        THEN COALESCE(o.discount_amount, 0) *
                             (oi.subtotal / o.subtotal)
                        ELSE 0
                    END
                    -
                    (COALESCE(oi.unit_cost, 0) * oi.quantity)
                ), 0
            ) AS total_profit

        FROM orders o

        INNER JOIN order_items oi
            ON oi.order_id = o.id

        WHERE o.payment_status = 'paid'

        AND o.created_at >= ?

        AND o.created_at < ?
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// ==========================================
// PHYSICAL STORE POS SALES SUMMARY
// ==========================================

function getStoreSalesSummary($pdo, $startDate, $endDate) {

    $sql = "
        SELECT

            COUNT(*) AS total_transactions,

            COALESCE(SUM(total_amount), 0) AS total_sales,

            COALESCE(SUM(total_cost), 0) AS total_cost,

            COALESCE(SUM(total_profit), 0) AS total_profit

        FROM store_sales

        WHERE created_at >= ?

        AND created_at < ?
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// ==========================================
// COMBINED SALES SUMMARY
// ==========================================

function getCombinedSalesSummary($pdo, $startDate, $endDate) {

    $website = getWebsiteSalesSummary(
        $pdo,
        $startDate,
        $endDate
    );

    $store = getStoreSalesSummary(
        $pdo,
        $startDate,
        $endDate
    );

    $websiteSales = (float)$website['total_sales'];
    $storeSales = (float)$store['total_sales'];

    $websiteCost = (float)$website['total_cost'];
    $storeCost = (float)$store['total_cost'];

    $websiteProfit = (float)$website['total_profit'];
    $storeProfit = (float)$store['total_profit'];

    return [

        'website_orders' => (int)$website['total_orders'],

        'store_transactions' => (int)$store['total_transactions'],

        'total_transactions' =>
            (int)$website['total_orders'] +
            (int)$store['total_transactions'],

        'website_sales' => $websiteSales,

        'store_sales' => $storeSales,

        'total_sales' => $websiteSales + $storeSales,

        'website_cost' => $websiteCost,

        'store_cost' => $storeCost,

        'total_cost' => $websiteCost + $storeCost,

        'website_profit' => $websiteProfit,

        'store_profit' => $storeProfit,

        'total_profit' => $websiteProfit + $storeProfit

    ];
}


// ==========================================
// DAILY REPORT
// ==========================================

$daily = getCombinedSalesSummary(
    $pdo,
    $today,
    $tomorrow
);


// ==========================================
// WEEKLY REPORT
// ==========================================

$weekly = getCombinedSalesSummary(
    $pdo,
    $weekStart,
    $nextWeek
);


// ==========================================
// MONTHLY REPORT
// ==========================================

$monthly = getCombinedSalesSummary(
    $pdo,
    $monthStart,
    $nextMonth
);


// ==========================================
// DAILY BREAKDOWN FUNCTION
// ==========================================

function getSalesBreakdown($pdo, $startDate, $endDate) {

    // WEBSITE SALES

    $websiteSQL = "

        SELECT

            DATE(o.created_at) AS report_date,

            COUNT(DISTINCT o.id) AS total_orders,

            COALESCE(
                SUM(
                    oi.subtotal -
                    CASE
                        WHEN o.subtotal > 0
                        THEN COALESCE(o.discount_amount, 0) *
                             (oi.subtotal / o.subtotal)
                        ELSE 0
                    END
                ), 0
            ) AS total_sales,

            COALESCE(
                SUM(COALESCE(oi.unit_cost, 0) * oi.quantity),
                0
            ) AS total_cost,

            COALESCE(
                SUM(
                    oi.subtotal -
                    CASE
                        WHEN o.subtotal > 0
                        THEN COALESCE(o.discount_amount, 0) *
                             (oi.subtotal / o.subtotal)
                        ELSE 0
                    END
                    -
                    (COALESCE(oi.unit_cost, 0) * oi.quantity)
                ), 0
            ) AS total_profit

        FROM orders o

        INNER JOIN order_items oi
            ON oi.order_id = o.id

        WHERE o.payment_status = 'paid'

        AND o.created_at >= ?

        AND o.created_at < ?

        GROUP BY DATE(o.created_at)

    ";

    $stmt = $pdo->prepare($websiteSQL);

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $websiteRows = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // PHYSICAL STORE SALES

    $storeSQL = "

        SELECT

            DATE(created_at) AS report_date,

            COUNT(*) AS total_transactions,

            COALESCE(SUM(total_amount), 0) AS total_sales,

            COALESCE(SUM(total_cost), 0) AS total_cost,

            COALESCE(SUM(total_profit), 0) AS total_profit

        FROM store_sales

        WHERE created_at >= ?

        AND created_at < ?

        GROUP BY DATE(created_at)

    ";

    $stmt = $pdo->prepare($storeSQL);

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $storeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // MERGE WEBSITE AND STORE RESULTS

    $dates = [];


    foreach ($websiteRows as $row) {

        $date = $row['report_date'];

        $dates[$date] = [

            'report_date' => $date,

            'website_orders' => (int)$row['total_orders'],

            'store_transactions' => 0,

            'website_sales' => (float)$row['total_sales'],

            'store_sales' => 0,

            'website_cost' => (float)$row['total_cost'],

            'store_cost' => 0,

            'website_profit' => (float)$row['total_profit'],

            'store_profit' => 0

        ];

    }


    foreach ($storeRows as $row) {

        $date = $row['report_date'];

        if (!isset($dates[$date])) {

            $dates[$date] = [

                'report_date' => $date,

                'website_orders' => 0,

                'store_transactions' => 0,

                'website_sales' => 0,

                'store_sales' => 0,

                'website_cost' => 0,

                'store_cost' => 0,

                'website_profit' => 0,

                'store_profit' => 0

            ];

        }


        $dates[$date]['store_transactions'] =
            (int)$row['total_transactions'];

        $dates[$date]['store_sales'] =
            (float)$row['total_sales'];

        $dates[$date]['store_cost'] =
            (float)$row['total_cost'];

        $dates[$date]['store_profit'] =
            (float)$row['total_profit'];

    }


    // CALCULATE COMBINED TOTALS FOR EACH DATE

    foreach ($dates as &$row) {

        $row['total_transactions'] =
            $row['website_orders'] +
            $row['store_transactions'];

        $row['total_sales'] =
            $row['website_sales'] +
            $row['store_sales'];

        $row['total_cost'] =
            $row['website_cost'] +
            $row['store_cost'];

        $row['total_profit'] =
            $row['website_profit'] +
            $row['store_profit'];

    }

    unset($row);


    // NEWEST DATE FIRST

    krsort($dates);

    return array_values($dates);

}


// ==========================================
// WEEKLY DAILY BREAKDOWN
// ==========================================

$weeklyDetails = getSalesBreakdown(
    $pdo,
    $weekStart,
    $nextWeek
);


// ==========================================
// MONTHLY DAILY BREAKDOWN
// ==========================================

$monthlyDetails = getSalesBreakdown(
    $pdo,
    $monthStart,
    $nextMonth
);


// ==========================================
// TOTAL PROFIT MARGIN
// ==========================================

$profitMargin = 0;

if ((float)$monthly['total_sales'] > 0) {

    $profitMargin =
        ($monthly['total_profit'] / $monthly['total_sales']) * 100;

}


// ==========================================
// ADMIN INFORMATION
// ==========================================

$adminName = $_SESSION['admin_name'] ?? 'Admin';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales Report | ABU-ABDURRAHMAN COLLECTIONS</title>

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

.container {
    max-width: 1500px;
    margin: auto;
    padding: 25px;
}


/* HEADER */

.header {
    background: linear-gradient(120deg, #104d2d, #198754);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.header h2 {
    font-size: 24px;
    margin-bottom: 8px;
}

.header p {
    font-size: 13px;
    color: #d9efe1;
    margin-top: 5px;
}


/* NAVIGATION */

.navigation {
    margin-bottom: 25px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 11px 17px;
    border-radius: 6px;
    text-decoration: none;
    color: white;
    font-size: 13px;
    font-weight: bold;
    border: none;
    cursor: pointer;
}

.btn-green {
    background: #198754;
}

.btn-dark {
    background: #343a40;
}

.btn-blue {
    background: #0d6efd;
}


/* REPORT SECTION */

.report-section {
    background: white;
    padding: 23px;
    border-radius: 12px;
    margin-bottom: 28px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.section-title {
    margin-bottom: 20px;
}

.section-title h3 {
    color: #126b3a;
    font-size: 19px;
    margin-bottom: 6px;
}

.section-title p {
    color: #888;
    font-size: 12px;
}


/* SUMMARY CARDS */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.summary-card {
    padding: 20px;
    border-radius: 9px;
    background: #f7faf8;
    border-left: 4px solid #198754;
}

.summary-card.sales {
    border-color: #0d6efd;
}

.summary-card.cost {
    border-color: #fd7e14;
}

.summary-card.profit {
    border-color: #198754;
}

.summary-card.orders {
    border-color: #7952b3;
}

.summary-card.website {
    border-color: #0d6efd;
}

.summary-card.store {
    border-color: #20a39e;
}

.summary-card.combined {
    border-color: #198754;
}

.summary-card h4 {
    font-size: 12px;
    color: #777;
    margin-bottom: 12px;
}

.summary-card .amount {
    font-size: 21px;
    font-weight: bold;
    color: #183b29;
    word-break: break-word;
}

.summary-card .small {
    color: #999;
    font-size: 11px;
    margin-top: 8px;
}


/* PROFIT MARGIN */

.margin-box {
    margin-top: 18px;
    background: #e5f3e9;
    padding: 15px;
    border-radius: 7px;
    color: #126b3a;
    font-size: 14px;
}


/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

th {
    background: #126b3a;
    color: white;
    padding: 14px;
    font-size: 12px;
    text-align: left;
    white-space: nowrap;
}

td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
    white-space: nowrap;
}

tr:hover {
    background: #f7faf8;
}

.profit-text {
    color: #198754;
    font-weight: bold;
}

.website-text {
    color: #0d6efd;
    font-weight: bold;
}

.store-text {
    color: #15928d;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #888;
}


/* REPORT LEGEND */

.report-legend {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 18px;
    font-size: 12px;
    color: #666;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
}

.legend-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}

.legend-website {
    background: #0d6efd;
}

.legend-store {
    background: #20a39e;
}

.legend-total {
    background: #198754;
}


/* FOOTER */

footer {
    text-align: center;
    padding: 20px;
    color: #999;
    font-size: 12px;
}


/* RESPONSIVE */

@media(max-width: 1000px) {

    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 550px) {

    .container {
        padding: 13px;
    }

    .header {
        padding: 20px;
    }

    .header h2 {
        font-size: 19px;
    }

    .summary-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .summary-card {
        padding: 14px 10px;
    }

    .summary-card .amount {
        font-size: 16px;
    }

    .report-section {
        padding: 15px;
    }

    .navigation {
        flex-direction: column;
    }

    .navigation .btn {
        text-align: center;
    }

}


/* PRINT */

@media print {

    body {
        background: white;
    }

    .navigation {
        display: none;
    }

    .container {
        padding: 0;
        max-width: 100%;
    }

    .report-section {
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
    }

    footer {
        display: none;
    }

}

</style>

</head>

<body>

<div class="container">


    <!-- HEADER -->

    <div class="header">

        <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

        <p>Complete Business Sales, Cost and Profit Report</p>

        <p>
            Welcome, <?= e($adminName) ?>
        </p>

    </div>


    <!-- NAVIGATION -->

    <div class="navigation">

        <a href="dashboard.php" class="btn btn-dark">
            Back to Dashboard
        </a>

        <a href="orders.php" class="btn btn-green">
            Manage Orders
        </a>

        <a href="pos_sales.php" class="btn btn-green">
            POS Sales History
        </a>

        <button onclick="window.print()" class="btn btn-blue">
            Print Report
        </button>

    </div>


    <!-- ======================================
         DAILY REPORT
    ======================================= -->

    <div class="report-section">

        <div class="section-title">

            <h3>Daily Sales Report</h3>

            <p>
                Today's Report:
                <?= date('d M Y') ?>
            </p>

        </div>


        <div class="summary-grid">

            <div class="summary-card website">

                <h4>Website Sales</h4>

                <div class="amount">
                    <?= money($daily['website_sales']) ?>
                </div>

                <div class="small">
                    <?= number_format($daily['website_orders']) ?>
                    paid orders
                </div>

            </div>


            <div class="summary-card store">

                <h4>Physical Store Sales</h4>

                <div class="amount">
                    <?= money($daily['store_sales']) ?>
                </div>

                <div class="small">
                    <?= number_format($daily['store_transactions']) ?>
                    POS transactions
                </div>

            </div>


            <div class="summary-card combined">

                <h4>Combined Total Sales</h4>

                <div class="amount">
                    <?= money($daily['total_sales']) ?>
                </div>

                <div class="small">
                    Website + Physical Store
                </div>

            </div>


            <div class="summary-card cost">

                <h4>Total Cost</h4>

                <div class="amount">
                    <?= money($daily['total_cost']) ?>
                </div>

                <div class="small">
                    Cost of all products sold
                </div>

            </div>


            <div class="summary-card profit">

                <h4>Total Profit</h4>

                <div class="amount">
                    <?= money($daily['total_profit']) ?>
                </div>

                <div class="small">
                    Combined business profit
                </div>

            </div>


            <div class="summary-card orders">

                <h4>Total Transactions</h4>

                <div class="amount">
                    <?= number_format($daily['total_transactions']) ?>
                </div>

                <div class="small">
                    Website orders + POS sales
                </div>

            </div>

        </div>

    </div>


    <!-- ======================================
         WEEKLY REPORT
    ======================================= -->

    <div class="report-section">

        <div class="section-title">

            <h3>Weekly Sales Report</h3>

            <p>
                From <?= date('d M Y', strtotime($weekStart)) ?>
                to
                <?= date('d M Y', strtotime($nextWeek . ' -1 day')) ?>
            </p>

        </div>


        <div class="summary-grid">

            <div class="summary-card website">

                <h4>Website Sales</h4>

                <div class="amount">
                    <?= money($weekly['website_sales']) ?>
                </div>

                <div class="small">
                    <?= number_format($weekly['website_orders']) ?>
                    paid orders
                </div>

            </div>


            <div class="summary-card store">

                <h4>Physical Store Sales</h4>

                <div class="amount">
                    <?= money($weekly['store_sales']) ?>
                </div>

                <div class="small">
                    <?= number_format($weekly['store_transactions']) ?>
                    POS transactions
                </div>

            </div>


            <div class="summary-card combined">

                <h4>Combined Total Sales</h4>

                <div class="amount">
                    <?= money($weekly['total_sales']) ?>
                </div>

            </div>


            <div class="summary-card cost">

                <h4>Total Cost</h4>

                <div class="amount">
                    <?= money($weekly['total_cost']) ?>
                </div>

            </div>


            <div class="summary-card profit">

                <h4>Total Profit</h4>

                <div class="amount">
                    <?= money($weekly['total_profit']) ?>
                </div>

            </div>


            <div class="summary-card orders">

                <h4>Total Transactions</h4>

                <div class="amount">
                    <?= number_format($weekly['total_transactions']) ?>
                </div>

            </div>

        </div>


        <br>

        <div class="section-title">
            <h3>Daily Breakdown of This Week</h3>
        </div>


        <div class="report-legend">

            <span class="legend-item">
                <span class="legend-dot legend-website"></span>
                Website
            </span>

            <span class="legend-item">
                <span class="legend-dot legend-store"></span>
                Physical Store
            </span>

            <span class="legend-item">
                <span class="legend-dot legend-total"></span>
                Combined Total
            </span>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Date</th>
                        <th>Website Orders</th>
                        <th>POS Sales</th>
                        <th>Website Selling</th>
                        <th>Physical Store Selling</th>
                        <th>Combined Selling</th>
                        <th>Total Cost</th>
                        <th>Total Profit</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (!empty($weeklyDetails)): ?>

                        <?php foreach ($weeklyDetails as $row): ?>

                            <tr>

                                <td>
                                    <?= date('d M Y', strtotime($row['report_date'])) ?>
                                </td>

                                <td>
                                    <?= number_format($row['website_orders']) ?>
                                </td>

                                <td>
                                    <?= number_format($row['store_transactions']) ?>
                                </td>

                                <td class="website-text">
                                    <?= money($row['website_sales']) ?>
                                </td>

                                <td class="store-text">
                                    <?= money($row['store_sales']) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= money($row['total_sales']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= money($row['total_cost']) ?>
                                </td>

                                <td class="profit-text">
                                    <?= money($row['total_profit']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                No sales recorded this week.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- ======================================
         MONTHLY REPORT
    ======================================= -->

    <div class="report-section">

        <div class="section-title">

            <h3>Monthly Sales Report</h3>

            <p>
                <?= date('F Y') ?>
            </p>

        </div>


        <div class="summary-grid">

            <div class="summary-card website">

                <h4>Website Sales</h4>

                <div class="amount">
                    <?= money($monthly['website_sales']) ?>
                </div>

                <div class="small">
                    <?= number_format($monthly['website_orders']) ?>
                    paid orders
                </div>

            </div>


            <div class="summary-card store">

                <h4>Physical Store Sales</h4>

                <div class="amount">
                    <?= money($monthly['store_sales']) ?>
                </div>

                <div class="small">
                    <?= number_format($monthly['store_transactions']) ?>
                    POS transactions
                </div>

            </div>


            <div class="summary-card combined">

                <h4>Combined Total Sales</h4>

                <div class="amount">
                    <?= money($monthly['total_sales']) ?>
                </div>

            </div>


            <div class="summary-card cost">

                <h4>Total Cost</h4>

                <div class="amount">
                    <?= money($monthly['total_cost']) ?>
                </div>

            </div>


            <div class="summary-card profit">

                <h4>Total Profit</h4>

                <div class="amount">
                    <?= money($monthly['total_profit']) ?>
                </div>

            </div>


            <div class="summary-card orders">

                <h4>Total Transactions</h4>

                <div class="amount">
                    <?= number_format($monthly['total_transactions']) ?>
                </div>

            </div>

        </div>


        <div class="margin-box">

            Monthly Combined Profit Margin:

            <strong>
                <?= number_format($profitMargin, 2) ?>%
            </strong>

        </div>


        <br>

        <div class="section-title">

            <h3>Daily Breakdown of This Month</h3>

        </div>


        <div class="report-legend">

            <span class="legend-item">
                <span class="legend-dot legend-website"></span>
                Website
            </span>

            <span class="legend-item">
                <span class="legend-dot legend-store"></span>
                Physical Store
            </span>

            <span class="legend-item">
                <span class="legend-dot legend-total"></span>
                Combined Total
            </span>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Date</th>
                        <th>Website Orders</th>
                        <th>POS Sales</th>
                        <th>Website Selling</th>
                        <th>Physical Store Selling</th>
                        <th>Combined Selling</th>
                        <th>Total Cost</th>
                        <th>Total Profit</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (!empty($monthlyDetails)): ?>

                        <?php foreach ($monthlyDetails as $row): ?>

                            <tr>

                                <td>
                                    <?= date('d M Y', strtotime($row['report_date'])) ?>
                                </td>

                                <td>
                                    <?= number_format($row['website_orders']) ?>
                                </td>

                                <td>
                                    <?= number_format($row['store_transactions']) ?>
                                </td>

                                <td class="website-text">
                                    <?= money($row['website_sales']) ?>
                                </td>

                                <td class="store-text">
                                    <?= money($row['store_sales']) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= money($row['total_sales']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= money($row['total_cost']) ?>
                                </td>

                                <td class="profit-text">
                                    <?= money($row['total_profit']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                No sales recorded this month.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- FOOTER -->

    <footer>

        &copy; <?= date('Y') ?>
        ABU-ABDURRAHMAN COLLECTIONS.
        All Rights Reserved.

    </footer>


</div>

</body>

</html>
