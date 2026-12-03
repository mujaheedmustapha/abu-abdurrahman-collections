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
// SEARCH AND FILTER
// ==========================================

$search = trim($_GET['search'] ?? '');

$paymentMethod = trim($_GET['payment_method'] ?? '');

$startDate = trim($_GET['start_date'] ?? '');

$endDate = trim($_GET['end_date'] ?? '');

$allowedMethods = [
    'cash',
    'bank_transfer',
    'pos'
];

if (!in_array($paymentMethod, $allowedMethods, true)) {
    $paymentMethod = '';
}


// Validate dates

if (
    $startDate !== '' &&
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
) {
    $startDate = '';
}

if (
    $endDate !== '' &&
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
) {
    $endDate = '';
}

if (
    $startDate !== '' &&
    $endDate !== '' &&
    $startDate > $endDate
) {
    $endDate = '';
}


// ==========================================
// PAGINATION
// ==========================================

$perPage = 20;

$page = max(1, (int)($_GET['page'] ?? 1));

$offset = ($page - 1) * $perPage;


// ==========================================
// BUILD SQL CONDITIONS
// ==========================================

$where = [];

$params = [];

if ($search !== '') {

    $where[] = "sale_number LIKE ?";

    $params[] = '%' . $search . '%';

}

if ($paymentMethod !== '') {

    $where[] = "payment_method = ?";

    $params[] = $paymentMethod;

}

if ($startDate !== '') {

    $where[] = "created_at >= ?";

    $params[] = $startDate . ' 00:00:00';

}

if ($endDate !== '') {

    $endDateExclusive = date(
        'Y-m-d',
        strtotime($endDate . ' +1 day')
    );

    $where[] = "created_at < ?";

    $params[] = $endDateExclusive . ' 00:00:00';

}

$whereSQL = '';

if (!empty($where)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}


// ==========================================
// TOTAL RECORDS
// ==========================================

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM store_sales
    $whereSQL
");

$countStmt->execute($params);

$totalRecords = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}


// ==========================================
// FETCH SALES
// ==========================================

$salesStmt = $pdo->prepare("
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
    $whereSQL
    ORDER BY created_at DESC
    LIMIT $perPage OFFSET $offset
");

$salesStmt->execute($params);

$sales = $salesStmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// SUMMARY STATISTICS
// ==========================================

$summaryStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_sales,
        COALESCE(SUM(total_amount), 0) AS total_revenue,
        COALESCE(SUM(total_cost), 0) AS total_cost,
        COALESCE(SUM(total_profit), 0) AS total_profit
    FROM store_sales
    $whereSQL
");

$summaryStmt->execute($params);

$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);


// ==========================================
// FLASH MESSAGES
// ==========================================

$successMessage = $_SESSION['pos_success'] ?? '';

$errorMessage = $_SESSION['pos_error'] ?? '';

unset($_SESSION['pos_success'], $_SESSION['pos_error']);


// ==========================================
// PAYMENT METHOD LABELS
// ==========================================

$paymentLabels = [
    'cash' => 'Cash',
    'bank_transfer' => 'Bank Transfer',
    'pos' => 'POS Terminal'
];


// ==========================================
// FILTER URL HELPER
// ==========================================

function pageUrl($pageNumber) {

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

<title>POS Sales History | ABU-ABDURRAHMAN COLLECTIONS</title>

<style>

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

.topbar {
    background: #104d2d;
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.topbar h2 {
    font-size: 19px;
}

.topbar a {
    color: white;
    background: #198754;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 13px;
}

.container {
    max-width: 1400px;
    margin: auto;
    padding: 25px;
}

.heading {
    margin-bottom: 22px;
}

.heading h2 {
    color: #104d2d;
    margin-bottom: 7px;
}

.heading p {
    color: #777;
    font-size: 13px;
}

.alert {
    padding: 13px 16px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
}

.alert-success {
    background: #d1e7dd;
    color: #0f5132;
}

.alert-error {
    background: #f8d7da;
    color: #842029;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 22px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid #edf1ee;
    box-shadow: 0 3px 10px rgba(0,0,0,0.03);
}

.stat-card h3 {
    color: #777;
    font-size: 12px;
    font-weight: normal;
    margin-bottom: 12px;
}

.stat-card strong {
    color: #104d2d;
    font-size: 21px;
}

.filters {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border: 1px solid #edf1ee;
}

.filters form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto auto;
    gap: 12px;
    align-items: end;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 7px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 11px;
    border: 1px solid #dce5df;
    border-radius: 6px;
    font-size: 13px;
}

.btn {
    padding: 12px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
    text-align: center;
}

.btn-search {
    background: #198754;
    color: white;
}

.btn-reset {
    background: #e9ecef;
    color: #333;
}

.table-card {
    background: white;
    border-radius: 10px;
    border: 1px solid #edf1ee;
    padding: 20px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.03);
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    gap: 10px;
}

.table-heading h3 {
    color: #104d2d;
    font-size: 17px;
}

.table-heading span {
    color: #777;
    font-size: 12px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #f4f8f5;
    color: #555;
    font-size: 11px;
    text-align: left;
    padding: 14px 12px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf1ee;
    font-size: 12px;
}

.sale-number {
    color: #126b3a;
    font-weight: bold;
}

.profit {
    color: #198754;
    font-weight: bold;
}

.payment-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #e5f3e9;
    color: #126b3a;
    font-size: 10px;
    font-weight: bold;
}

.receipt-link {
    display: inline-block;
    background: #104d2d;
    color: white;
    padding: 8px 12px;
    border-radius: 5px;
    font-size: 11px;
}

.empty-state {
    text-align: center;
    padding: 40px 15px;
    color: #888;
    font-size: 14px;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 7px;
    margin-top: 22px;
    flex-wrap: wrap;
}

