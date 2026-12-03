<?php

session_start();

require_once "../config/database.php";


// ==========================================
// ADMIN AUTHENTICATION
// ==========================================

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}


// ==========================================
// POST REQUEST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: reviews.php");
    exit;
}


// ==========================================
// VERIFY CSRF TOKEN
// ==========================================

if (
    !isset($_POST['csrf_token'], $_SESSION['admin_review_csrf']) ||
    !hash_equals($_SESSION['admin_review_csrf'], $_POST['csrf_token'])
) {
    die('Invalid request. Please go back and try again.');
}


// ==========================================
// GET INPUT
// ==========================================

$reviewId = (int)($_POST['review_id'] ?? 0);

$action = $_POST['action'] ?? '';


// ==========================================
// VALIDATE INPUT
// ==========================================

if ($reviewId <= 0) {
    $_SESSION['admin_review_message'] = 'Invalid review ID.';
    header("Location: reviews.php");
    exit;
}


$statusMap = [
    'approve' => 'approved',
    'reject'  => 'rejected'
];

if (!isset($statusMap[$action])) {
    $_SESSION['admin_review_message'] = 'Invalid review action.';
    header("Location: reviews.php");
    exit;
}

$newStatus = $statusMap[$action];


// ==========================================
// CHECK REVIEW EXISTS
// ==========================================

$stmt = $pdo->prepare("
    SELECT id
    FROM reviews
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$reviewId]);

$review = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$review) {

    $_SESSION['admin_review_message'] = 'Review not found.';

    header("Location: reviews.php");

    exit;
}


// ==========================================
// UPDATE REVIEW STATUS
// ==========================================

$stmt = $pdo->prepare("
    UPDATE reviews
    SET status = ?
    WHERE id = ?
");

$stmt->execute([
    $newStatus,
    $reviewId
]);


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if ($newStatus === 'approved') {

    $_SESSION['admin_review_message'] =
        'Review approved successfully. It can now appear on the product page.';

} else {

    $_SESSION['admin_review_message'] =
        'Review rejected successfully.';

}


// ==========================================
// REDIRECT
// ==========================================

header("Location: reviews.php");

exit;

?>