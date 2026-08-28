<?php
require_once 'config/db.php';
start_secure_session();

$isLoggedIn = isLoggedIn();
$isAdmin = isAdmin();
$cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;

// Query parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$limit = 6;
$offset = ($page - 1) * $limit;

try {
    // 1. Fetch categories for sidebar
    $catStmt = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
    $categories = $catStmt->fetchAll();

    // 2. Build Books Catalog Query dynamically
    $whereClauses = [];
    $params = [];

    if ($categoryId > 0) {
        $whereClauses[] = "b.category_id = :category_id";
        $params['category_id'] = $categoryId;
    }

    if (!empty($search)) {
        $whereClauses[] = "(b.title LIKE :search OR b.author LIKE :search)";
        $params['search'] = "%$search%";
    }

    $whereSql = "";
    if (count($whereClauses) > 0) {
        $whereSql = "WHERE " . implode(" AND ", $whereClauses);
    }

    // Get total count for pagination
    $countSql = "SELECT COUNT(*) FROM books b $whereSql";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalBooks = $countStmt->fetchColumn();
    $totalPages = ceil($totalBooks / $limit);
    if ($totalPages < 1) $totalPages = 1;
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $limit;

    // Fetch paginated books
    $booksSql = "
        SELECT b.id, b.title, b.author, b.description, b.price, b.cover_image, b.stock, c.name as category_name
        FROM books b
        INNER JOIN categories c ON b.category_id = c.id
        $whereSql
        ORDER BY b.id DESC
        LIMIT $limit OFFSET $offset
    ";
    $booksStmt = $pdo->prepare($booksSql);
    $booksStmt->execute($params);
    $books = $booksStmt->fetchAll();

} catch (\Exception $e) {
    die("An error occurred loading catalog data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore — Catalog</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        main { flex: 1; padding: 3rem 0; }
        .sidebar-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 1.5rem; margin-bottom: 1.5rem;
        }
        .sidebar-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem; border-bottom: 1px solid var(--border); padding-bottom: 0.5rem; }
        .list-group-custom .list-group-item {
            background: transparent !important; color: var(--text-muted) !important;
            border: none !important; padding: 0.6rem 0.2rem !important;
            font-size: 0.9rem; font-weight: 500; display: flex; justify-content: space-between;
            align-items: center; transition: color 0.15s;
        }
        .list-group-custom .list-group-item:hover, .list-group-custom .list-group-item.active {
            color: var(--text) !important;
        }
        .badge-cat-count { background: var(--surface-light); color: var(--text-muted); font-size: 0.72rem; }
        
        .hero-banner {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(15, 23, 42, 0.4));
            border: 1px solid var(--border); border-radius: var(--radius);
            padding: 3rem 2rem; margin-bottom: 3rem; position: relative; overflow: hidden;
        }
        .hero-banner::before {
            content: ''; position: absolute; width: 220px; height: 220px;
            background: var(--primary); filter: blur(100px); opacity: 0.2;
            top: -20px; right: -20px;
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
                    <a class="nav-link active" href="index.php">Catalog</a>
                </li>
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $isAdmin ? 'admin/dashboard.php' : 'dashboard.php' ?>">
                            <?= $isAdmin ? 'Admin Console' : 'My Orders' ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <a href="cart.php" class="btn btn-custom btn-custom-ghost position-relative py-2" style="font-size: 0.9rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="me-1"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                    Cart
                    <span id="cartBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?= ($cartCount == 0) ? 'd-none' : '' ?>">
                        <?= $cartCount ?>
                    </span>
                </a>

                <?php if ($isLoggedIn): ?>
                    <span class="text-muted d-none d-lg-inline" style="font-size:0.85rem;">Welcome, <strong><?= htmlspecialchars($_SESSION['bookstore_name']) ?></strong></span>
                    <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
                <?php else: ?>
                    <a href="login.php" class="btn-custom btn-custom-ghost">Sign in</a>
                    <a href="register.php" class="btn-custom btn-custom-primary">Get started</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- ================= MAIN CONTENT ================= -->
<main class="container">
    
    <!-- Hero Banner (Only on first page without filtering) -->
    <?php if (empty($search) && $categoryId === 0 && $page === 1): ?>
        <div class="hero-banner">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-5 mb-3">Explore the Book Haven</h1>
                    <p class="text-muted mb-0" style="max-width: 60ch; line-height: 1.6;">Expand your horizons with our handpicked literature selections, coding handbooks, and growth journals. Delivered securely straight to your doorstep.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- Left Side: Catalog Filters Sidebar -->
        <div class="col-lg-3">
            
            <!-- Search Widget -->
            <div class="sidebar-card">
                <div class="sidebar-title">Search Directory</div>
                <form method="GET" action="index.php">
                    <?php if ($categoryId > 0): ?>
                        <input type="hidden" name="category" value="<?= $categoryId ?>" />
                    <?php endif; ?>
                    <div class="input-group">
                        <input type="text" name="search" class="form-control form-control-bookstore" placeholder="Title or Author..." value="<?= htmlspecialchars($search) ?>" />
                        <button class="btn btn-primary-custom" type="submit">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        </button>
                    </div>
                    <?php if (!empty($search)): ?>
                        <div class="mt-2 text-start">
                            <a href="index.php?category=<?= $categoryId ?>" class="text-danger text-decoration-none" style="font-size:0.8rem;">Clear Search</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Categories Widget -->
            <div class="sidebar-card">
                <div class="sidebar-title">Categories</div>
                <div class="list-group list-group-custom">
                    <a href="index.php?search=<?= urlencode($search) ?>" class="list-group-item <?= ($categoryId === 0) ? 'active' : '' ?>">
                        <span>All Categories</span>
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="index.php?category=<?= $cat['id'] ?>&search=<?= urlencode($search) ?>" class="list-group-item <?= ($categoryId === $cat['id']) ? 'active' : '' ?>">
                            <span><?= htmlspecialchars($cat['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <!-- Right Side: Catalog Grid list -->
        <div class="col-lg-9">
            
            <!-- Filter active banner -->
            <?php if (!empty($search) || $categoryId > 0): ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 style="font-size:1.35rem; margin-bottom:0;">
                        Search results 
                        <span class="text-muted" style="font-size:0.9rem;">(<?= $totalBooks ?> books found)</span>
                    </h2>
                    <a href="index.php" class="text-decoration-none" style="font-size:0.85rem; color:var(--primary); font-weight:600;">Clear All Filters</a>
                </div>
            <?php endif; ?>

            <!-- Books Grid -->
            <div class="row g-4">
                <?php if (count($books) === 0): ?>
                    <div class="col-12 py-5 text-center text-muted">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mb-3"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10Z"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                        <h4>No Books Found</h4>
                        <p>Try adjusting your search keywords or browsing other categories.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($books as $b): ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="book-card">
                                <div class="book-image-wrap">
                                    <?php if (!empty($b['cover_image'])): ?>
                                        <img class="book-image" src="<?= htmlspecialchars($b['cover_image']) ?>" alt="Book cover" />
                                    <?php else: ?>
                                        <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="var(--text-faint)" stroke-width="1.5"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 2v20"/></svg>
                                    <?php endif; ?>
                                </div>
                                <div class="book-body">
                                    <div class="book-category"><?= htmlspecialchars($b['category_name']) ?></div>
                                    <h3 class="book-title"><?= htmlspecialchars($b['title']) ?></h3>
                                    <div class="book-author">by <?= htmlspecialchars($b['author']) ?></div>
                                    <p class="book-desc"><?= htmlspecialchars($b['description']) ?></p>
                                    
                                    <div class="book-footer">
                                        <span class="book-price">$<?= number_format($b['price'], 2) ?></span>
                                        <?php if ($b['stock'] > 0): ?>
                                            <button class="btn-custom btn-custom-primary add-to-cart-btn" data-book-id="<?= $b['id'] ?>">
                                                Add to Cart
                                            </button>
                                        <?php else: ?>
                                            <button class="btn-custom btn-custom-ghost" disabled style="opacity:0.5;">
                                                Out of Stock
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination controls -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-5 d-flex justify-content-center" aria-label="Catalog pagination">
                    <ul class="pagination pagination-custom">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?page=<?= $page-1 ?>&category=<?= $categoryId ?>&search=<?= urlencode($search) ?>" aria-label="Previous">
                                <span>&laquo;</span>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?page=<?= $i ?>&category=<?= $categoryId ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?page=<?= $page+1 ?>&category=<?= $categoryId ?>&search=<?= urlencode($search) ?>" aria-label="Next">
                                <span>&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </div>

    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer class="footer-bookstore text-center">
    <div class="container">
        <p class="mb-1">© 2026 BookStore Management System.</p>
        <p class="mb-0 text-muted" style="font-size:0.75rem;">Premium visual catalogue. Handcrafted with Bootstrap 5 and PHP PDO.</p>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Cart script -->
<script src="assets/js/cart.js"></script>
</body>
</html>