.pagination a,
.pagination span {
    padding: 9px 13px;
    border-radius: 5px;
    background: #e9f1ec;
    color: #126b3a;
    font-size: 12px;
}

.pagination .current {
    background: #198754;
    color: white;
}

@media(max-width: 1000px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .filters form {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 600px) {

    .container {
        padding: 15px;
    }

    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .stat-card {
        padding: 14px;
    }

    .stat-card strong {
        font-size: 16px;
    }

    .filters form {
        grid-template-columns: 1fr;
    }

    .table-card {
        padding: 13px;
    }

}

</style>

</head>

<body>


<div class="topbar">

    <h2>ABU-ABDURRAHMAN COLLECTIONS | POS HISTORY</h2>

    <a href="dashboard.php">← Dashboard</a>

</div>


<div class="container">


    <div class="heading">

        <h2>Physical Store Sales History</h2>

        <p>
            View and search all sales recorded from your physical shop.
        </p>

    </div>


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


    <!-- SUMMARY -->

    <div class="stats-grid">

        <div class="stat-card">

            <h3>Total Transactions</h3>

            <strong>
                <?= number_format((int)$summary['total_sales']) ?>
            </strong>

        </div>


        <div class="stat-card">

            <h3>Total Store Revenue</h3>

            <strong>
                <?= money($summary['total_revenue']) ?>
            </strong>

        </div>


        <div class="stat-card">

            <h3>Total Cost</h3>

            <strong>
                <?= money($summary['total_cost']) ?>
            </strong>

        </div>


        <div class="stat-card">

            <h3>Total Profit</h3>

            <strong>
                <?= money($summary['total_profit']) ?>
            </strong>

        </div>

    </div>


    <!-- FILTERS -->

    <div class="filters">

        <form method="GET">

            <div class="form-group">

                <label>Search Sale Number</label>

                <input
                    type="text"
                    name="search"
                    placeholder="Enter POS sale number"
                    value="<?= e($search) ?>"
                >

            </div>


            <div class="form-group">

                <label>Payment Method</label>

                <select name="payment_method">

                    <option value="">All Methods</option>

                    <option value="cash" <?= $paymentMethod === 'cash' ? 'selected' : '' ?>>
                        Cash
                    </option>

                    <option value="bank_transfer" <?= $paymentMethod === 'bank_transfer' ? 'selected' : '' ?>>
                        Bank Transfer
                    </option>

                    <option value="pos" <?= $paymentMethod === 'pos' ? 'selected' : '' ?>>
                        POS Terminal
                    </option>

                </select>

            </div>


            <div class="form-group">

                <label>Start Date</label>

                <input
                    type="date"
                    name="start_date"
                    value="<?= e($startDate) ?>"
                >

            </div>


            <div class="form-group">

                <label>End Date</label>

                <input
                    type="date"
                    name="end_date"
                    value="<?= e($endDate) ?>"
                >

            </div>


            <button type="submit" class="btn btn-search">
                Search
            </button>


            <a href="pos_sales.php" class="btn btn-reset">
                Reset
            </a>

        </form>

    </div>


    <!-- SALES TABLE -->

    <div class="table-card">

        <div class="table-heading">

            <h3>Recorded Store Sales</h3>

            <span>
                <?= number_format($totalRecords) ?> transaction(s)
            </span>

        </div>


        <div class="table-wrapper">

            <?php if (!empty($sales)): ?>

                <table>

                    <thead>

                        <tr>

                            <th>Sale Number</th>

                            <th>Date</th>

                            <th>Payment Method</th>

                            <th>Total Amount</th>

                            <th>Total Cost</th>

                            <th>Profit</th>

                            <th>Admin ID</th>

                            <th>Receipt</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($sales as $sale): ?>

                            <tr>

                                <td class="sale-number">
                                    <?= e($sale['sale_number']) ?>
                                </td>


                                <td>
                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime($sale['created_at'])
                                    )) ?>
                                </td>


                                <td>

                                    <span class="payment-badge">

                                        <?= e(
                                            $paymentLabels[$sale['payment_method']]
                                            ?? $sale['payment_method']
                                        ) ?>

                                    </span>

                                </td>


                                <td>
                                    <strong><?= money($sale['total_amount']) ?></strong>
                                </td>


                                <td>
                                    <?= money($sale['total_cost']) ?>
                                </td>


                                <td class="profit">
                                    <?= money($sale['total_profit']) ?>
                                </td>


                                <td>
                                    <?= (int)$sale['admin_id'] ?>
                                </td>


                                <td>

                                    <a
                                        href="pos_receipt.php?id=<?= (int)$sale['id'] ?>"
                                        class="receipt-link"
                                        target="_blank"
                                    >
                                        View Receipt
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>


            <?php else: ?>

                <div class="empty-state">

                    No physical store sales found.

                </div>

            <?php endif; ?>

        </div>


        <!-- PAGINATION -->

        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($page > 1): ?>

                    <a href="<?= e(pageUrl($page - 1)) ?>">
                        Previous
                    </a>

                <?php endif; ?>


                <?php for (
                    $i = max(1, $page - 2);
                    $i <= min($totalPages, $page + 2);
                    $i++
                ): ?>

                    <?php if ($i === $page): ?>

                        <span class="current">
                            <?= $i ?>
                        </span>

                    <?php else: ?>

                        <a href="<?= e(pageUrl($i)) ?>">
                            <?= $i ?>
                        </a>

                    <?php endif; ?>

                <?php endfor; ?>


                <?php if ($page < $totalPages): ?>

                    <a href="<?= e(pageUrl($page + 1)) ?>">
                        Next
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>


    </div>


</div>

</body>
</html>