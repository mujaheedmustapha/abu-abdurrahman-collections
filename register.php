<?php

require_once 'includes/customer_auth.php';

if (!empty($_SESSION['customer_id'])) {
    header('Location: account.php');
    exit;
}

$errors = [];

$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    customer_verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '') {
        $errors[] = 'Please enter your full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone === '') {
        $errors[] = 'Please enter your phone number.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {

        try {

            $check = $pdo->prepare("
                SELECT id FROM users
                WHERE email = ? OR phone = ?
                LIMIT 1
            ");

            $check->execute([$email, $phone]);

            if ($check->fetch()) {

                $errors[] = 'This email address or phone number is already registered.';

            } else {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (full_name, email, phone, password, role, status)
                    VALUES (?, ?, ?, ?, 'customer', 'active')
                ");

                $stmt->execute([
                    $full_name,
                    $email,
                    $phone,
                    $hashed_password
                ]);

                session_regenerate_id(true);

                $_SESSION['customer_id'] = $pdo->lastInsertId();
                $_SESSION['customer_name'] = $full_name;
                $_SESSION['customer_email'] = $email;

                unset($_SESSION['customer_csrf']);

                header('Location: account.php');
                exit;
            }

        } catch (PDOException $e) {

            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

require_once 'includes/header.php';

?>

<div class="auth-container">

    <div class="auth-box">

        <h2>Create Your Account</h2>

        <p>Join ABU-ABDURRAHMAN COLLECTIONS today.</p>

        <?php foreach ($errors as $error): ?>

            <div class="alert-error">
                <?= customer_e($error) ?>
            </div>

        <?php endforeach; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= customer_e(customer_csrf_token()) ?>"
            >

            <label>Full Name</label>

            <input
                type="text"
                name="full_name"
                value="<?= customer_e($full_name) ?>"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                value="<?= customer_e($email) ?>"
                required
            >

            <label>Phone Number</label>

            <input
                type="tel"
                name="phone"
                value="<?= customer_e($phone) ?>"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                minlength="8"
                required
            >

            <label>Confirm Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
            >

            <button type="submit" class="auth-button">
                Create Account
            </button>

        </form>

        <p class="auth-bottom">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </div>

</div>

<?php require_once 'includes/footer.php'; ?>