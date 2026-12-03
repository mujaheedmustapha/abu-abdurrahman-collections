<?php

// ==========================================
// SESSION
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ==========================================
// STORE INFORMATION
// ==========================================

$storeName = "ABU-ABDURRAHMAN COLLECTIONS";


// ==========================================
// CUSTOMER LOGIN STATUS
// ==========================================

$isCustomerLoggedIn = !empty($_SESSION['customer_id']);


// ==========================================
// CART COUNT
// ==========================================

$cart_count = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}


// ==========================================
// WISHLIST COUNT
// ==========================================

$wishlist_count = 0;

if ($isCustomerLoggedIn && isset($pdo) && $pdo instanceof PDO) {

    try {

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM wishlists
            WHERE user_id = ?
        ");

        $stmt->execute([
            (int) $_SESSION['customer_id']
        ]);

        $wishlist_count = (int) $stmt->fetchColumn();

    } catch (PDOException $e) {

        $wishlist_count = 0;

    }

}


// ==========================================
// CUSTOMER NAME
// ==========================================

$customerName = $_SESSION['customer_name'] ?? 'Customer';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Shop quality products at Abu-Abdurrahman Collections.">

    <title>
        <?= htmlspecialchars($pageTitle ?? $storeName, ENT_QUOTES, 'UTF-8') ?>
    </title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

</head>

<body>


<!-- ==========================================
     TOP BAR
=========================================== -->

<div class="top-bar">

    <p>Welcome to ABU-ABDURRAHMAN COLLECTIONS</p>

    <p>Quality Products | Affordable Prices | Reliable Delivery</p>

</div>


<!-- ==========================================
     MAIN HEADER
=========================================== -->

<header class="main-header">

    <div class="header-container">


        <!-- LOGO -->

        <a href="index.php" class="logo">

            <span>ABU-ABDURRAHMAN</span>

            <small>COLLECTIONS</small>

        </a>


        <!-- SEARCH FORM -->

        <form action="index.php" method="GET" class="search-form">

            <input
                type="search"
                name="search"
                placeholder="Search for products, brands and more..."
                value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit">
                Search
            </button>

        </form>


        <!-- HEADER ACTIONS -->

        <div class="header-actions">

            <?php if ($isCustomerLoggedIn): ?>

                <a href="account.php">
                    My Account
                </a>

            <?php else: ?>

                <a href="login.php">
                    Login
                </a>

                <a href="register.php">
                    Register
                </a>

            <?php endif; ?>


            <a href="cart.php">
                Cart 🛒 (<?= $cart_count ?>)
            </a>

        </div>

    </div>

</header>


<!-- ==========================================
     HAMBURGER NAVIGATION
=========================================== -->

