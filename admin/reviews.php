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
// CSRF TOKEN
// ==========================================

if (empty($_SESSION['admin_review_csrf'])) {
    $_SESSION['admin_review_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['admin_review_csrf'];


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function review_e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}


// ==========================================
// REVIEW STATUS OPTIONS
// ==========================================

$reviewStatuses = [
    'pending',
    'approved',
    'rejected'
];


// ==========================================
// SEARCH AND FILTERS
// ==========================================

$search = trim($_GET['search'] ?? '');

$status = trim($_GET['status'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;

$offset = ($page - 1) * $limit;


if (!in_array($status, $reviewStatuses, true)) {
    $status = '';
}


// ==========================================
// BUILD SQL CONDITIONS
// ==========================================

$where = [];

$params = [];

if ($search !== '') {

    $where[] = "(
        u.full_name LIKE :search
        OR p.product_name LIKE :search
        OR r.comment LIKE :search
    )";

    $params[':search'] = '%' . $search . '%';
}


if ($status !== '') {

    $where[] = "r.status = :status";

    $params[':status'] = $status;
}


$whereSQL = '';

if (!empty($where)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}


// ==========================================
// REVIEW STATISTICS
// ==========================================

$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_reviews,

        COALESCE(SUM(status = 'pending'), 0)
        AS pending_reviews,

        COALESCE(SUM(status = 'approved'), 0)
        AS approved_reviews,

        COALESCE(SUM(status = 'rejected'), 0)
        AS rejected_reviews,

        COALESCE(AVG(rating), 0)
        AS average_rating

    FROM reviews
");

$statistics = $stmt->fetch(PDO::FETCH_ASSOC);


// ==========================================
// COUNT FILTERED REVIEWS
// ==========================================

$countSQL = "
    SELECT COUNT(*)

    FROM reviews r

    LEFT JOIN users u ON r.user_id = u.id

    LEFT JOIN products p ON r.product_id = p.id

    $whereSQL
";

$countStmt = $pdo->prepare($countSQL);

$countStmt->execute($params);

$totalFilteredReviews = (int)$countStmt->fetchColumn();

$totalPages = max(
    1,
    (int)ceil($totalFilteredReviews / $limit)
);


// ==========================================
// FETCH REVIEWS
// ==========================================

$sql = "
    SELECT
        r.id,
        r.user_id,
        r.product_id,
        r.rating,
        r.comment,
        r.status,
        r.created_at,

        u.full_name AS customer_name,

        p.product_name

    FROM reviews r

    LEFT JOIN users u ON r.user_id = u.id

    LEFT JOIN products p ON r.product_id = p.id

    $whereSQL

    ORDER BY
        CASE
            WHEN r.status = 'pending' THEN 0
            ELSE 1
        END,

        r.created_at DESC

    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);


foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);

$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// STATUS BADGE CLASS
// ==========================================

function reviewStatusClass($status) {

    $classes = [
        'pending'  => 'pending',
        'approved' => 'approved',
        'rejected' => 'rejected'
    ];

    return $classes[$status] ?? 'pending';
}


// ==========================================
// PAGINATION URL
// ==========================================

function reviewPaginationURL($pageNumber) {

    $query = $_GET;

    $query['page'] = $pageNumber;

    return '?' . http_build_query($query);
}


// ==========================================
// FLASH MESSAGE
// ==========================================

$message = $_SESSION['admin_review_message'] ?? '';

unset($_SESSION['admin_review_message']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Reviews | Admin</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7f5;
    color: #333;
}


/* HEADER */

.header {
    background: #126b3a;
    color: white;
    padding: 18px 25px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    flex-wrap: wrap;
    gap: 12px;
}

.header h2 {
    font-size: 22px;
}

.header a {
    color: white;
    text-decoration: none;
    background: #198754;
    padding: 10px 16px;
    border-radius: 5px;
    font-size: 14px;
}


/* CONTAINER */

.container {
    max-width: 1400px;
    margin: auto;
    padding: 25px;
}

.page-title {
    margin-bottom: 20px;
}

.page-title h2 {
    color: #126b3a;
    margin-bottom: 7px;
}

.page-title p {
    color: #777;
    font-size: 14px;
}


/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    border-left: 4px solid #198754;
}

.stat-card h4 {
    color: #777;
    font-size: 13px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 27px;
    color: #126b3a;
}

.pending-card {
    border-left-color: #ffc107;
}

.approved-card {
    border-left-color: #198754;
}

.rejected-card {
    border-left-color: #dc3545;
}

.rating-card {
    border-left-color: #f0ad4e;
}


/* MESSAGE */

.message {
    padding: 13px 16px;
    background: #d1e7dd;
    color: #0f5132;
    border-radius: 6px;
    margin-bottom: 20px;
}


