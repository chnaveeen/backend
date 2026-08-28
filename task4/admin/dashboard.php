<?php
require_once '../config/db.php';
start_secure_session();

// Enforce Admin privileges
if (!isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['bookstore_name']);

try {
    // 1. Calculate Total Sales (excluding cancelled orders)
    $salesStmt = $pdo->query("SELECT SUM(total_price) FROM orders WHERE status != 'Cancelled'");
    $totalSales = $salesStmt->fetchColumn();
    $totalSales = $totalSales ? (double)$totalSales : 0.00;

    // 2. Count Total Books
    $booksCountStmt = $pdo->query("SELECT COUNT(*) FROM books");
    $totalBooks = $booksCountStmt->fetchColumn();

    // 3. Count Total Orders
    $ordersCountStmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $totalOrders = $ordersCountStmt->fetchColumn();

    // 4. Count Total Customers
    $customersCountStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'User'");
    $totalCustomers = $customersCountStmt->fetchColumn();

    // 5. Fetch Recent Orders (last 5)
    $recentOrdersStmt = $pdo->query("
        SELECT o.id, o.total_price, o.status, o.created_at, u.name as customer_name
        FROM orders o
        INNER JOIN users u ON o.user_id = u.id
        ORDER BY o.id DESC
        LIMIT 5
    ");
    $recentOrders = $recentOrdersStmt->fetchAll();

    // 6. Fetch Popular Books (highest ordered quantities)
    $popularBooksStmt = $pdo->query("
        SELECT b.title, b.author, SUM(oi.quantity) as total_sold
        FROM order_items oi
        INNER JOIN books b ON oi.book_id = b.id
        GROUP BY oi.book_id
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $popularBooks = $popularBooksStmt->fetchAll();

} catch (\Exception $e) {
    die("An error occurred loading admin statistics: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore Admin — Dashboard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset (Note the relative path change) -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        main { flex: 1; padding: 3rem 0; }
        .admin-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 2.5rem;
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
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="books.php">Manage Books</a></li>
                <li class="nav-item"><a class="nav-link" href="categories.php">Categories</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php">Orders</a></li>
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
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-1">Control Panel Overview</h1>
            <p class="text-muted mb-0">System analytical reports, statistics, and business summaries.</p>
        </div>
        <span class="text-muted">Welcome, <strong><?= $name ?></strong></span>
    </div>

    <!-- Statistics Cards -->
    <div class="admin-grid">
        <div class="stats-card">
            <div class="title">Total Revenue</div>
            <div class="value">$<?= number_format($totalSales, 2) ?></div>
        </div>
        <div class="stats-card">
            <div class="title">Catalog Inventory</div>
            <div class="value"><?= $totalBooks ?> <span style="font-size:0.8rem; font-weight:normal; color:var(--text-muted);">Books</span></div>
        </div>
        <div class="stats-card">
            <div class="title">Customer Orders</div>
            <div class="value"><?= $totalOrders ?> <span style="font-size:0.8rem; font-weight:normal; color:var(--text-muted);">Orders</span></div>
        </div>
        <div class="stats-card">
            <div class="title">Registered Users</div>
            <div class="value"><?= $totalCustomers ?> <span style="font-size:0.8rem; font-weight:normal; color:var(--text-muted);">Users</span></div>
        </div>
    </div>

    <div class="row g-4">
        
        <!-- Recent Orders table list -->
        <div class="col-lg-8">
            <div class="dashboard-card">
                <h3 class="mb-3" style="font-size: 1.25rem;">Recent Orders</h3>
                
                <?php if (count($recentOrders) === 0): ?>
                    <p class="text-muted py-4 text-center mb-0">No orders placed yet.</p>
                <?php else: ?>
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-dark table-bookstore align-middle">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Total Paid</th>
                                    <th>Order Date</th>
                                    <th>Status</th>
                                    <th style="text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $ro): 
                                    $roClass = 'pending';
                                    switch (strtolower($ro['status'])) {
                                        case 'shipped': $roClass = 'shipped'; break;
                                        case 'delivered': $roClass = 'delivered'; break;
                                        case 'cancelled': $roClass = 'cancelled'; break;
                                    }
                                ?>
                                    <tr>
                                        <td><strong>#<?= $ro['id'] ?></strong></td>
                                        <td><?= htmlspecialchars($ro['customer_name']) ?></td>
                                        <td style="font-weight:600;">$<?= number_format($ro['total_price'], 2) ?></td>
                                        <td><?= date('M j, Y', strtotime($ro['created_at'])) ?></td>
                                        <td><span class="badge-custom badge-custom-<?= $roClass ?>"><?= $ro['status'] ?></span></td>
                                        <td style="text-align:right;">
                                            <a href="orders.php?edit=<?= $ro['id'] ?>" class="btn-custom btn-custom-edit py-1 px-2" style="font-size:0.78rem;">Manage</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Popular Books List sidebar -->
        <div class="col-lg-4">
            <div class="dashboard-card">
                <h3 class="mb-3" style="font-size: 1.25rem;">Best Sellers</h3>
                
                <?php if (count($popularBooks) === 0): ?>
                    <p class="text-muted py-4 text-center mb-0">No books sold yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush" style="background: transparent;">
                        <?php foreach ($popularBooks as $pb): ?>
                            <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center" style="background:transparent; border-bottom:1px solid var(--border); color:var(--text);">
                                <div style="max-width: 75%;">
                                    <div style="font-weight: 600; font-size:0.9rem;" class="text-truncate"><?= htmlspecialchars($pb['title']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;">by <?= htmlspecialchars($pb['author']) ?></div>
                                </div>
                                <span class="badge rounded-pill bg-indigo text-white px-2 py-1" style="background-color:var(--primary); font-size:0.8rem;"><?= $pb['total_sold'] ?> sold</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