<nav class="navigation hamburger-navigation">

    <div class="nav-container">


        <!-- HAMBURGER BUTTON -->

        <button
            type="button"
            class="hamburger-button"
            id="hamburgerButton"
            aria-label="Open navigation menu"
            aria-expanded="false"
            aria-controls="hamburgerMenu"
        >

            <span></span>
            <span></span>
            <span></span>

        </button>


        <span class="menu-label">
            MENU
        </span>


        <!-- MENU PANEL -->

        <div class="hamburger-menu" id="hamburgerMenu">


            <!-- MAIN NAVIGATION -->

            <div class="menu-section">

                <h4>MAIN MENU</h4>

                <a href="index.php">
                    🏠 Home
                </a>

                <a href="index.php#categories">
                    📂 Shop by Categories
                </a>

                <a href="index.php#products">
                    🛍️ All Products
                </a>

                <a href="about.php">
                    ℹ️ About Us
                </a>

                <a href="contact.php">
                    📞 Contact Us
                </a>

            </div>


            <!-- CUSTOMER SERVICES -->

            <div class="menu-section">

                <h4>CUSTOMER SERVICE</h4>

                <a href="delivery.php">
                    🚚 Delivery Information
                </a>

                <a href="return_policy.php">
                    🔄 Return Policy
                </a>

                <a href="privacy_policy.php">
                    🔒 Privacy Policy
                </a>

                <a href="https://wa.me/2349014415927"
                   target="_blank"
                   rel="noopener noreferrer">
                    💬 WhatsApp Support
                </a>

            </div>


            <!-- CUSTOMER ACCOUNT -->

            <div class="menu-section">

                <h4>MY ACCOUNT</h4>

                <?php if ($isCustomerLoggedIn): ?>

                    <a href="account.php">
                        👤 My Account
                    </a>

                    <a href="my_orders.php">
                        📦 My Orders
                    </a>

                    <a href="wishlist.php">
                        ♥ Wishlist (<?= $wishlist_count ?>)
                    </a>

                    <a href="cart.php">
                        🛒 Shopping Cart (<?= $cart_count ?>)
                    </a>

                    <form method="POST"
                          action="logout.php"
                          class="menu-logout-form">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(customer_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <button type="submit">
                            🚪 Logout
                        </button>

                    </form>

                <?php else: ?>

                    <a href="login.php">
                        🔑 Login
                    </a>

                    <a href="register.php">
                        ✍️ Create Account
                    </a>

                    <a href="login.php">
                        ♥ Wishlist
                    </a>

                    <a href="cart.php">
                        🛒 Shopping Cart (<?= $cart_count ?>)
                    </a>

                <?php endif; ?>

            </div>


            <!-- ADMIN -->

            <div class="menu-section">

                <h4>ADMINISTRATION</h4>

                <a href="admin/login.php">
                    ⚙️ Admin Login
                </a>

            </div>


            <!-- MENU FOOTER -->

            <div class="menu-footer">

                <strong>ABU-ABDURRAHMAN COLLECTIONS</strong>

                <small>Shop Smart. Live Better.</small>

            </div>


        </div>

    </div>

</nav>


<!-- ==========================================
     HAMBURGER MENU CSS
=========================================== -->

<style>

/* ==========================================
   HEADER ACCOUNT
=========================================== */

.header-account {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}


/* ==========================================
   HEADER ACTIONS
=========================================== */

.header-actions {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}


/* ==========================================
   LOGOUT FORM
=========================================== */

.header-logout-form,
.menu-logout-form {
    display: inline-block;
    margin: 0;
}


.header-logout-button {
    background: transparent;
    border: none;
    color: inherit;
    font-family: inherit;
    font-size: inherit;
    font-weight: 500;
    cursor: pointer;
    padding: 5px;
}


.header-logout-button:hover {
    color: #198754;
}


/* ==========================================
   WISHLIST
=========================================== */

.header-wishlist-link {
    font-weight: 600;
    transition: color 0.3s ease;
}

.header-wishlist-link:hover {
    color: #198754;
}


/* ==========================================
   HAMBURGER NAVIGATION
=========================================== */

.hamburger-navigation {
    position: relative;
    z-index: 1000;
}


.hamburger-navigation .nav-container {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    padding-top: 10px;
    padding-bottom: 10px;
}


/* ==========================================
   HAMBURGER BUTTON
=========================================== */

.hamburger-button {
    width: 45px;
    height: 42px;
    padding: 8px;
    border: none;
    border-radius: 6px;
    background: #ffffff;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 6px;
    transition: background 0.3s ease;
}


.hamburger-button:hover {
    background: #e8f2e9;
}


.hamburger-button span {
    display: block;
    width: 25px;
    height: 3px;
    background: #198754;
    border-radius: 5px;
    transition: all 0.3s ease;
}


/* ANIMATION WHEN OPEN */

.hamburger-button.active span:nth-child(1) {
    transform: translateY(9px) rotate(45deg);
}

.hamburger-button.active span:nth-child(2) {
    opacity: 0;
}

.hamburger-button.active span:nth-child(3) {
    transform: translateY(-9px) rotate(-45deg);
}


/* MENU LABEL */

.menu-label {
    font-weight: 700;
    font-size: 14px;
    letter-spacing: 1px;
    color: #ffffff;
}


/* ==========================================
   HAMBURGER MENU PANEL
=========================================== */

.hamburger-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    width: 320px;
    max-width: calc(100vw - 30px);
    max-height: 75vh;
    overflow-y: auto;
    background: #ffffff;
    border-radius: 8px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
    padding: 15px;
    z-index: 9999;
    border-top: 4px solid #198754;
}


