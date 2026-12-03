<?php

require_once 'includes/customer_auth.php';

if (!empty($_SESSION['customer_id'])) {
    header('Location: account.php');
    exit;
}

$error = '';
$login_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    customer_verify_csrf();

    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login_input === '' || $password === '') {

        $error = 'Please enter your login details.';

    } else {

        $stmt = $pdo->prepare("
            SELECT id, full_name, email, password
            FROM users
            WHERE (email = :email OR phone = :phone)
            AND role = 'customer'
            AND status = 'active'
            LIMIT 1
        ");

        $stmt->execute([
            ':email' => $login_input,
            ':phone' => $login_input
        ]);

        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $customer &&
            password_verify($password, $customer['password'])
        ) {

            session_regenerate_id(true);

            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['full_name'];
            $_SESSION['customer_email'] = $customer['email'];

            unset($_SESSION['customer_csrf']);

            header('Location: account.php');
            exit;

        } else {

            $error = 'Incorrect login details or account unavailable.';
        }
    }
}

require_once 'includes/header.php';

?>

<div class="auth-container">

    <div class="auth-box">

        <h2>Customer Login</h2>

        <p>Welcome back to ABU-ABDURRAHMAN COLLECTIONS.</p>

        <?php if ($error): ?>

            <div class="alert-error">
                <?= customer_e($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= customer_e(customer_csrf_token()) ?>"
            >

            <label>Email Address or Phone Number</label>

            <input
                type="text"
                name="login_input"
                value="<?= customer_e($login_input) ?>"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                required
            >

            <button type="submit" class="auth-button">
                Login
            </button>

        </form>

        <p class="auth-bottom">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

    </div>

</div>

<?php require_once 'includes/footer.php'; ?>