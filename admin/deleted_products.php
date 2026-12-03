<?php

require_once 'auth.php';


// ==========================================
// SEARCH DELETED PRODUCTS
// ==========================================

$search = trim($_GET['search'] ?? '');

$sql = "

    SELECT

        p.*,

        c.category_name

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    WHERE p.deleted_at IS NOT NULL

";

$params = [];


// SEARCH FILTER

if ($search !== '') {

    $sql .= "

        AND (

            p.product_name LIKE ?

            OR p.sku LIKE ?

        )

    ";

    $params[] = "%$search%";
    $params[] = "%$search%";

}


$sql .= " ORDER BY p.deleted_at DESC ";

$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// SUCCESS AND ERROR MESSAGES
// ==========================================

$successMessages = [

    'restored' => 'Product restored successfully.'

];

$errorMessages = [

    'failed' => 'Unable to restore product. Please try again.'

];

$success = $successMessages[$_GET['success'] ?? ''] ?? '';

$error = $errorMessages[$_GET['error'] ?? ''] ?? '';

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Deleted Products | ABU-ABDURRAHMAN COLLECTIONS</title>


<style>

* {

    box-sizing: border-box;

}


body {

    font-family: Arial, sans-serif;

    background: #f4f7f5;

    margin: 0;

    color: #333;

}


/* HEADER */

header {

    background: #198754;

    color: white;

    padding: 20px;

}


header h2 {

    margin: 0 0 8px;

}


/* CONTAINER */

.container {

    padding: 25px;

    max-width: 1500px;

    margin: auto;

}


/* LINKS */

.top-links {

    margin-bottom: 20px;

}


.top-links a {

    text-decoration: none;

    color: #198754;

    font-weight: bold;

}


/* SEARCH */

.search-form {

    display: flex;

    gap: 10px;

    flex-wrap: wrap;

    margin: 20px 0;

}


.search-form input {

    padding: 11px;

    border: 1px solid #ccc;

    border-radius: 5px;

    min-width: 250px;

}


.search-form button {

    background: #198754;

    color: white;

    border: none;

    padding: 11px 20px;

    border-radius: 5px;

    cursor: pointer;

}


.reset-btn {

    background: #6c757d;

    color: white;

    padding: 11px 16px;

    text-decoration: none;

    border-radius: 5px;

}


/* MESSAGES */

.success {

    background: #d8f5e3;

    color: #146c43;

    padding: 12px;

    border-radius: 5px;

}


.error {

    background: #f8d7da;

    color: #842029;

    padding: 12px;

    border-radius: 5px;

}


/* TABLE */

.table-wrapper {

    overflow-x: auto;

    margin-top: 20px;

    background: white;

    border-radius: 8px;

}


table {

    width: 100%;

    min-width: 1000px;

    border-collapse: collapse;

    background: white;

}


th,

td {

    padding: 14px;

    border-bottom: 1px solid #eee;

    text-align: left;

    white-space: nowrap;

}


th {

    background: #e9f5ee;

    color: #146c43;

    font-size: 13px;

}


td {

    font-size: 13px;

}


/* STATUS */

.deleted-badge {

    background: #f8d7da;

    color: #842029;

    padding: 6px 10px;

    border-radius: 5px;

    font-size: 12px;

}


/* RESTORE BUTTON */

.restore-button {

    background: #198754;

    color: white;

    padding: 9px 13px;

    border: none;

    border-radius: 5px;

    cursor: pointer;

}


.restore-button:hover {

    background: #146c43;

}


/* EMPTY MESSAGE */

.empty-message {

    text-align: center;

    padding: 30px;

    color: #777;

}


/* INFO BOX */

.info-box {

    background: white;

    padding: 16px;

    border-left: 4px solid #198754;

    margin-top: 25px;

    border-radius: 5px;

    font-size: 13px;

    line-height: 1.7;

}


/* MOBILE */

@media(max-width: 700px) {

    .container {

        padding: 15px;

    }

    .search-form {

        flex-direction: column;

    }

    .search-form input,

    .search-form button,

    .reset-btn {

        width: 100%;

    }

}

</style>

</head>


<body>


<header>

    <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

    <p>Deleted Products / Recycle Bin</p>

</header>



<div class="container">


    <h2>Deleted Products</h2>


    <div class="top-links">

        <a href="products.php">

            ← Back to Manage Products

        </a>

        &nbsp; | &nbsp;

        <a href="dashboard.php">

            Dashboard

        </a>

    </div>



    <?php if ($success): ?>

        <p class="success">

            <?= e($success) ?>

        </p>

    <?php endif; ?>


    <?php if ($error): ?>

        <p class="error">

            <?= e($error) ?>

        </p>

    <?php endif; ?>



    <!-- SEARCH FORM -->


    <form method="GET" class="search-form">


        <input

            type="text"

            name="search"

            placeholder="Search deleted product or SKU"

            value="<?= e($search) ?>"

        >


        <button type="submit">

            Search

        </button>


        <a href="deleted_products.php" class="reset-btn">

            Reset

        </a>


    </form>



    <!-- DELETED PRODUCTS TABLE -->


    <div class="table-wrapper">


        <table>


            <thead>

                <tr>

                    <th>Product Name</th>

                    <th>SKU</th>

                    <th>Category</th>

                    <th>Cost Price</th>

                    <th>Selling Price</th>

                    <th>Stock</th>

                    <th>Date Deleted</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

            </thead>



            <tbody>


            <?php if (!empty($products)): ?>


                <?php foreach ($products as $product): ?>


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


                        <td>

                            ₦<?= number_format((float)$product['cost_price'], 2) ?>

                        </td>


                        <td>

                            ₦<?= number_format((float)$product['price'], 2) ?>

                        </td>


                        <td>

                            <?= (int)$product['stock_quantity'] ?>

                        </td>


                        <td>

                            <?= !empty($product['deleted_at'])

                                ? e(date('d M Y, h:i A', strtotime($product['deleted_at'])))

                                : 'N/A'

                            ?>

                        </td>


                        <td>

                            <span class="deleted-badge">

                                Deleted

                            </span>

                        </td>


                        <td>


                            <form

                                method="POST"

                                action="restore_product.php"

                                onsubmit="return confirm('Are you sure you want to restore this product? It will return as inactive.')"

                            >


                                <input

                                    type="hidden"

                                    name="csrf_token"

                                    value="<?= e($_SESSION['csrf_token']) ?>"

                                >


                                <input

                                    type="hidden"

                                    name="id"

                                    value="<?= (int)$product['id'] ?>"

                                >


                                <button

                                    type="submit"

                                    class="restore-button"

                                >

                                    Restore Product

                                </button>


                            </form>


                        </td>


                    </tr>


                <?php endforeach; ?>


            <?php else: ?>


                <tr>

                    <td colspan="9" class="empty-message">

                        No deleted products found.

                    </td>

                </tr>


            <?php endif; ?>


            </tbody>


        </table>


    </div>



    <!-- INFORMATION -->


    <div class="info-box">


        <strong>Recycle Bin Information</strong>

        <br><br>


        Products deleted from Manage Products will appear here.


        <br>


        You can restore a deleted product whenever necessary.


        <br>


        Restored products will return with Inactive status.


        <br><br>


        Previous orders and sales records are preserved.


    </div>



</div>


</body>

</html>