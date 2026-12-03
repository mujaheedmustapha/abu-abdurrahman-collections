<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

function redirectWithError($message, $orderId = 0) {

    $_SESSION['order_status_error'] = $message;

    if ($orderId > 0) {
        header("Location: manage_order_status.php?id=" . $orderId);
    } else {
        header("Location: orders.php");
    }

    exit;
}


// Only POST requests

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: orders.php");
    exit;
}


// Validate order ID

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    redirectWithError("Invalid order selected.");
}


// Validate CSRF token

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['admin_csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['admin_csrf_token'], $token)
) {
    redirectWithError("Security verification failed.", $orderId);
}


// Validate status

$allowedStatuses = [
    'pending',
    'confirmed',
    'processing',
    'shipped',
    'delivered',
    'cancelled'
];

$newStatus = $_POST['order_status'] ?? '';

if (!in_array($newStatus, $allowedStatuses, true)) {
    redirectWithError("Invalid order status.", $orderId);
}


// Confirm order exists

$stmt = $pdo->prepare("
    SELECT id
    FROM orders
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$orderId]);

if (!$stmt->fetchColumn()) {
    redirectWithError("Order not found.", $orderId);
}


// Update order status

$stmt = $pdo->prepare("
    UPDATE orders
    SET order_status = ?
    WHERE id = ?
");

$stmt->execute([
    $newStatus,
    $orderId
]);


$_SESSION['order_status_success'] =
    "Order status successfully updated to " . ucfirst($newStatus) . ".";


header("Location: manage_order_status.php?id=" . $orderId);
exit;