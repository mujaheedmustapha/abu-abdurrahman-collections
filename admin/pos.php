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

if (empty($_SESSION['pos_csrf'])) {
    $_SESSION['pos_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['pos_csrf'];

// ==========================================
// FETCH AVAILABLE PRODUCTS
// ==========================================

$stmt = $pdo->query("
    SELECT
        id,
        product_name,
        sku,
        price,
        stock_quantity
    FROM products
    WHERE status = 'active'
      AND deleted_at IS NULL
      AND stock_quantity > 0
    ORDER BY product_name ASC
");

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Physical Store POS | ABU-ABDURRAHMAN COLLECTIONS</title>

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

.container {
    max-width: 1150px;
    margin: auto;
    padding: 25px;
}

.topbar {
    background: #104d2d;
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.topbar h2 {
    font-size: 20px;
}

.topbar a {
    color: white;
    background: #198754;
    padding: 10px 15px;
    border-radius: 6px;
    font-size: 13px;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h2 {
    color: #104d2d;
    margin-bottom: 8px;
}

.page-heading p {
    color: #777;
    font-size: 14px;
}

.pos-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    border: 1px solid #edf1ee;
}

.section-title {
    color: #104d2d;
    font-size: 17px;
    margin-bottom: 18px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #444;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce5df;
    border-radius: 6px;
    font-size: 14px;
    background: white;
}

input:focus,
select:focus {
    outline: none;
    border-color: #198754;
}


/* PRODUCT SEARCH */

.product-field {
    position: relative;
    min-width: 0;
}

.product-search {
    width: 100%;
    padding: 13px 40px 13px 13px;
    border: 1px solid #cbd9d0;
    border-radius: 7px;
    font-size: 14px;
    background: #fff;
}

.product-search:focus {
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25,135,84,0.10);
}

.product-search::placeholder {
    color: #999;
}

.search-icon {
    position: absolute;
    right: 13px;
    top: 40px;
    color: #198754;
    font-size: 18px;
    pointer-events: none;
}

.product-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #dce5df;
    border-radius: 7px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    max-height: 280px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
}

.product-results.show {
    display: block;
}

.product-option {
    padding: 12px;
    border-bottom: 1px solid #edf1ee;
    cursor: pointer;
    transition: 0.2s;
}

.product-option:last-child {
    border-bottom: none;
}

.product-option:hover {
    background: #eaf5ee;
}

.product-option strong {
    display: block;
    color: #104d2d;
    font-size: 13px;
    margin-bottom: 5px;
}

.product-option small {
    display: block;
    color: #777;
    font-size: 11px;
}

.no-result {
    padding: 15px;
    color: #888;
    text-align: center;
    font-size: 13px;
}

.selected-product {
    background: #eaf5ee;
    border: 1px solid #b9dfc8;
    padding: 9px 12px;
    border-radius: 6px;
    color: #126b3a;
    font-size: 12px;
    margin-top: 7px;
    display: none;
}

.selected-product.show {
    display: block;
}

.sale-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 12px;
    align-items: end;
    padding: 15px;
    background: #f8faf9;
    border: 1px solid #e8eeea;
    border-radius: 8px;
    margin-bottom: 12px;
}

.remove-btn {
    background: #dc3545;
    color: white;
    border: none;
    padding: 12px 15px;
    border-radius: 6px;
    cursor: pointer;
}

.remove-btn:hover {
    background: #bb2d3b;
}

.add-btn {
    background: #e5f3e9;
    color: #126b3a;
    border: none;
    padding: 12px 16px;
    border-radius: 6px;
    font-weight: bold;
    cursor: pointer;
    margin-bottom: 25px;
}

.add-btn:hover {
    background: #d1e7dd;
}

.total-box {
    background: #104d2d;
    color: white;
    padding: 22px;
    border-radius: 9px;
    margin: 20px 0;
}

.total-box p {
    font-size: 13px;
    color: #d6eadc;
    margin-bottom: 8px;
}

.total-box h2 {
    font-size: 29px;
}

.submit-btn {
    width: 100%;
    background: #198754;
    color: white;
    border: none;
    padding: 15px;
    border-radius: 7px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.submit-btn:hover {
    background: #126b3a;
}

.submit-btn:disabled {
    background: #999;
    cursor: not-allowed;
}

.empty-products {
    padding: 30px;
    background: #fff3cd;
    color: #856404;
    border-radius: 8px;
    text-align: center;
}

.note {
    font-size: 12px;
    color: #777;
    margin-top: 8px;
}

.search-help {
    font-size: 12px;
    color: #888;
    margin-top: 6px;
}

@media(max-width: 700px) {

    .container {
        padding: 15px;
    }

    .pos-card {
        padding: 17px;
    }

    .sale-row {
        grid-template-columns: 1fr 1fr;
    }

    .sale-row .product-field {
        grid-column: 1 / -1;
    }

    .sale-row .remove-btn {
        grid-column: 1 / -1;
    }

    .product-results {
        max-height: 230px;
    }

}

</style>

</head>

<body>


<div class="topbar">

    <h2>ABU-ABDURRAHMAN COLLECTIONS | POS</h2>

    <a href="dashboard.php">← Back to Dashboard</a>

</div>


<div class="container">

    <div class="page-heading">

        <h2>Physical Store Sales</h2>

        <p>
            Record products sold directly to customers in your physical shop.
        </p>

    </div>


    <div class="pos-card">

        <?php if (empty($products)): ?>

            <div class="empty-products">
                No available products in stock.
            </div>

        <?php else: ?>

            <form method="POST" action="save_pos_sale.php" id="posForm">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >


                <h3 class="section-title">Sale Information</h3>


                <div class="form-group">

                    <label>Payment Method</label>

                    <select name="payment_method" required>

                        <option value="cash">Cash</option>

                        <option value="bank_transfer">Bank Transfer</option>

                        <option value="pos">POS Terminal</option>

                    </select>

                </div>


                <h3 class="section-title">Select Products</h3>


                <div id="productRows">

                    <div class="sale-row">

                        <div class="form-group product-field">

                            <label>Search Product</label>

                            <input
                                type="text"
                                class="product-search"
                                placeholder="Type product name or SKU..."
                                autocomplete="off"
                            >

                            <span class="search-icon">⌕</span>

                            <input
                                type="hidden"
                                name="product_ids[]"
                                class="product-id"
                            >

                            <div class="product-results"></div>

                            <div class="selected-product"></div>

                            <div class="search-help">
                                Search by product name or SKU.
                            </div>

                        </div>


                        <div class="form-group">

                            <label>Quantity</label>

                            <input
                                type="number"
                                name="quantities[]"
                                class="quantity-input"
                                min="1"
                                value="1"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label>Unit Price</label>

                            <input
                                type="text"
                                class="unit-price"
                                value="₦0.00"
                                readonly
                            >

                        </div>


                        <button
                            type="button"
                            class="remove-btn"
                            onclick="removeRow(this)"
                        >
                            Remove
                        </button>

                    </div>

                </div>


                <button
                    type="button"
                    class="add-btn"
                    onclick="addRow()"
                >
                    + Add Another Product
                </button>


                <div class="total-box">

                    <p>Estimated Sale Total</p>

                    <h2 id="grandTotal">₦0.00</h2>

                    <p class="note">
                        This is a preview. The server will calculate the
                        final amount using the actual database prices.
                    </p>

                </div>


                <button type="submit" class="submit-btn" id="submitBtn">

                    Complete Physical Store Sale

                </button>


            </form>

        <?php endif; ?>

    </div>

</div>


<script>

// ==========================================
// PRODUCT DATA
// ==========================================

const products = <?= json_encode(
    $products,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;


// ==========================================
// FORMAT MONEY
// ==========================================

function formatMoney(amount) {

    return '₦' + Number(amount).toLocaleString('en-NG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

}


// ==========================================
// ESCAPE HTML
// ==========================================

function escapeHtml(value) {

    return String(value).replace(/[&<>"']/g, function(char) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];

    });

}


// ==========================================
// PRODUCT SEARCH
// ==========================================

function searchProducts(row, query = '') {

    const resultsBox = row.querySelector('.product-results');

    const searchInput = row.querySelector('.product-search');

    const searchTerm = query.trim().toLowerCase();

    let matchedProducts = products.filter(product => {

        const productName = String(product.product_name || '').toLowerCase();

        const sku = String(product.sku || '').toLowerCase();

        return (
            productName.includes(searchTerm) ||
            sku.includes(searchTerm)
        );

    });

    if (searchTerm === '') {

        matchedProducts = products;

    }

    if (matchedProducts.length === 0) {

        resultsBox.innerHTML = `
            <div class="no-result">
                No matching product found.
            </div>
        `;

        resultsBox.classList.add('show');

        return;

    }

    resultsBox.innerHTML = matchedProducts.map(product => {

        return `

            <div
                class="product-option"
                data-id="${Number(product.id)}"
            >

                <strong>
                    ${escapeHtml(product.product_name)}
                </strong>

                <small>
                    SKU: ${escapeHtml(product.sku || 'N/A')}
                    |
                    Price: ${formatMoney(product.price)}
                    |
                    Stock: ${Number(product.stock_quantity)}
                </small>

            </div>

        `;

    }).join('');

    resultsBox.classList.add('show');

}


// ==========================================
// SELECT PRODUCT
// ==========================================

function selectProduct(row, productId) {

    const product = products.find(item =>
        Number(item.id) === Number(productId)
    );

    if (!product) {
        return;
    }

    const searchInput = row.querySelector('.product-search');

    const hiddenInput = row.querySelector('.product-id');

    const selectedBox = row.querySelector('.selected-product');

    const resultsBox = row.querySelector('.product-results');

    searchInput.value = product.product_name;

    hiddenInput.value = product.id;

    selectedBox.innerHTML = `
        ✓ Selected: <strong>${escapeHtml(product.product_name)}</strong>
        — Stock: ${Number(product.stock_quantity)}
    `;

    selectedBox.classList.add('show');

    resultsBox.classList.remove('show');

    calculateTotal();

}


// ==========================================
// ADD NEW PRODUCT ROW
// ==========================================

function addRow() {

    const container = document.getElementById('productRows');

    const row = document.createElement('div');

    row.className = 'sale-row';

    row.innerHTML = `

        <div class="form-group product-field">

            <label>Search Product</label>

            <input
                type="text"
                class="product-search"
                placeholder="Type product name or SKU..."
                autocomplete="off"
            >

            <span class="search-icon">⌕</span>

            <input
                type="hidden"
                name="product_ids[]"
                class="product-id"
            >

            <div class="product-results"></div>

            <div class="selected-product"></div>

            <div class="search-help">
                Search by product name or SKU.
            </div>

        </div>


        <div class="form-group">

            <label>Quantity</label>

            <input
                type="number"
                name="quantities[]"
                class="quantity-input"
                min="1"
                value="1"
                required
            >

        </div>


        <div class="form-group">

            <label>Unit Price</label>

            <input
                type="text"
                class="unit-price"
                value="₦0.00"
                readonly
            >

        </div>


        <button
            type="button"
            class="remove-btn"
            onclick="removeRow(this)"
        >
            Remove
        </button>

    `;

    container.appendChild(row);

    row.querySelector('.product-search').focus();

    calculateTotal();

}


// ==========================================
// REMOVE PRODUCT ROW
// ==========================================

function removeRow(button) {

    const rows = document.querySelectorAll('.sale-row');

    if (rows.length <= 1) {

        alert('At least one product row is required.');

        return;

    }

    button.closest('.sale-row').remove();

    calculateTotal();

}


// ==========================================
// CALCULATE TOTAL
// ==========================================

function calculateTotal() {

    let total = 0;

    document.querySelectorAll('.sale-row').forEach(row => {

        const productId = row.querySelector('.product-id').value;

        const quantity = Number(
            row.querySelector('.quantity-input').value
        );

        const priceField = row.querySelector('.unit-price');

        const product = products.find(
            item => Number(item.id) === Number(productId)
        );

        if (product) {

            const price = Number(product.price);

            priceField.value = formatMoney(price);

            total += price * Math.max(0, quantity);

        } else {

            priceField.value = formatMoney(0);

        }

    });

    document.getElementById('grandTotal').textContent =
        formatMoney(total);

}


// ==========================================
// SEARCH INPUT EVENTS
// ==========================================

document.addEventListener('input', function(event) {

    if (event.target.classList.contains('product-search')) {

        const row = event.target.closest('.sale-row');

        const hiddenInput = row.querySelector('.product-id');

        const selectedBox = row.querySelector('.selected-product');

        // Clear previous selection when typing again
        hiddenInput.value = '';

        selectedBox.classList.remove('show');

        searchProducts(row, event.target.value);

        calculateTotal();

    }

});


// ==========================================
// SHOW RESULTS ON FOCUS
// ==========================================

document.addEventListener('focusin', function(event) {

    if (event.target.classList.contains('product-search')) {

        const row = event.target.closest('.sale-row');

        searchProducts(row, event.target.value);

    }

});


// ==========================================
// SELECT PRODUCT FROM RESULTS
// ==========================================

document.addEventListener('click', function(event) {

    const option = event.target.closest('.product-option');

    if (option) {

        const row = option.closest('.product-field').closest('.sale-row');

        selectProduct(row, option.dataset.id);

        return;

    }

});


// ==========================================
// CLOSE SEARCH RESULTS WHEN CLICKING OUTSIDE
// ==========================================

document.addEventListener('click', function(event) {

    if (!event.target.closest('.product-field')) {

        document.querySelectorAll('.product-results').forEach(box => {

            box.classList.remove('show');

        });

    }

});


// ==========================================
// QUANTITY INPUT
// ==========================================

document.addEventListener('input', function(event) {

    if (event.target.classList.contains('quantity-input')) {

        calculateTotal();

    }

});


// ==========================================
// FORM VALIDATION
// ==========================================

document.getElementById('posForm')?.addEventListener('submit', function(event) {

    const rows = document.querySelectorAll('.sale-row');

    let valid = true;

    rows.forEach(row => {

        const productId = row.querySelector('.product-id').value;

        const quantity = Number(
            row.querySelector('.quantity-input').value
        );

        if (
            !productId ||
            quantity < 1 ||
            !Number.isInteger(quantity)
        ) {

            valid = false;

        }

    });

    if (!valid) {

        event.preventDefault();

        alert('Please search and select a valid product for every row, then enter a valid quantity.');

        return;

    }

    if (!confirm('Are you sure you want to complete this physical store sale?')) {

        event.preventDefault();

    } else {

        document.getElementById('submitBtn').disabled = true;

        document.getElementById('submitBtn').textContent =
            'Processing Sale...';

    }

});


// ==========================================
// INITIAL CALCULATION
// ==========================================

calculateTotal();

</script>

</body>
</html>
