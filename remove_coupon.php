<?php

require_once 'includes/customer_auth.php';

require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php");
    exit;
}

customer_verify_csrf();

unset($_SESSION['applied_coupon']);

$_SESSION['coupon_message'] = [
    'type' => 'success',
    'text' => 'Coupon removed successfully.'
];

header("Location: checkout.php");
exit;