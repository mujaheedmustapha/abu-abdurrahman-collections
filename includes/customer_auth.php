<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Escape output
function customer_e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
function customer_csrf_token() {
    if (empty($_SESSION['customer_csrf'])) {
        $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['customer_csrf'];
}

// Verify CSRF token
function customer_verify_csrf() {
    if (
        !isset($_POST['csrf_token'], $_SESSION['customer_csrf']) ||
        !hash_equals($_SESSION['customer_csrf'], $_POST['csrf_token'])
    ) {
        die('Invalid request. Please go back and try again.');
    }
}

// Check customer login
function require_customer() {
    if (empty($_SESSION['customer_id'])) {
        header('Location: login.php');
        exit;
    }
}