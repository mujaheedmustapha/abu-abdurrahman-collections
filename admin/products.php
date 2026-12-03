<?php

require_once 'auth.php';


// ==========================================
// SEARCH AND CATEGORY FILTER
// ==========================================

$search = trim($_GET['search'] ?? '');

$category = (int)($_GET['category'] ?? 0);


// ==========================================
// GET PRODUCTS
// Exclude deleted products
// ==========================================

$sql = "

    SELECT

        p.*,

        c.category_name,

        pi.image_path

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    LEFT JOIN product_images pi
        ON pi.product_id = p.id
        AND pi.is_primary = 1

    WHERE p.deleted_at IS NULL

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


// CATEGORY FILTER

if ($category > 0) {

    $sql .= " AND p.category_id = ? ";

    $params[] = $category;

}


$sql .= " ORDER BY p.id DESC ";

$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// COUNT DELETED PRODUCTS
// ==========================================

$stmt = $pdo->query("

    SELECT COUNT(*)

    FROM products

    WHERE deleted_at IS NOT NULL

");

$deletedProductsCount = (int)$stmt->fetchColumn();


// ==========================================
// GET CATEGORIES
// ==========================================

$categories = $pdo->query("

    SELECT *

    FROM categories

    WHERE status = 'active'

    ORDER BY category_name ASC

")->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// SUCCESS MESSAGES
// ==========================================

$successMessages = [

    'added' => 'Product added successfully.',

    'updated' => 'Product updated successfully.',

    'deactivated' => 'Product deactivated successfully.',

    'activated' => 'Product activated successfully.',

    'deleted' => 'Product deleted successfully.'

];


$success = $successMessages[$_GET['success'] ?? ''] ?? '';

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Products | ABU-ABDURRAHMAN COLLECTIONS</title>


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

    max-width: 1600px;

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


/* BUTTONS */

.btn {

    background: #198754;

    color: white;

    padding: 12px 16px;

    text-decoration: none;

    display: inline-block;

    border-radius: 5px;

    border: none;

    cursor: pointer;

}


.btn:hover {

    background: #146c43;

}

/* RECYCLE BIN BUTTON */

.recycle-btn {

    background: #343a40;

    color: white;

    padding: 12px 16px;

    text-decoration: none;

    display: inline-block;

    border-radius: 5px;

    margin-left: 8px;

    font-weight: bold;

}

.recycle-btn:hover {

    background: #212529;

}


/* SEARCH */

.search-form {

    display: flex;

    gap: 10px;

    flex-wrap: wrap;

    margin: 20px 0;

}


input,

select {

    padding: 11px;

    border: 1px solid #ccc;

    border-radius: 5px;

}


.search-form input {

    min-width: 220px;

}


.search-form button {

    background: #198754;

    color: white;

    border: none;

    padding: 11px 20px;

    border-radius: 5px;

    cursor: pointer;

}


/* SUCCESS */

.success {

    background: #d8f5e3;

    padding: 12px;

    color: #146c43;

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

    background: white;

    border-collapse: collapse;

    min-width: 1450px;

}


th,

td {

    padding: 13px;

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


/* PRODUCT IMAGE */

.product-image {

    width: 60px;

    height: 60px;

    object-fit: cover;

    border-radius: 5px;

}


/* PRICE */

.cost-price {

    color: #dc3545;

    font-weight: bold;

}


.selling-price {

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


.not-set {

    color: #999;

    font-size: 12px;

}


/* STOCK */

.stock {

    font-weight: bold;

}


.low-stock {

    color: #dc3545;

}


/* BADGES */

.badge {

    padding: 6px 9px;

    border-radius: 5px;

    background: #eee;

    display: inline-block;

    font-size: 12px;

}


.active {

    background: #d8f5e3;

    color: #146c43;

}


.inactive {

    background: #f8d7da;

    color: #842029;

}


.out_of_stock {

    background: #fff3cd;

    color: #856404;

}


/* ACTIONS */

.edit-link {

    color: #198754;

    text-decoration: none;

    font-weight: bold;

}


.action-form {

    margin-top: 10px;

}


.action-form button {

    padding: 8px 12px;

    border: none;

    border-radius: 5px;

    cursor: pointer;

}


/* DEACTIVATE BUTTON */

.deactivate-button {

    background: #dc3545;

    color: white;

}


/* ACTIVATE BUTTON */

.activate-button {

    background: #198754;

    color: white;

}


/* DELETE BUTTON */

.delete-button {

    background: #212529;

    color: white;

    padding: 8px 12px;

    border: none;

    border-radius: 5px;

    cursor: pointer;

    margin-top: 5px;

}


.delete-button:hover {

    background: #000;

}


/* EMPTY MESSAGE */

.empty-message {

    text-align: center;

    padding: 25px;

    color: #777;

}


/* INFORMATION */

.info-box {

    background: white;

    padding: 15px;

    border-left: 4px solid #198754;

    margin-top: 20px;

    border-radius: 5px;

    color: #555;

    font-size: 13px;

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

    .search-form select,

    .search-form button {

        width: 100%;

    }

}

</style>

</head>


<body>


<header>

    <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

    <p>Admin Product Management</p>

</header>



<div class="container">


    <h2>Manage Products</h2>


    <div class="top-links">

        <a href="dashboard.php">

            ← Back to Dashboard

        </a>

    </div>


    <a href="add_product.php" class="btn">

        + Add New Product

    </a>


    <a href="deleted_products.php" class="recycle-btn">

        🗑 Recycle Bin (<?= $deletedProductsCount ?>)

    </a>



    <?php if ($success): ?>

        <p class="success">

            <?= e($success) ?>

        </p>

    <?php endif; ?>



    <!-- SEARCH FORM -->


    <form method="GET" class="search-form">


        <input

            type="text"

            name="search"

            placeholder="Search product or SKU"

            value="<?= e($search) ?>"

        >


        <select name="category">


            <option value="0">

                All Categories

            </option>


            <?php foreach ($categories as $cat): ?>


                <option

                    value="<?= (int)$cat['id'] ?>"

                    <?= $category == $cat['id'] ? 'selected' : '' ?>

                >

                    <?= e($cat['category_name']) ?>

                </option>


            <?php endforeach; ?>


        </select>



        <button type="submit">

            Search

        </button>



        <a href="products.php" class="btn">

            Reset

        </a>


    </form>



    <!-- PRODUCTS TABLE -->


    <div class="table-wrapper">


        <table>


            <thead>


                <tr>

                    <th>Image</th>

                    <th>Product</th>

                    <th>SKU</th>

                    <th>Category</th>

                    <th>Cost Price</th>

                    <th>Selling Price</th>

                    <th>Profit / Unit</th>

                    <th>Stock</th>

                    <th>Potential Profit</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>


            </thead>



            <tbody>



            <?php if (!empty($products)): ?>


                <?php foreach ($products as $product): ?>


                    <?php

                    $costPrice = (float)$product['cost_price'];

                    $sellingPrice = (float)$product['price'];

                    $quantity = (int)$product['stock_quantity'];


                    $profitPerUnit = $sellingPrice - $costPrice;


                    $potentialProfit = $profitPerUnit * $quantity;


                    ?>


                    <tr>


                        <!-- IMAGE -->


                        <td>


                            <?php if (!empty($product['image_path'])): ?>


                                <img

                                    src="../<?= e($product['image_path']) ?>"

                                    class="product-image"

                                    alt="<?= e($product['product_name']) ?>"

                                >


                            <?php else: ?>


                                No Image


                            <?php endif; ?>


                        </td>



                        <!-- PRODUCT NAME -->


                        <td>

                            <?= e($product['product_name']) ?>

                        </td>



                        <!-- SKU -->


                        <td>

                            <?= e($product['sku']) ?>

                        </td>



                        <!-- CATEGORY -->


                        <td>

                            <?= e($product['category_name'] ?? 'N/A') ?>

                        </td>



                        <!-- COST PRICE -->


                        <td class="cost-price">


                            <?php if ($costPrice > 0): ?>


                                ₦<?= number_format($costPrice, 2) ?>


                            <?php else: ?>


                                <span class="not-set">

                                    Not Set

                                </span>


                            <?php endif; ?>


                        </td>



                        <!-- SELLING PRICE -->


                        <td class="selling-price">

                            ₦<?= number_format($sellingPrice, 2) ?>

                        </td>



                        <!-- PROFIT PER UNIT -->


                        <td>


                            <?php if ($costPrice > 0): ?>


                                <span class="<?= $profitPerUnit >= 0 ? 'profit' : 'loss' ?>">

                                    ₦<?= number_format($profitPerUnit, 2) ?>

                                </span>


                            <?php else: ?>


                                <span class="not-set">

                                    Not Available

                                </span>


                            <?php endif; ?>


                        </td>



                        <!-- STOCK -->


                        <td>


                            <span class="stock <?= $quantity <= 5 ? 'low-stock' : '' ?>">

                                <?= $quantity ?>

                            </span>


                        </td>



                        <!-- POTENTIAL PROFIT -->


                        <td>


                            <?php if ($costPrice > 0): ?>


                                <span class="<?= $potentialProfit >= 0 ? 'profit' : 'loss' ?>">

                                    ₦<?= number_format($potentialProfit, 2) ?>

                                </span>


                            <?php else: ?>


                                <span class="not-set">

                                    Not Available

                                </span>


                            <?php endif; ?>


                        </td>



                        <!-- STATUS -->


                        <td>


                            <span class="badge <?= e($product['status']) ?>">

                                <?= e(ucwords(str_replace('_', ' ', $product['status']))) ?>

                            </span>


                        </td>



                        <!-- ACTIONS -->


                        <td>


                            <!-- EDIT PRODUCT -->


                            <a

                                class="edit-link"

                                href="edit_product.php?id=<?= (int)$product['id'] ?>"

                            >

                                Edit Product

                            </a>



                            <!-- ACTIVATE / DEACTIVATE -->


                            <form

                                method="POST"

                                action="delete_product.php"

                                class="action-form"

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


                                <?php if ($product['status'] === 'inactive'): ?>


                                    <input

                                        type="hidden"

                                        name="action"

                                        value="activate"

                                    >


                                    <button

                                        type="submit"

                                        class="activate-button"

                                        onclick="return confirm('Are you sure you want to activate this product?')"

                                    >

                                        Activate

                                    </button>


                                <?php else: ?>


                                    <input

                                        type="hidden"

                                        name="action"

                                        value="deactivate"

                                    >


                                    <button

                                        type="submit"

                                        class="deactivate-button"

                                        onclick="return confirm('Are you sure you want to deactivate this product?')"

                                    >

                                        Deactivate

                                    </button>


                                <?php endif; ?>


                            </form>



                            <!-- DELETE PRODUCT -->


                            <form

                                method="POST"

                                action="delete_product.php"

                                class="action-form"

                                onsubmit="return confirm('Are you sure you want to delete this product? It will disappear from your product list, but previous sales records will remain.')"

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


                                <input

                                    type="hidden"

                                    name="action"

                                    value="delete"

                                >


                                <button

                                    type="submit"

                                    class="delete-button"

                                >

                                    Delete Product

                                </button>


                            </form>


                        </td>


                    </tr>


                <?php endforeach; ?>


            <?php else: ?>


                <tr>


                    <td colspan="11" class="empty-message">

                        No products found.

                    </td>


                </tr>


            <?php endif; ?>


            </tbody>


        </table>


    </div>



    <!-- INFORMATION -->


    <div class="info-box">


        <strong>Profit Information</strong>

        <br><br>


        Profit Per Unit = Selling Price − Cost Price.


        <br><br>


        Potential Profit = Profit Per Unit × Stock Quantity.


        <br><br>


        Note: Potential Profit is an estimate based on regular selling price.

        Products with Cost Price of ₦0.00 are displayed as Not Set until

        their purchase cost is entered.


        <br><br>


        <strong>Delete Information:</strong>

        Deleted products disappear from the product management list.

        Previous orders and sales records are preserved.


    </div>



</div>


</body>

</html>
