<?php

require_once 'includes/customer_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

customer_verify_csrf();

$product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if ($product_id && isset($_SESSION['cart'][$product_id])) {

    unset($_SESSION['cart'][$product_id]);

}

header('Location: cart.php');
exit;