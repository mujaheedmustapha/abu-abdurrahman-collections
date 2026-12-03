<?php

require_once 'auth.php';

$message = '';


// ==========================================
// FETCH ACTIVE CATEGORIES
// ==========================================

$stmt = $pdo->query("
    SELECT id, category_name
    FROM categories
    WHERE status = 'active'
    ORDER BY category_name ASC
");

$categories = $stmt->fetchAll();


// ==========================================
// HANDLE FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['product_name'] ?? '');

    $category = (int)($_POST['category_id'] ?? 0);

    // BRAND IS NOW TEXT INPUT
    $brandName = trim($_POST['brand_name'] ?? '');

    $sku = strtoupper(trim($_POST['sku'] ?? ''));

    $description = trim($_POST['description'] ?? '');


    // COST PRICE

    $costPrice = filter_var(
        $_POST['cost_price'] ?? '',
        FILTER_VALIDATE_FLOAT
    );


    // SELLING PRICE

    $price = filter_var(
        $_POST['price'] ?? '',
        FILTER_VALIDATE_FLOAT
    );


    // DISCOUNT PRICE

    $discount = ($_POST['discount_price'] ?? '') !== ''
        ? filter_var(
            $_POST['discount_price'],
            FILTER_VALIDATE_FLOAT
        )
        : null;


    // STOCK QUANTITY

    $stock = filter_var(
        $_POST['stock_quantity'] ?? '',
        FILTER_VALIDATE_INT
    );


    // ==========================================
    // VALIDATION
    // ==========================================

    if (
        $name === '' ||
        $category <= 0 ||
        $sku === '' ||

        $costPrice === false ||
        $costPrice < 0 ||

        $price === false ||
        $price <= 0 ||

        $stock === false ||
        $stock < 0 ||

        strlen($brandName) > 150 ||

        (
            $discount !== null &&
            (
                $discount === false ||
                $discount < 0 ||
                $discount >= $price
            )
        )
    ) {

        $message = "Please enter valid product information.";

    } else {


        // ==========================================
        // VALIDATE CATEGORY
        // ==========================================

        $check = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE id = ?
            AND status = 'active'
        ");

        $check->execute([$category]);


        if (!$check->fetch()) {

            $message = "Please select a valid category.";

        } else {


            // ==========================================
            // GENERATE PRODUCT SLUG
            // ==========================================

            $slug = strtolower(
                preg_replace('/[^a-zA-Z0-9]+/', '-', $name)
            );

            $slug = trim($slug, '-')
                . '-'
                . bin2hex(random_bytes(4));


            $imagePath = null;


            try {

                $pdo->beginTransaction();


                // ==========================================
                // FIND OR CREATE BRAND
                // ==========================================

                $brand = null;

                if ($brandName !== '') {

                    // CHECK IF BRAND ALREADY EXISTS

                    $checkBrand = $pdo->prepare("
                        SELECT id
                        FROM brands
                        WHERE LOWER(TRIM(brand_name)) = LOWER(?)
                        LIMIT 1
                    ");

                    $checkBrand->execute([$brandName]);

                    $existingBrand = $checkBrand->fetch();


                    if ($existingBrand) {

                        // REUSE EXISTING BRAND

                        $brand = (int)$existingBrand['id'];

                        // ACTIVATE BRAND IF INACTIVE

                        $activateBrand = $pdo->prepare("
                            UPDATE brands
                            SET status = 'active'
                            WHERE id = ?
                        ");

                        $activateBrand->execute([$brand]);


                    } else {

                        // CREATE NEW BRAND

                        $insertBrand = $pdo->prepare("
                            INSERT INTO brands
                            (brand_name, status)
                            VALUES (?, 'active')
                        ");

                        $insertBrand->execute([$brandName]);

                        $brand = (int)$pdo->lastInsertId();

                    }

                }


                // ==========================================
                // PRODUCT IMAGE UPLOAD
                // ==========================================

                if (
                    isset($_FILES['product_image']) &&
                    $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if (
                        $_FILES['product_image']['error']
                        !== UPLOAD_ERR_OK
                    ) {

                        throw new Exception(
                            "Image upload failed."
                        );

                    }


                    if (
                        $_FILES['product_image']['size']
                        > 2 * 1024 * 1024
                    ) {

                        throw new Exception(
                            "Image must not exceed 2MB."
                        );

                    }


                    $tmp = $_FILES['product_image']['tmp_name'];

                    $imageInfo = getimagesize($tmp);


                    if (!$imageInfo) {

                        throw new Exception(
                            "Invalid image file."
                        );

                    }


                    $allowed = [

                        'image/jpeg' => 'jpg',

                        'image/png' => 'png',

                        'image/webp' => 'webp'

                    ];


                    $mime = $imageInfo['mime'];


                    if (!isset($allowed[$mime])) {

                        throw new Exception(
                            "Only JPG, PNG and WEBP images are allowed."
                        );

                    }


                    $filename = bin2hex(random_bytes(16))
                        . '.'
                        . $allowed[$mime];


                    $directory = __DIR__
                        . '/../assets/uploads/products/';


                    if (!is_dir($directory)) {

                        throw new Exception(
                            "Product upload folder is missing."
                        );

                    }


                    if (
                        !move_uploaded_file(
                            $tmp,
                            $directory . $filename
                        )
                    ) {

                        throw new Exception(
                            "Unable to save product image."
                        );

                    }


                    $imagePath =
                        'assets/uploads/products/' . $filename;

                }


                // ==========================================
                // INSERT PRODUCT INTO DATABASE
                // ==========================================

                $stmt = $pdo->prepare("

                    INSERT INTO products

                    (

                        category_id,
                        brand_id,
                        product_name,
                        slug,
                        sku,
                        cost_price,
                        description,
                        price,
                        discount_price,
                        stock_quantity,
                        status

                    )

                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)

                ");


                $stmt->execute([

                    $category,

                    $brand,

                    $name,

                    $slug,

                    $sku,

                    $costPrice,

                    $description,

                    $price,

                    $discount,

                    $stock,

                    $stock > 0
                        ? 'active'
                        : 'out_of_stock'

                ]);


                // ==========================================
                // GET PRODUCT ID
                // ==========================================

                $productId = $pdo->lastInsertId();


                // ==========================================
                // SAVE PRODUCT IMAGE
                // ==========================================

                if ($imagePath) {

                    $stmt = $pdo->prepare("

                        INSERT INTO product_images

                        (
                            product_id,
                            image_path,
                            is_primary
                        )

                        VALUES (?, ?, 1)

                    ");


                    $stmt->execute([

                        $productId,

                        $imagePath

                    ]);

                }


                // ==========================================
                // COMMIT TRANSACTION
                // ==========================================

                $pdo->commit();


                header(
                    "Location: products.php?success=added"
                );

                exit;


            } catch (Throwable $e) {


                // ==========================================
                // ROLLBACK
                // ==========================================

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();

                }


                // REMOVE UPLOADED IMAGE IF ERROR OCCURS

                if (
                    !empty($imagePath) &&
                    file_exists(__DIR__ . '/../' . $imagePath)
                ) {

                    unlink(__DIR__ . '/../' . $imagePath);

                }


                // ==========================================
                // ERROR HANDLING
                // ==========================================

                if (
                    $e instanceof PDOException &&
                    $e->getCode() == 23000
                ) {

                    $message = "This SKU already exists.";

                } else {

                    error_log($e->getMessage());

                    $message =
                        "Unable to save product. Please check the information.";

                }

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Product | Abu-Abdurrahman Collections</title>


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

.container {

    max-width: 850px;

    margin: 35px auto;

    padding: 20px;

}

.form-box {

    background: white;

    padding: 30px;

    border-radius: 12px;

    box-shadow: 0 4px 15px rgba(0,0,0,0.05);

}

h2 {

    color: #198754;

    margin-bottom: 10px;

}

.subtitle {

    color: #777;

    margin-bottom: 20px;

}

label {

    display: block;

    margin-top: 18px;

    font-weight: bold;

    color: #333;

}

input,
select,
textarea {

    width: 100%;

    padding: 13px;

    margin-top: 8px;

    border: 1px solid #ddd;

    border-radius: 6px;

    font-size: 15px;

}

input:focus,
select:focus,
textarea:focus {

    outline: none;

    border-color: #198754;

}

textarea {

    min-height: 120px;

    resize: vertical;

}

button {

    margin-top: 25px;

    background: #198754;

    color: white;

    border: 0;

    padding: 14px 25px;

    border-radius: 6px;

    cursor: pointer;

    font-size: 16px;

    font-weight: bold;

    width: 100%;

}

button:hover {

    background: #146c43;

}

.message {

    background: #ffecec;

    color: #a00;

    padding: 12px;

    border-radius: 6px;

    margin-top: 20px;

}

a {

    color: #198754;

    text-decoration: none;

}

a:hover {

    text-decoration: underline;

}

.section-title {

    margin-top: 25px;

    padding-bottom: 10px;

    border-bottom: 1px solid #eee;

    color: #198754;

}

.price-info {

    background: #f1f8f3;

    padding: 15px;

    border-radius: 8px;

    margin-top: 20px;

    color: #198754;

    font-size: 14px;

}

.field-help {

    display: block;

    margin-top: 6px;

    color: #777;

    font-size: 13px;

}

@media(max-width:600px) {

    .container {

        margin: 10px auto;

        padding: 10px;

    }

    .form-box {

        padding: 20px;

    }

}

</style>

</head>


<body>


<div class="container">


<div class="form-box">


<h2>Add New Product</h2>

<p class="subtitle">

Add product details, pricing and stock information.

</p>


<a href="products.php">← Back to Products</a>


<?php if ($message): ?>

<p class="message">

<?= e($message) ?>

</p>

<?php endif; ?>


<form method="POST" enctype="multipart/form-data">


<input

    type="hidden"

    name="csrf_token"

    value="<?= e($_SESSION['csrf_token']) ?>"

>


<!-- PRODUCT NAME -->

<label>Product Name</label>

<input

    type="text"

    name="product_name"

    placeholder="Enter product name"

    value="<?= e($_POST['product_name'] ?? '') ?>"

    required

>


<!-- CATEGORY -->

<label>Category</label>

<select name="category_id" required>

<option value="">Select Category</option>


<?php foreach ($categories as $cat): ?>

<option

    value="<?= $cat['id'] ?>"

    <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>

>

<?= e($cat['category_name']) ?>

</option>

<?php endforeach; ?>


</select>


<!-- BRAND TEXT INPUT -->

<label>Brand Name (Optional)</label>

<input

    type="text"

    name="brand_name"

    placeholder="Enter brand name (e.g. Nivea, Nike, Vaseline)"

    value="<?= e($_POST['brand_name'] ?? '') ?>"

    maxlength="150"

>

<small class="field-help">

Type a brand name. New brands will be saved automatically.

</small>


<!-- SKU -->

<label>Product SKU</label>

<input

    type="text"

    name="sku"

    placeholder="ABC-001"

    value="<?= e($_POST['sku'] ?? '') ?>"

    required

>


<!-- DESCRIPTION -->

<label>Product Description</label>

<textarea

    name="description"

    placeholder="Enter product description"

><?= e($_POST['description'] ?? '') ?></textarea>



<h3 class="section-title">

Product Pricing

</h3>


<!-- COST PRICE -->

<label>Cost Price (₦)</label>

<input

    type="number"

    name="cost_price"

    min="0"

    step="0.01"

    placeholder="Enter purchase price"

    value="<?= e($_POST['cost_price'] ?? '') ?>"

    required

>


<!-- SELLING PRICE -->

<label>Selling Price (₦)</label>

<input

    type="number"

    name="price"

    min="0.01"

    step="0.01"

    placeholder="Enter selling price"

    value="<?= e($_POST['price'] ?? '') ?>"

    required

>


<!-- DISCOUNT PRICE -->

<label>Discount Price (Optional)</label>

<input

    type="number"

    name="discount_price"

    min="0"

    step="0.01"

    placeholder="Enter discount price"

    value="<?= e($_POST['discount_price'] ?? '') ?>"

>


<div class="price-info">

<strong>Note:</strong>

Cost Price is the amount you purchased the product for.

Selling Price is the amount customers will pay.

</div>



<h3 class="section-title">

Inventory Information

</h3>


<!-- STOCK -->

<label>Stock Quantity</label>

<input

    type="number"

    name="stock_quantity"

    min="0"

    step="1"

    placeholder="Enter available quantity"

    value="<?= e($_POST['stock_quantity'] ?? '') ?>"

    required

>


<!-- PRODUCT IMAGE -->

<label>Product Image</label>

<input

    type="file"

    name="product_image"

    accept="image/jpeg,image/png,image/webp"

>


<small class="field-help">

Allowed formats: JPG, PNG and WEBP. Maximum size: 2MB.

</small>



<!-- SUBMIT -->

<button type="submit">

Save Product

</button>


</form>


</div>

</div>


</body>

</html>