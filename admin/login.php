<?php

session_start();

require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $sql = "SELECT * FROM users
            WHERE email = :email
            AND role IN ('admin', 'manager')
            AND status = 'active'
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':email' => $email
    ]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["admin_id"] = $user["id"];

        $_SESSION["admin_name"] = $user["full_name"];

        $_SESSION["admin_role"] = $user["role"];

        header("Location: dashboard.php");

        exit;

    } else {

        $error = "Invalid email or password.";

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Admin Login</title>

<style>

body {
    font-family: Arial;
    background: #f2f5f3;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

.login-box {
    background: white;
    padding: 35px;
    width: 90%;
    max-width: 400px;
    border-radius: 12px;
}

h2 {
    color: #198754;
    text-align: center;
}

input {
    width: 100%;
    padding: 13px;
    margin: 10px 0;
    border: 1px solid #ddd;
    border-radius: 6px;
    box-sizing: border-box;
}

button {
    width: 100%;
    padding: 13px;
    background: #198754;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.error {
    color: red;
    text-align: center;
}

</style>

</head>

<body>

<div class="login-box">

<h2>ABU-ABDURRAHMAN</h2>

<h3>Admin Login</h3>

<?php if ($error): ?>

<p class="error">
<?= htmlspecialchars($error) ?>
</p>

<?php endif; ?>

<form method="POST">

<input
type="email"
name="email"
placeholder="Email Address"
required
>

<input
type="password"
name="password"
placeholder="Password"
required
>

<button type="submit">
Login
</button>

</form>

</div>

</body>

</html>