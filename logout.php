<?php

require_once 'includes/customer_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

customer_verify_csrf();

unset(
    $_SESSION['customer_id'],
    $_SESSION['customer_name'],
    $_SESSION['customer_email'],
    $_SESSION['customer_csrf']
);

session_regenerate_id(true);

header('Location: index.php');
exit;