/* FILTER */

.filter-box {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.filter-box h3 {
    color: #126b3a;
    margin-bottom: 15px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto auto;
    gap: 10px;
}

.filter-form input,
.filter-form select {
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 5px;
    width: 100%;
    background: white;
}

.btn {
    padding: 11px 17px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    text-align: center;
    font-size: 14px;
}

.btn-search {
    background: #198754;
    color: white;
}

.btn-reset {
    background: #6c757d;
    color: white;
}


/* TABLE */

.table-box {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    flex-wrap: wrap;
    gap: 10px;
}

.table-heading h3 {
    color: #126b3a;
}

.table-heading span {
    color: #777;
    font-size: 13px;
}

.table-responsive {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th {
    background: #eaf4ee;
    color: #126b3a;
    padding: 13px 10px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 13px 10px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
    vertical-align: top;
}

tr:hover {
    background: #fafafa;
}


/* REVIEW DETAILS */

.customer-name {
    font-weight: bold;
    margin-bottom: 5px;
}

.product-name {
    color: #126b3a;
    font-weight: bold;
}

.rating {
    color: #f0ad4e;
    font-size: 17px;
    letter-spacing: 2px;
    white-space: nowrap;
}

.comment {
    max-width: 300px;
    line-height: 1.6;
    color: #555;
    overflow-wrap: anywhere;
}


/* BADGES */

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    text-transform: capitalize;
    white-space: nowrap;
}

.badge.pending {
    background: #fff3cd;
    color: #856404;
}

.badge.approved {
    background: #d1e7dd;
    color: #0f5132;
}

.badge.rejected {
    background: #f8d7da;
    color: #842029;
}


/* ACTION BUTTONS */

.action-form {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.action-btn {
    padding: 7px 10px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    color: white;
    font-size: 11px;
}

.approve-btn {
    background: #198754;
}

.reject-btn {
    background: #dc3545;
}


/* EMPTY STATE */

.empty-state {
    text-align: center;
    padding: 45px 15px;
    color: #777;
}

.empty-state h3 {
    color: #126b3a;
    margin-bottom: 10px;
}


/* PAGINATION */

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.pagination a,
.pagination span {
    padding: 9px 13px;
    border-radius: 5px;
    text-decoration: none;
    border: 1px solid #ddd;
    color: #126b3a;
    font-size: 13px;
}

.pagination a:hover,
.pagination .active {
    background: #126b3a;
    color: white;
    border-color: #126b3a;
}

.pagination .disabled {
    color: #aaa;
    background: #f5f5f5;
}


/* FOOTER */

.footer {
    text-align: center;
    padding: 25px;
    color: #888;
    font-size: 13px;
}


/* RESPONSIVE */

@media(max-width: 1000px) {

    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .filter-form {
        grid-template-columns: 1fr 1fr;
    }

}

@media(max-width: 600px) {

    .container {
        padding: 15px;
    }

    .header {
        padding: 15px;
    }

    .header h2 {
        font-size: 18px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .stat-card {
        padding: 15px;
    }

    .stat-card h2 {
        font-size: 22px;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .table-box {
        padding: 12px;
    }

}

</style>

</head>

<body>


<!-- HEADER -->

<div class="header">

    <h2>ABU-ABDURRAHMAN COLLECTIONS</h2>

    <div>
        <a href="dashboard.php">Admin Dashboard</a>
    </div>

</div>


<div class="container">


    <!-- PAGE TITLE -->

    <div class="page-title">

        <h2>Review Management</h2>

        <p>
            View, approve and reject customer product reviews.
        </p>

    </div>


    <?php if ($message !== ''): ?>

        <div class="message">
            <?= review_e($message) ?>
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">

            <h4>Total Reviews</h4>

            <h2>
                <?= number_format($statistics['total_reviews']) ?>
            </h2>

        </div>


        <div class="stat-card pending-card">

            <h4>Pending Reviews</h4>

            <h2>
                <?= number_format($statistics['pending_reviews']) ?>
            </h2>

        </div>


        <div class="stat-card approved-card">

            <h4>Approved Reviews</h4>

            <h2>
                <?= number_format($statistics['approved_reviews']) ?>
            </h2>

        </div>


        <div class="stat-card rejected-card">

            <h4>Rejected Reviews</h4>

            <h2>
                <?= number_format($statistics['rejected_reviews']) ?>
            </h2>

        </div>


        <div class="stat-card rating-card">

            <h4>Average Rating</h4>

            <h2>
                <?= number_format((float)$statistics['average_rating'], 1) ?> ★
            </h2>

        </div>

    </div>


    <!-- SEARCH AND FILTER -->

    <div class="filter-box">

        <h3>Search and Filter Reviews</h3>

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search customer, product or comment..."
                value="<?= review_e($search) ?>"
            >


            <select name="status">

                <option value="">All Review Status</option>

                <?php foreach ($reviewStatuses as $reviewStatus): ?>

                    <option
                        value="<?= review_e($reviewStatus) ?>"
                        <?= $status === $reviewStatus ? 'selected' : '' ?>
                    >
                        <?= ucfirst($reviewStatus) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <button type="submit" class="btn btn-search">
                Search
            </button>


            <a href="reviews.php" class="btn btn-reset">
                Reset
            </a>

        </form>

    </div>


    <!-- REVIEWS TABLE -->

    <div class="table-box">

        <div class="table-heading">

            <h3>Customer Reviews</h3>

            <span>
                <?= number_format($totalFilteredReviews) ?> review(s) found
            </span>

        </div>


        <?php if (!empty($reviews)): ?>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Customer</th>

                            <th>Product</th>

                            <th>Rating</th>

                            <th>Comment</th>

                            <th>Status</th>

                            <th>Date</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php

                    $counter = $offset + 1;

                    foreach ($reviews as $review):

                    ?>

                        <tr>

                            <td>
                                <?= $counter++ ?>
                            </td>


                            <td>

                                <div class="customer-name">

                                    <?= review_e($review['customer_name'] ?? 'Unknown Customer') ?>

                                </div>

                                <small>
                                    Customer ID: <?= (int)$review['user_id'] ?>
                                </small>

                            </td>


                            <td>

                                <span class="product-name">

                                    <?= review_e($review['product_name'] ?? 'Product Unavailable') ?>

                                </span>

                            </td>


                            <td>

                                <span class="rating">

                                    <?= str_repeat('★', (int)$review['rating']) ?>

                                    <?= str_repeat('☆', 5 - (int)$review['rating']) ?>

                                </span>

                                <br>

                                <small>
                                    <?= (int)$review['rating'] ?>/5
                                </small>

                            </td>


                            <td>

                                <div class="comment">

                                    <?= nl2br(review_e($review['comment'] ?? 'No comment provided')) ?>

                                </div>

                            </td>


                            <td>

                                <span class="badge <?= review_e(reviewStatusClass($review['status'])) ?>">

                                    <?= review_e($review['status']) ?>

                                </span>

                            </td>


                            <td>

                                <?= date('d M Y', strtotime($review['created_at'])) ?>

                                <br>

                                <small style="color:#888;">

                                    <?= date('h:i A', strtotime($review['created_at'])) ?>

                                </small>

                            </td>


                            <td>

                                <form
                                    method="POST"
                                    action="update_review.php"
                                    class="action-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= review_e($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="review_id"
                                        value="<?= (int)$review['id'] ?>"
                                    >


                                    <?php if ($review['status'] !== 'approved'): ?>

                                        <button
                                            type="submit"
                                            name="action"
                                            value="approve"
                                            class="action-btn approve-btn"
                                            onclick="return confirm('Approve this review?')"
                                        >
                                            Approve
                                        </button>

                                    <?php endif; ?>


                                    <?php if ($review['status'] !== 'rejected'): ?>

                                        <button
                                            type="submit"
                                            name="action"
                                            value="reject"
                                            class="action-btn reject-btn"
                                            onclick="return confirm('Reject this review?')"
                                        >
                                            Reject
                                        </button>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


            <!-- PAGINATION -->

            <?php if ($totalPages > 1): ?>

                <div class="pagination">


                    <?php if ($page > 1): ?>

                        <a href="<?= review_e(reviewPaginationURL($page - 1)) ?>">
                            Previous
                        </a>

                    <?php else: ?>

                        <span class="disabled">Previous</span>

                    <?php endif; ?>


                    <?php

                    $startPage = max(1, $page - 2);

                    $endPage = min($totalPages, $page + 2);

                    for ($i = $startPage; $i <= $endPage; $i++):

                    ?>

                        <?php if ($i === $page): ?>

                            <span class="active">
                                <?= $i ?>
                            </span>

                        <?php else: ?>

                            <a href="<?= review_e(reviewPaginationURL($i)) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>


                    <?php if ($page < $totalPages): ?>

                        <a href="<?= review_e(reviewPaginationURL($page + 1)) ?>">
                            Next
                        </a>

                    <?php else: ?>

                        <span class="disabled">Next</span>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


        <?php else: ?>

            <div class="empty-state">

                <h3>No Reviews Found</h3>

                <p>
                    There are no reviews matching your search or filter.
                </p>

            </div>

        <?php endif; ?>

    </div>

</div>


<!-- FOOTER -->

<div class="footer">

    &copy; <?= date('Y') ?> ABU-ABDURRAHMAN COLLECTIONS.

    All Rights Reserved.

</div>


</body>

</html>