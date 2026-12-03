<?php

require_once 'auth.php';


// ==========================================
// INVENTORY SUMMARY
// ==========================================

$stmt = $pdo->query("

    SELECT

        COUNT(*) AS total_products,

        COALESCE(SUM(stock_quantity), 0) AS total_units,

        COALESCE(
            SUM(cost_price * stock_quantity), 0
        ) AS total_cost,

        COALESCE(
            SUM(price * stock_quantity), 0
        ) AS total_selling_value,

        COALESCE(
            SUM((price - cost_price) * stock_quantity), 0
        ) AS potential_profit,

        COALESCE(
            SUM(CASE
                WHEN stock_quantity > 0
                AND stock_quantity <= 5
                THEN 1 ELSE 0
            END), 0
        ) AS low_stock,

        COALESCE(
            SUM(CASE
                WHEN stock_quantity = 0
                THEN 1 ELSE 0
            END), 0
        ) AS out_of_stock,

        COALESCE(
            SUM(CASE
                WHEN cost_price = 0
                THEN 1 ELSE 0
            END), 0
        ) AS missing_cost

    FROM products

    WHERE status != 'inactive'

");

$summary = $stmt->fetch();


// ==========================================
// INVENTORY PRODUCTS
// ==========================================

$stmt = $pdo->query("

    SELECT

        p.id,

        p.product_name,

        p.sku,

        p.cost_price,

        p.price,

        p.stock_quantity,

        p.status,

        c.category_name

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    WHERE p.status != 'inactive'

    ORDER BY p.stock_quantity ASC

");

$products = $stmt->fetchAll();


// ==========================================
// HELPER FUNCTION
// ==========================================

function money($amount) {

    return '₦' . number_format((float)$amount, 2);

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Inventory Management | ABU-ABDURRAHMAN COLLECTIONS</title>


<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7f5;
    color: #333;
}

header {
    background: #198754;
    color: white;
    padding: 22px;
}

header h2 {
    margin: 0;
}

.container {
    max-width: 1500px;
    margin: auto;
    padding: 25px;
}

.back-link {
    color: #198754;
    text-decoration: none;
    font-weight: bold;
}

.page-title {
    margin-top: 25px;
    margin-bottom: 20px;
}

/* SUMMARY CARDS */

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    border-left: 5px solid #198754;
}

.card h3 {
    font-size: 14px;
    color: #777;
    margin: 0 0 12px;
}

.card .amount {
    font-size: 22px;
    font-weight: bold;
    color: #198754;
}

.card.warning {
    border-left-color: #ffc107;
}

.card.warning .amount {
    color: #d69e00;
}

.card.danger {
    border-left-color: #dc3545;
}

.card.danger .amount {
    color: #dc3545;
}

.card.profit-card {
    border-left-color: #0d6efd;
}

.card.profit-card .amount {
    color: #0d6efd;
}

/* TABLE */

.table-section {
    background: white;
    margin-top: 30px;
    padding: 20px;
    border-radius: 10px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #e9f5ee;
    color: #146c43;
    font-size: 13px;
}

td {
    font-size: 13px;
}

.cost {
    color: #dc3545;
    font-weight: bold;
}

.selling {
    color: #198754;
    font-weight: bold;
}

.profit {
    color: #198754;
    font-weight: bold;
}

.loss {
    color: #dc3545;
    font-weight: bold;
}

.badge {
    padding: 6px 9px;
    border-radius: 5px;
    font-size: 12px;
}

.in-stock {
    background: #d8f5e3;
    color: #146c43;
}

.low {
    background: #fff3cd;
    color: #856404;
}

.out {
    background: #f8d7da;
    color: #842029;
}

.edit-link {
    color: #198754;
    font-weight: bold;
    text-decoration: none;
}

.info-box {
    background: #e9f5ee;
    padding: 16px;
    margin-top: 20px;
    border-radius: 7px;
    font-size: 13px;
    line-height: 1.7;
}

@media(max-width: 1000px) {

    .dashboard-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media(max-width: 550px) {

    .container {
        padding: 15px;
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }

    .card .amount {
        font-size: 20px;
    }

}

</style>

</head>


<body>


<header>

    <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

    <p>Inventory Management System</p>

</header>


<div class="container">


    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>


    <h2 class="page-title">
        Inventory Overview
    </h2>


    <!-- SUMMARY CARDS -->


    <div class="dashboard-grid">


        <div class="card">

            <h3>Total Products</h3>

            <div class="amount">

                <?= number_format($summary['total_products']) ?>

            </div>

        </div>


        <div class="card">

            <h3>Total Stock Units</h3>

            <div class="amount">

                <?= number_format($summary['total_units']) ?>

            </div>

        </div>


        <div class="card">

            <h3>Total Cost Value</h3>

            <div class="amount">

                <?= money($summary['total_cost']) ?>

            </div>

        </div>


        <div class="card">

            <h3>Total Selling Value</h3>

            <div class="amount">

                <?= money($summary['total_selling_value']) ?>

            </div>

        </div>


        <div class="card profit-card">

            <h3>Potential Profit</h3>

            <div class="amount">

                <?= money($summary['potential_profit']) ?>

            </div>

        </div>


        <div class="card warning">

            <h3>Low Stock Products</h3>

            <div class="amount">

                <?= number_format($summary['low_stock']) ?>

            </div>

        </div>


        <div class="card danger">

            <h3>Out of Stock</h3>

            <div class="amount">

                <?= number_format($summary['out_of_stock']) ?>

            </div>

        </div>


        <div class="card warning">

            <h3>Missing Cost Price</h3>

            <div class="amount">

                <?= number_format($summary['missing_cost']) ?>

            </div>

        </div>


    </div>



    <!-- INVENTORY TABLE -->


    <div class="table-section">


        <h3>Current Stock Inventory</h3>


        <div class="table-wrapper">


            <table>


                <thead>

                    <tr>

                        <th>Product</th>

                        <th>SKU</th>

                        <th>Category</th>

                        <th>Cost Price</th>

                        <th>Selling Price</th>

                        <th>Profit / Unit</th>

                        <th>Quantity</th>

                        <th>Total Cost</th>

                        <th>Stock Status</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php if ($products): ?>


                    <?php foreach ($products as $product): ?>


                        <?php

                        $cost = (float)$product['cost_price'];

                        $price = (float)$product['price'];

                        $quantity = (int)$product['stock_quantity'];

                        $profit = $price - $cost;

                        $totalCost = $cost * $quantity;


                        if ($quantity <= 0) {

                            $stockStatus = 'Out of Stock';

                            $badge = 'out';

                        } elseif ($quantity <= 5) {

                            $stockStatus = 'Low Stock';

                            $badge = 'low';

                        } else {

                            $stockStatus = 'In Stock';

                            $badge = 'in-stock';

                        }

                        ?>


                        <tr>


                            <td>

                                <?= e($product['product_name']) ?>

                            </td>


                            <td>

                                <?= e($product['sku']) ?>

                            </td>


                            <td>

                                <?= e($product['category_name'] ?? 'N/A') ?>

                            </td>


                            <td class="cost">

                                <?= money($cost) ?>

                            </td>


                            <td class="selling">

                                <?= money($price) ?>

                            </td>


                            <td class="<?= $profit >= 0 ? 'profit' : 'loss' ?>">

                                <?= money($profit) ?>

                            </td>


                            <td>

                                <?= number_format($quantity) ?>

                            </td>


                            <td>

                                <?= money($totalCost) ?>

                            </td>


                            <td>

                                <span class="badge <?= $badge ?>">

                                    <?= $stockStatus ?>

                                </span>

                            </td>


                            <td>

                                <a

                                    href="edit_product.php?id=<?= (int)$product['id'] ?>"

                                    class="edit-link"

                                >

                                    Edit

                                </a>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td colspan="10" style="text-align:center;padding:25px;">

                            No inventory products found.

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>


            </table>


        </div>


    </div>



    <!-- INFORMATION -->


    <div class="info-box">


        <strong>Inventory Calculation Guide</strong>

        <br>

        Total Cost Value = Cost Price × Stock Quantity.

        <br>

        Total Selling Value = Selling Price × Stock Quantity.

        <br>

        Potential Profit = Total Selling Value − Total Cost Value.

        <br><br>

        Products with missing Cost Price should be updated before relying on the profit figures.

        These figures exclude inactive products and use regular selling prices.


    </div>



</div>


</body>

</html>