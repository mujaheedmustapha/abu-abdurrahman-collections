<?php

require_once 'auth.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid product ID.");
}


// ==========================================
// FETCH PRODUCT
// ==========================================

$stmt = $pdo->prepare("
    SELECT * FROM products WHERE id = ?
");

$stmt->execute([$id]);

$product = $stmt->fetch();

if (!$product) {
    die("Product not found.");
}

$message = '';


// ==========================================
// FETCH CATEGORIES
// ==========================================

$categories = $pdo->query("
    SELECT id, category_name
    FROM categories
    WHERE status = 'active'
    ORDER BY category_name ASC
")->fetchAll();


// ==========================================
// FETCH BRANDS
// ==========================================

$brands = $pdo->query("
    SELECT id, brand_name
    FROM brands
    WHERE status = 'active'
    ORDER BY brand_name ASC
")->fetchAll();


// ==========================================
// FETCH CURRENT PRODUCT IMAGE
// ==========================================

$stmt = $pdo->prepare("
    SELECT image_path
    FROM product_images
    WHERE product_id = ?
    AND is_primary = 1
    LIMIT 1
");

$stmt->execute([$id]);

$image = $stmt->fetchColumn();


// ==========================================
// HANDLE FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['product_name'] ?? '');

    $category = (int)($_POST['category_id'] ?? 0);

    $brand = !empty($_POST['brand_id'])
        ? (int)$_POST['brand_id']
        : null;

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
    // PRESERVE POSTED VALUES
    // ==========================================

    $product['product_name'] = $name;
    $product['category_id'] = $category;
    $product['brand_id'] = $brand;
    $product['sku'] = $sku;
    $product['description'] = $description;
    $product['cost_price'] = $_POST['cost_price'] ?? '';
    $product['price'] = $_POST['price'] ?? '';
    $product['discount_price'] = $_POST['discount_price'] ?? '';
    $product['stock_quantity'] = $_POST['stock_quantity'] ?? '';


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
            // VALIDATE BRAND
            // ==========================================

            if ($brand !== null) {

                $checkBrand = $pdo->prepare("
                    SELECT id
                    FROM brands
                    WHERE id = ?
                    AND status = 'active'
                ");

                $checkBrand->execute([$brand]);

                if (!$checkBrand->fetch()) {

                    $message = "Please select a valid brand.";

                }

            }


            if ($message === '') {

                $newPath = null;
                $oldImage = null;

                try {

                    $pdo->beginTransaction();


                    // ==========================================
                    // UPDATE PRODUCT INFORMATION
                    // ==========================================

                    $stmt = $pdo->prepare("

                        UPDATE products SET

                            product_name = ?,
                            category_id = ?,
                            brand_id = ?,
                            sku = ?,
                            description = ?,
                            cost_price = ?,
                            price = ?,
                            discount_price = ?,
                            stock_quantity = ?,

                            status = CASE

                                WHEN status = 'inactive'
                                    THEN 'inactive'

                                WHEN ? = 0
                                    THEN 'out_of_stock'

                                ELSE 'active'

                            END

                        WHERE id = ?

                    ");


                    $stmt->execute([

                        $name,
                        $category,
                        $brand,
                        $sku,
                        $description,
                        $costPrice,
                        $price,
                        $discount,
                        $stock,
                        $stock,
                        $id

                    ]);


                    // ==========================================
                    // HANDLE NEW PRODUCT IMAGE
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


                        // IMAGE SIZE CHECK

                        if (
                            $_FILES['product_image']['size']
                            > 2 * 1024 * 1024
                        ) {

                            throw new Exception(
                                "Image must not exceed 2MB."
                            );

                        }


                        $tmp = $_FILES['product_image']['tmp_name'];

                        $info = getimagesize($tmp);


                        // ALLOWED IMAGE FORMATS

                        $allowed = [

                            'image/jpeg' => 'jpg',

                            'image/png' => 'png',

                            'image/webp' => 'webp'

                        ];


                        if (
                            !$info ||
                            !isset($allowed[$info['mime']])
                        ) {

                            throw new Exception(
                                "Only JPG, PNG and WEBP images are allowed."
                            );

                        }


                        // GENERATE UNIQUE FILENAME

                        $filename = bin2hex(random_bytes(16))
                            . '.'
                            . $allowed[$info['mime']];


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


                        $newPath =
                            'assets/uploads/products/' . $filename;


                        // GET OLD IMAGE

                        $stmt = $pdo->prepare("

                            SELECT image_path

                            FROM product_images

                            WHERE product_id = ?

                            AND is_primary = 1

                            LIMIT 1

                        ");

                        $stmt->execute([$id]);

                        $oldImage = $stmt->fetchColumn();


                        // REMOVE OLD PRIMARY IMAGE RECORD

                        $stmt = $pdo->prepare("

                            DELETE FROM product_images

                            WHERE product_id = ?

                            AND is_primary = 1

                        ");

                        $stmt->execute([$id]);


                        // INSERT NEW PRIMARY IMAGE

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

                            $id,

                            $newPath

                        ]);

                    }


                    // ==========================================
                    // COMMIT TRANSACTION
                    // ==========================================

                    $pdo->commit();


                    // ==========================================
                    // DELETE OLD IMAGE AFTER SUCCESSFUL COMMIT
                    // ==========================================

                    if (!empty($oldImage) && $oldImage !== $newPath) {

                        $oldFile = __DIR__
                            . '/../'
                            . $oldImage;

                        if (is_file($oldFile)) {

                            unlink($oldFile);

                        }

                    }


                    // ==========================================
                    // REDIRECT
                    // ==========================================

                    header(
                        "Location: products.php?success=updated"
                    );

                    exit;


                } catch (Throwable $e) {


                    // ROLLBACK

                    if ($pdo->inTransaction()) {

                        $pdo->rollBack();

                    }


                    // DELETE NEW IMAGE IF UPDATE FAILED

                    if (
                        !empty($newPath) &&
                        is_file(__DIR__ . '/../' . $newPath)
                    ) {

                        unlink(__DIR__ . '/../' . $newPath);

                    }


                    // ERROR HANDLING

                    if (
                        $e instanceof PDOException &&
                        $e->getCode() == 23000
                    ) {

                        $message = "This SKU already exists.";

                    } else {

                        error_log($e->getMessage());

                        $message = "Unable to update product. Please try again.";

                    }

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

<title>Edit Product | Abu-Abdurrahman Collections</title>


<style>

* {
    box-sizing: border-box;
}

body {

    font-family: Arial, sans-serif;

    background: #f4f7f5;

    margin: 0;

    padding: 25px;

    color: #333;

}

.box {

    max-width: 800px;

    background: white;

    padding: 30px;

    margin: 20px auto;

    border-radius: 12px;

    box-shadow: 0 4px 15px rgba(0,0,0,0.05);

}

h2 {

    color: #198754;

}

.section-title {

    margin-top: 28px;

    padding-bottom: 10px;

    border-bottom: 1px solid #eee;

    color: #198754;

}

label {

    display: block;

    font-weight: bold;

    margin-top: 18px;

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

    background: #198754;

    color: white;

    padding: 15px;

    border: 0;

    cursor: pointer;

    width: 100%;

    margin-top: 25px;

    border-radius: 6px;

    font-size: 16px;

    font-weight: bold;

}

button:hover {

    background: #146c43;

}

img {

    width: 140px;

    height: 140px;

    object-fit: cover;

    border-radius: 8px;

    border: 1px solid #ddd;

    margin-top: 10px;

}

.message {

    background: #ffecec;

    color: #a00;

    padding: 13px;

    border-radius: 6px;

    margin-top: 20px;

}

.price-info {

    background: #f1f8f3;

    padding: 15px;

    border-radius: 8px;

    margin-top: 15px;

    color: #198754;

    font-size: 14px;

}

.back-link {

    color: #198754;

    text-decoration: none;

}

.back-link:hover {

    text-decoration: underline;

}

@media(max-width:600px) {

    body {
        padding: 10px;
    }

    .box {
        padding: 20px;
    }

}

</style>

</head>


<body>


<div class="box">


<h2>Edit Product</h2>

<a href="products.php" class="back-link">
← Back to Products
</a>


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

    value="<?= e($product['product_name']) ?>"

    required

>


<!-- CATEGORY -->

<label>Category</label>

<select name="category_id" required>

<option value="">Select Category</option>


<?php foreach ($categories as $cat): ?>

<option

    value="<?= $cat['id'] ?>"

    <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>

>

<?= e($cat['category_name']) ?>

</option>

<?php endforeach; ?>


</select>


<!-- BRAND -->

<label>Brand (Optional)</label>

<select name="brand_id">

<option value="">Select Brand</option>


<?php foreach ($brands as $brand): ?>

<option

    value="<?= $brand['id'] ?>"

    <?= ($product['brand_id'] ?? '') == $brand['id'] ? 'selected' : '' ?>

>

<?= e($brand['brand_name']) ?>

</option>

<?php endforeach; ?>


</select>


<!-- SKU -->

<label>Product SKU</label>

<input

    type="text"

    name="sku"

    value="<?= e($product['sku']) ?>"

    required

>


<!-- DESCRIPTION -->

<label>Product Description</label>

<textarea name="description"><?= e($product['description'] ?? '') ?></textarea>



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

    value="<?= e($product['cost_price'] ?? '0.00') ?>"

    required

>


<!-- SELLING PRICE -->

<label>Selling Price (₦)</label>

<input

    type="number"

    name="price"

    min="0.01"

    step="0.01"

    value="<?= e($product['price']) ?>"

    required

>


<!-- DISCOUNT PRICE -->

<label>Discount Price (Optional)</label>

<input

    type="number"

    name="discount_price"

    min="0"

    step="0.01"

    value="<?= e($product['discount_price'] ?? '') ?>"

>


<div class="price-info">

<strong>Pricing Information</strong>

<br><br>

Cost Price: The amount paid to purchase the product.

<br>

Selling Price: The normal price customers pay.

<br>

Discount Price: The reduced selling price, if applicable.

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

    value="<?= (int)$product['stock_quantity'] ?>"

    required

>



<h3 class="section-title">

Product Image

</h3>


<!-- CURRENT IMAGE -->

<label>Current Product Image</label>


<?php if ($image): ?>

<img

    src="../<?= e($image) ?>"

    alt="Current Product Image"

>

<?php else: ?>

<p>No image uploaded.</p>

<?php endif; ?>


<!-- REPLACE IMAGE -->

<label>Replace Product Image</label>

<input

    type="file"

    name="product_image"

    accept="image/jpeg,image/png,image/webp"

>


<small style="color:#777;">

Allowed formats: JPG, PNG and WEBP.

Maximum size: 2MB.

</small>



<!-- SUBMIT -->

<button type="submit">

Update Product

</button>


</form>


</div>


</body>

</html>