<?php
require_once '../config/db.php';
start_secure_session();

// Enforce Admin privileges
if (!isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

// 1. UPDATE ORDER STATUS SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && $editId > 0) {
    $status = isset($_POST['status']) ? $_POST['status'] : 'Pending';

    if (!in_array($status, ['Pending', 'Shipped', 'Delivered', 'Cancelled'])) {
        $error = 'Invalid order status selected.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $editId]);
            header("Location: orders.php?success_msg=Order+status+updated+successfully");
            exit;
        } catch (\Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Success message
if (isset($_GET['success_msg'])) {
    $success = htmlspecialchars($_GET['success_msg']);
}

// Fetch order details if viewing/editing
$selectedOrder = null;
$orderItems = [];
if ($editId > 0) {
    try {
        // Fetch order details
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as customer_name, u.email as customer_email
            FROM orders o
            INNER JOIN users u ON o.user_id = u.id
            WHERE o.id = ?
        ");
        $stmt->execute([$editId]);
        $selectedOrder = $stmt->fetch();

        if ($selectedOrder) {
            // Fetch ordered items
            $itemsStmt = $pdo->prepare("
                SELECT oi.quantity, oi.price, b.title, b.author
                FROM order_items oi
                INNER JOIN books b ON oi.book_id = b.id
                WHERE oi.order_id = ?
            ");
            $itemsStmt->execute([$editId]);
            $orderItems = $itemsStmt->fetchAll();
        } else {
            $error = 'Order not found.';
        }
    } catch (\Exception $e) {
        $error = 'Failed to load order data.';
    }
}

// Paginated orders listing
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    $countStmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $totalOrders = $countStmt->fetchColumn();
    $totalPages = ceil($totalOrders / $limit);
    if ($totalPages < 1) $totalPages = 1;
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $limit;

    $ordersStmt = $pdo->query("
        SELECT o.id, o.total_price, o.status, o.created_at, u.name as customer_name
        FROM orders o
        INNER JOIN users u ON o.user_id = u.id
        ORDER BY o.id DESC
        LIMIT $limit OFFSET $offset
    ");
    $orders = $ordersStmt->fetchAll();
} catch (\Exception $e) {
    die("Database error loading orders.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore Admin — Orders Pipeline</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        main { flex: 1; padding: 3rem 0; }
        .crud-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 1.75rem 1.5rem; margin-bottom: 2rem;
        }
    </style>
</head>
<body>

<div class="glow-bg">
    <div class="glow-circle glow-indigo"></div>
    <div class="glow-circle glow-amber"></div>
</div>

<!-- ================= NAVBAR ================= -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-bookstore sticky-top">
    <div class="container">
        <a class="navbar-brand" href="../index.php">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="me-1"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 2v20"/></svg>
            Book<span>Store</span> <small class="text-muted ms-2" style="font-size:0.75rem; font-weight:normal;">Control Panel</small>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="books.php">Manage Books</a></li>
                <li class="nav-item"><a class="nav-link" href="categories.php">Categories</a></li>
                <li class="nav-item"><a class="nav-link active" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">Users</a></li>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <a href="../index.php" class="btn-custom btn-custom-ghost">View Site</a>
                <a href="../logout.php" class="btn-custom btn-custom-danger">Sign out</a>
            </div>
        </div>
    </div>
</nav>

<!-- ================= MAIN CONTENT ================= -->
<main class="container">
    
    <div class="mb-4">
        <h1>Orders Pipeline</h1>
        <p class="text-muted">Process customer checkouts, dispatch shipments, or manage invoice cancellations.</p>
    </div>

    <!-- Alert banners -->
    <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="alert" style="border-radius:9px;">
            <?= $success ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert" style="border-radius:9px;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- Order details & status editor panel -->
        <div class="col-lg-4">
            <?php if ($selectedOrder): 
                $statusClass = 'pending';
                switch (strtolower($selectedOrder['status'])) {
                    case 'shipped': $statusClass = 'shipped'; break;
                    case 'delivered': $statusClass = 'delivered'; break;
                    case 'cancelled': $statusClass = 'cancelled'; break;
                }
            ?>
                <div class="crud-card">
                    <h3 class="mb-3" style="font-size:1.25rem;">Manage Order #<?= $selectedOrder['id'] ?></h3>
                    
                    <div class="mb-3" style="font-size:0.88rem;">
                        <span class="text-muted d-block" style="font-size:0.72rem; text-transform:uppercase;">Customer</span>
                        <strong><?= htmlspecialchars($selectedOrder['customer_name']) ?></strong> (<?= htmlspecialchars($selectedOrder['customer_email']) ?>)
                    </div>

                    <div class="mb-3" style="font-size:0.88rem;">
                        <span class="text-muted d-block" style="font-size:0.72rem; text-transform:uppercase;">Date Placed</span>
                        <strong><?= date('F j, Y - g:i a', strtotime($selectedOrder['created_at'])) ?></strong>
                    </div>

                    <div class="mb-3" style="font-size:0.88rem;">
                        <span class="text-muted d-block" style="font-size:0.72rem; text-transform:uppercase;">Delivery Address</span>
                        <strong><?= htmlspecialchars($selectedOrder['shipping_address']) ?></strong>
                    </div>

                    <div class="mb-4" style="border-top:1px solid var(--border); padding-top:1rem;">
                        <span class="text-muted d-block mb-2" style="font-size:0.72rem; text-transform:uppercase;">Ordered Books</span>
                        <?php foreach ($orderItems as $item): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.85rem;">
                                <span class="text-truncate" style="max-width:70%;">
                                    <?= htmlspecialchars($item['title']) ?> <span class="text-muted">x<?= $item['quantity'] ?></span>
                                </span>
                                <span style="font-weight:600;">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="d-flex justify-content-between mt-3 pt-2 border-top" style="border-top-style:dashed !important; border-color:var(--border) !important;">
                            <span style="font-weight:600;">Total Invoiced</span>
                            <span style="font-weight:800; color:var(--primary);">$<?= number_format($selectedOrder['total_price'], 2) ?></span>
                        </div>
                    </div>

                    <form method="POST" action="orders.php?edit=<?= $selectedOrder['id'] ?>">
                        <div class="mb-4">
                            <label for="status" class="form-label text-muted" style="font-size:0.72rem; font-weight:600; text-transform:uppercase;">Advance Order Status</label>
                            <select name="status" id="status" class="form-select form-select-bookstore" required>
                                <option value="Pending" <?= ($selectedOrder['status'] === 'Pending') ? 'selected' : '' ?>>Pending Processing</option>
                                <option value="Shipped" <?= ($selectedOrder['status'] === 'Shipped') ? 'selected' : '' ?>>Shipped / Dispatched</option>
                                <option value="Delivered" <?= ($selectedOrder['status'] === 'Delivered') ? 'selected' : '' ?>>Delivered to Address</option>
                                <option value="Cancelled" <?= ($selectedOrder['status'] === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="update_status" class="btn btn-primary-custom flex-1">Update Status</button>
                            <a href="orders.php" class="btn-custom btn-custom-ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="crud-card">
                    <h3 style="font-size:1.15rem; margin-bottom:0.50rem;">Managing Orders</h3>
                    <p class="text-muted mb-0" style="font-size:0.85rem; line-height:1.5;">To view the ordered book breakdown and update customer delivery statuses, click the **Manage** action button on any row in the orders table.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Orders Register List Table -->
        <div class="col-lg-8">
            <div class="dashboard-card">
                <h3 class="mb-3" style="font-size:1.25rem;">Orders Registry</h3>
                
                <?php if (count($orders) === 0): ?>
                    <p class="text-muted py-4 text-center">No orders have been placed yet.</p>
                <?php else: ?>
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-dark table-bookstore align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Date Placed</th>
                                    <th>Invoice Total</th>
                                    <th>Status</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $o): 
                                    $oClass = 'pending';
                                    switch (strtolower($o['status'])) {
                                        case 'shipped': $oClass = 'shipped'; break;
                                        case 'delivered': $oClass = 'delivered'; break;
                                        case 'cancelled': $oClass = 'cancelled'; break;
                                    }
                                ?>
                                    <tr>
                                        <td><strong>#<?= $o['id'] ?></strong></td>
                                        <td style="font-weight:600;"><?= htmlspecialchars($o['customer_name']) ?></td>
                                        <td><?= date('M j, Y - g:i a', strtotime($o['created_at'])) ?></td>
                                        <td style="font-weight:600;">$<?= number_format($o['total_price'], 2) ?></td>
                                        <td>
                                            <span class="badge-custom badge-custom-<?= $oClass ?>"><?= $o['status'] ?></span>
                                        </td>
                                        <td style="text-align:right;">
                                            <a href="orders.php?edit=<?= $o['id'] ?>&page=<?= $page ?>" class="btn-custom btn-custom-edit px-2 py-1" style="font-size:0.76rem;">Manage</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination controls -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4 d-flex justify-content-center" aria-label="Orders pagination">
                            <ul class="pagination pagination-custom">
                                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="orders.php?page=<?= $page-1 ?>">&laquo;</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
                                        <a class="page-link" href="orders.php?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="orders.php?page=<?= $page+1 ?>">&raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer class="footer-bookstore text-center mt-5">
    <div class="container">
        <p class="mb-1">© 2026 BookStore Control Panel.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