.hamburger-menu.show {
    display: block;
}


/* ==========================================
   MENU SECTIONS
=========================================== */

.menu-section {
    padding: 10px 0;
    border-bottom: 1px solid #eeeeee;
}


.menu-section h4 {
    color: #198754;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;
    margin: 0 0 8px;
}


.hamburger-menu .menu-section a {
    display: block;
    padding: 10px;
    color: #333333;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    border-radius: 5px;
    transition: all 0.2s ease;
}


.hamburger-menu .menu-section a:hover {
    background: #eaf5ed;
    color: #198754;
    padding-left: 16px;
}


/* ==========================================
   MENU LOGOUT BUTTON
=========================================== */

.menu-logout-form button {
    width: 100%;
    display: block;
    padding: 10px;
    text-align: left;
    background: transparent;
    border: none;
    border-radius: 5px;
    color: #c0392b;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}


.menu-logout-form button:hover {
    background: #fff0ef;
}


/* ==========================================
   MENU FOOTER
=========================================== */

.menu-footer {
    padding: 15px 5px 5px;
    text-align: center;
}


.menu-footer strong {
    display: block;
    color: #198754;
    font-size: 12px;
}


.menu-footer small {
    display: block;
    color: #777777;
    font-size: 11px;
    margin-top: 4px;
}


/* ==========================================
   MOBILE RESPONSIVENESS
=========================================== */

@media (max-width: 768px) {

    .header-container {
        flex-wrap: wrap;
    }

    .header-actions {
        justify-content: center;
        width: 100%;
    }

    .search-form {
        width: 100%;
    }

    .hamburger-navigation .nav-container {
        justify-content: flex-start;
    }

    .hamburger-menu {
        width: 300px;
    }

}

</style>


<!-- ==========================================
     HAMBURGER MENU JAVASCRIPT
=========================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const hamburgerButton = document.getElementById('hamburgerButton');

    const hamburgerMenu = document.getElementById('hamburgerMenu');


    if (!hamburgerButton || !hamburgerMenu) {
        return;
    }


    // OPEN AND CLOSE MENU

    hamburgerButton.addEventListener('click', function (event) {

        event.stopPropagation();

        const isOpen = hamburgerMenu.classList.toggle('show');

        hamburgerButton.classList.toggle('active', isOpen);

        hamburgerButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

        hamburgerButton.setAttribute(
            'aria-label',
            isOpen ? 'Close navigation menu' : 'Open navigation menu'
        );

    });


    // CLOSE MENU WHEN A LINK IS CLICKED

    hamburgerMenu.querySelectorAll('a').forEach(function (link) {

        link.addEventListener('click', function () {

            hamburgerMenu.classList.remove('show');

            hamburgerButton.classList.remove('active');

            hamburgerButton.setAttribute('aria-expanded', 'false');

        });

    });


    // CLOSE MENU WHEN CLICKING OUTSIDE

    document.addEventListener('click', function (event) {

        if (
            !hamburgerMenu.contains(event.target) &&
            !hamburgerButton.contains(event.target)
        ) {

            hamburgerMenu.classList.remove('show');

            hamburgerButton.classList.remove('active');

            hamburgerButton.setAttribute('aria-expanded', 'false');

        }

    });


    // CLOSE MENU WITH ESCAPE KEY

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {

            hamburgerMenu.classList.remove('show');

            hamburgerButton.classList.remove('active');

            hamburgerButton.setAttribute('aria-expanded', 'false');

        }

    });

});

</script>
