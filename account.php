<?php

require_once 'includes/customer_auth.php';

require_customer();

// ==========================================
// GET CUSTOMER INFORMATION
// ==========================================

$stmt = $pdo->prepare("
    SELECT id, full_name, email, phone
    FROM users
    WHERE id = ? AND role = 'customer'
    LIMIT 1
");

$stmt->execute([$_SESSION['customer_id']]);

$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    session_unset();
    session_destroy();

    header('Location: login.php');
    exit;
}


// ==========================================
// INITIALIZE VARIABLES
// ==========================================

$success = '';
$error = '';

$form = $customer;


// ==========================================
// UPDATE PROFILE
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');

    $csrf = $_POST['csrf_token'] ?? '';

    // CSRF VALIDATION
    if (
        empty($csrf) ||
        !hash_equals(customer_csrf_token(), $csrf)
    ) {

        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (
        empty($form['full_name']) ||
        empty($form['email']) ||
        empty($form['phone'])
    ) {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($form['full_name']) > 150) {

        $error = "Full name is too long.";

    } elseif (strlen($form['phone']) > 25) {

        $error = "Phone number is too long.";

    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $form['phone'])) {

        $error = "Please enter a valid phone number.";

    } else {

        try {

            // ==================================
            // CHECK DUPLICATE EMAIL
            // ==================================

            $stmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                AND id != ?
                LIMIT 1
            ");

            $stmt->execute([
                $form['email'],
                $_SESSION['customer_id']
            ]);

            $existingEmail = $stmt->fetchColumn();


            if ($existingEmail) {

                $error = "This email address is already registered. Please use another email.";

            } else {

                // ==================================
                // CHECK DUPLICATE PHONE
                // ==================================

                $stmt = $pdo->prepare("
                    SELECT id
                    FROM users
                    WHERE phone = ?
                    AND id != ?
                    LIMIT 1
                ");

                $stmt->execute([
                    $form['phone'],
                    $_SESSION['customer_id']
                ]);

                $existingPhone = $stmt->fetchColumn();


                if ($existingPhone) {

                    $error = "This phone number is already registered. Please use another number.";

                } else {

                    // ==================================
                    // UPDATE CUSTOMER PROFILE
                    // ==================================

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET
                            full_name = ?,
                            email = ?,
                            phone = ?
                        WHERE id = ?
                        AND role = 'customer'
                    ");

                    $stmt->execute([
                        $form['full_name'],
                        $form['email'],
                        $form['phone'],
                        $_SESSION['customer_id']
                    ]);

                    header('Location: account.php?updated=1');
                    exit;

                }

            }

        } catch (PDOException $e) {

            // HANDLE DUPLICATE DATABASE ENTRIES
            if ($e->getCode() === '23000') {

                $error = "This email or phone number is already registered. Please use different details.";

            } else {

                $error = "Unable to update your profile. Please try again.";

                // Record technical error privately in PHP error log
                error_log($e->getMessage());

            }

        }

    }

}


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (isset($_GET['updated']) && $_GET['updated'] == '1') {

    $success = "Your profile has been updated successfully.";

}


// ==========================================
// REFRESH CUSTOMER INFORMATION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $stmt = $pdo->prepare("
        SELECT id, full_name, email, phone
        FROM users
        WHERE id = ?
        AND role = 'customer'
        LIMIT 1
    ");

    $stmt->execute([$_SESSION['customer_id']]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    $form = $customer;

}


// ==========================================
// HEADER
// ==========================================

require_once 'includes/header.php';

?>


<div class="account-container">

    <div class="account-box">

        <h2>My Account</h2>

        <h3>
            Welcome, <?= customer_e($customer['full_name']) ?>!
        </h3>

        <p>You are now logged in to your shopping account.</p>

        <hr>


        <!-- SUCCESS MESSAGE -->

        <?php if ($success): ?>

            <div class="success-message">
                <?= customer_e($success) ?>
            </div>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->

        <?php if ($error): ?>

            <div class="error-message">
                <?= customer_e($error) ?>
            </div>

        <?php endif; ?>


        <!-- ==================================
             MY PROFILE
        =================================== -->

        <h3>My Profile</h3>

        <form method="POST" action="account.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= customer_e(customer_csrf_token()) ?>"
            >


            <div class="profile-field">

                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    value="<?= customer_e($form['full_name']) ?>"
                    maxlength="150"
                    required
                >

            </div>


            <div class="profile-field">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?= customer_e($form['email']) ?>"
                    required
                >

            </div>


            <div class="profile-field">

                <label>Phone Number</label>

                <input
                    type="tel"
                    name="phone"
                    value="<?= customer_e($form['phone']) ?>"
                    maxlength="25"
                    required
                >

            </div>


            <button type="submit" class="update-profile-button">
                Update Profile
            </button>

        </form>


        <hr>


        <!-- ==================================
             SHOPPING ACTIVITIES
        =================================== -->

        <h3>My Shopping Activities</h3>

        <div class="account-links">

            <a href="index.php">
                Continue Shopping
            </a>

            <a href="cart.php">
                My Shopping Cart
            </a>

            <a href="my_orders.php">
                My Orders
            </a>

            <form method="POST" action="logout.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= customer_e(customer_csrf_token()) ?>"
                >

                <button type="submit" class="logout-button">
                    Logout
                </button>

            </form>

        </div>

    </div>

</div>


<!-- ======================================
     PROFILE PAGE STYLING
======================================= -->

<style>

.profile-field {
    margin-bottom: 18px;
}

.profile-field label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

.profile-field input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-sizing: border-box;
    font-size: 15px;
}

.update-profile-button {
    background: #198754;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

.update-profile-button:hover {
    background: #146c43;
}

.success-message {
    background: #d1e7dd;
    color: #0f5132;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.error-message {
    background: #f8d7da;
    color: #842029;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

</style>


<?php require_once 'includes/footer.php'; ?>