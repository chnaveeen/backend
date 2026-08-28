<?php
require_once 'config/db.php';
start_secure_session();

// Protect page
if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$currentUserId = $_SESSION['bookstore_user_id'];
$name = htmlspecialchars($_SESSION['bookstore_name']);
$email = htmlspecialchars($_SESSION['bookstore_email']);
$role = htmlspecialchars($_SESSION['bookstore_role']);

$orderSuccess = isset($_GET['order_success']) ? true : false;
$orders = [];

try {
    // Fetch all user orders with details
    $stmt = $pdo->prepare("
        SELECT o.id as order_id, o.total_price, o.shipping_address, o.status, o.created_at,
               oi.quantity, oi.price as item_price, b.title as book_title, b.author as book_author
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN books b ON oi.book_id = b.id
        WHERE o.user_id = ?
        ORDER BY o.id DESC
    ");
    $stmt->execute([$currentUserId]);
    $rawOrders = $stmt->fetchAll();

    // Group items by order ID in PHP
    foreach ($rawOrders as $row) {
        $orderId = $row['order_id'];
        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'id' => $orderId,
                'total_price' => $row['total_price'],
                'shipping_address' => $row['shipping_address'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'items' => []
            ];
        }

        if (!empty($row['book_title'])) {
            $orders[$orderId]['items'][] = [
                'title' => $row['book_title'],
                'author' => $row['book_author'],
                'quantity' => $row['quantity'],
                'price' => $row['item_price']
            ];
        }
    }

} catch (\Exception $e) {
    die("An error occurred retrieving order history: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore — User Dashboard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        main { flex: 1; padding: 3rem 0; }
        .dashboard-grid {
            display: grid; grid-template-columns: 1fr; gap: 1.5rem;
        }
        @media (min-width: 900px) {
            .dashboard-grid { grid-template-columns: 280px 1fr; }
        }
        
        .profile-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 1.75rem 1.4rem; height: fit-content;
        }
        
        .order-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 1.5rem; margin-bottom: 1.5rem;
        }
        .order-header {
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid var(--border); padding-bottom: 0.75rem; margin-bottom: 1rem;
        }
        .order-id { font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 1.1rem; }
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
        <a class="navbar-brand" href="index.php">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="me-1"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 2v20"/></svg>
            Book<span>Store</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Catalog</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">My Orders</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <?php if ($role === 'Admin'): ?>
                    <a href="admin/dashboard.php" class="btn-custom btn-custom-ghost">Admin Console</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
            </div>
        </div>
    </div>
</nav>

<!-- ================= MAIN CONTENT ================= -->
<main class="container">
    
    <?php if ($orderSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius:9px;">
            🎉 <strong>Order Placed Successfully!</strong> Thank you for shopping with us. Your books will be dispatched shortly.
            <button type="button" class="btn-close" data-bs-dismiss="button" aria-label="Close" onclick="this.parentElement.style.display='none';"></button>
        </div>
    <?php endif; ?>

    <h1 class="mb-4">My Account</h1>

    <div class="dashboard-grid">
        
        <!-- Left Side: Profile Sidebar -->
        <div class="profile-card text-center">
            <div class="d-flex justify-content-center mb-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle bg-secondary" style="width:72px; height:72px; font-size: 2rem; font-weight:700; color:var(--text); background-color: var(--primary) !important;">
                    <?= strtoupper($name[0]) ?>
                </div>
            </div>
            <h3><?= $name ?></h3>
            <span class="badge bg-secondary mb-3" style="font-size:0.75rem; text-transform:uppercase;"><?= $role ?></span>
            
            <div class="border-top pt-3 text-start">
                <div class="mb-2">
                    <span class="text-muted d-block" style="font-size:0.75rem; text-transform:uppercase;">Email</span>
                    <span style="font-size:0.88rem; word-break:break-all;"><?= $email ?></span>
                </div>
            </div>
        </div>

        <!-- Right Side: Order history lists -->
        <div>
            <h2 class="mb-3" style="font-size:1.35rem;">Order History</h2>
            
            <?php if (count($orders) === 0): ?>
                <div class="text-center py-5 rounded" style="background: var(--surface); border: 1px solid var(--border);">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-faint)" stroke-width="1.5" class="mb-3"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/></svg>
                    <h4>No Orders Yet</h4>
                    <p class="text-muted mb-0">Browse our collection and place your first order today.</p>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): 
                    $statusClass = 'pending';
                    switch (strtolower($order['status'])) {
                        case 'shipped': $statusClass = 'shipped'; break;
                        case 'delivered': $statusClass = 'delivered'; break;
                        case 'cancelled': $statusClass = 'cancelled'; break;
                    }
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-id">Order #<?= $order['id'] ?></span>
                                <span class="text-muted ms-2" style="font-size:0.8rem;"><?= date('M j, Y - g:i a', strtotime($order['created_at'])) ?></span>
                            </div>
                            <span class="badge-custom badge-custom-<?= $statusClass ?>"><?= $order['status'] ?></span>
                        </div>

                        <!-- Ordered items breakdown -->
                        <div class="mb-3">
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.88rem;">
                                    <span>
                                        <strong><?= htmlspecialchars($item['title']) ?></strong> 
                                        <span class="text-muted">by <?= htmlspecialchars($item['author']) ?></span>
                                        <span class="text-muted text-sm"> x<?= $item['quantity'] ?></span>
                                    </span>
                                    <span>$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <hr style="border-color: var(--border);">

                        <div class="d-flex justify-content-between align-items-start mt-2" style="font-size: 0.85rem;">
                            <div>
                                <span class="text-muted d-block" style="font-size:0.7rem; text-transform:uppercase; font-weight:600;">Ship To</span>
                                <span><?= htmlspecialchars($order['shipping_address']) ?></span>
                            </div>
                            <div class="text-end">
                                <span class="text-muted d-block" style="font-size:0.7rem; text-transform:uppercase; font-weight:600;">Total Paid</span>
                                <span style="font-weight:700; color:var(--primary); font-size:1.05rem;">$<?= number_format($order['total_price'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer class="footer-bookstore text-center mt-5">
    <div class="container">
        <p class="mb-1">© 2026 BookStore Management System.</p>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
