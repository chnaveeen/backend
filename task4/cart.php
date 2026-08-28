<?php
require_once 'config/db.php';
start_secure_session();

$isLoggedIn = isLoggedIn();
$isAdmin = isAdmin();
$cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;

$cartItems = [];
$subtotal = 0;

if ($cartCount > 0) {
    // Get book IDs
    $bookIds = array_keys($_SESSION['cart']);
    if (count($bookIds) > 0) {
        try {
            // Prepared statements IN clause in PDO
            $placeholders = implode(',', array_fill(0, count($bookIds), '?'));
            $stmt = $pdo->prepare("
                SELECT b.id, b.title, b.author, b.price, b.cover_image, b.stock, c.name as category_name
                FROM books b
                INNER JOIN categories c ON b.category_id = c.id
                WHERE b.id IN ($placeholders)
            ");
            $stmt->execute($bookIds);
            $books = $stmt->fetchAll();

            foreach ($books as $b) {
                $qty = $_SESSION['cart'][$b['id']];
                $itemSubtotal = $b['price'] * $qty;
                $subtotal += $itemSubtotal;

                $cartItems[] = [
                    'id' => $b['id'],
                    'title' => $b['title'],
                    'author' => $b['author'],
                    'price' => $b['price'],
                    'cover_image' => $b['cover_image'],
                    'stock' => $b['stock'],
                    'category_name' => $b['category_name'],
                    'quantity' => $qty,
                    'subtotal' => $itemSubtotal
                ];
            }
        } catch (\Exception $e) {
            die("Error loading cart details.");
        }
    }
}

// Flat shipping rate
$shipping = ($subtotal > 50 || $subtotal == 0) ? 0.00 : 4.99;
$grandTotal = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore — Shopping Cart</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        main { flex: 1; padding: 3rem 0; }
        .cart-table-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); overflow: hidden; padding: 1.5rem;
        }
        .summary-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 1.5rem; height: fit-content;
        }
        .qty-input-wrap { max-width: 80px; }
        .cart-item-img {
            width: 60px; height: 80px; object-fit: contain;
            border: 1px solid var(--border); border-radius: 6px; background: var(--bg);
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
                    <a class="nav-link" href="index.php">Catalog</a>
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
                <a href="cart.php" class="btn btn-custom btn-custom-ghost active position-relative py-2" style="font-size: 0.9rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="me-1"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                    Cart
                    <span id="cartBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?= ($cartCount == 0) ? 'd-none' : '' ?>">
                        <?= $cartCount ?>
                    </span>
                </a>

                <?php if ($isLoggedIn): ?>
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
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="index.php" class="text-decoration-none text-muted" style="font-size:0.9rem; font-weight:600;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="me-1"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Continue Shopping
        </a>
    </div>

    <h1 class="mb-4">Shopping Cart</h1>

    <?php if (count($cartItems) === 0): ?>
        <div class="text-center py-5 rounded" style="background: var(--surface); border: 1px solid var(--border);">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--text-faint)" stroke-width="1.5" class="mb-3"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <h3>Your Cart is Empty</h3>
            <p class="text-muted">You haven't added any books to your cart yet.</p>
            <a href="index.php" class="btn btn-primary-custom px-4 py-2 mt-2">Browse Books</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            
            <!-- Cart Items List -->
            <div class="col-lg-8">
                <div class="cart-table-card">
                    <div class="table-responsive">
                        <table class="table table-dark table-bookstore align-middle">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th style="text-align:right;">Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if (!empty($item['cover_image'])): ?>
                                                    <img class="cart-item-img" src="<?= htmlspecialchars($item['cover_image']) ?>" alt="Cover" />
                                                <?php else: ?>
                                                    <div class="d-flex align-items-center justify-content-center cart-item-img">
                                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/></svg>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div style="font-weight:600; font-size:0.95rem;"><?= htmlspecialchars($item['title']) ?></div>
                                                    <div class="text-muted" style="font-size:0.8rem;">by <?= htmlspecialchars($item['author']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>$<?= number_format($item['price'], 2) ?></td>
                                        <td>
                                            <div class="qty-input-wrap">
                                                <input type="number" class="form-control form-control-bookstore cart-qty-input py-1 text-center" 
                                                       data-book-id="<?= $item['id'] ?>" 
                                                       value="<?= $item['quantity'] ?>" 
                                                       min="1" 
                                                       max="<?= $item['stock'] ?>" />
                                            </div>
                                        </td>
                                        <td style="font-weight:600;">$<?= number_format($item['subtotal'], 2) ?></td>
                                        <td style="text-align:right;">
                                            <button class="btn btn-outline-danger btn-sm remove-cart-item-btn" style="border-radius:6px; padding: 4px 8px;" data-book-id="<?= $item['id'] ?>">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Cart Summary Sidebar -->
            <div class="col-lg-4">
                <div class="summary-card">
                    <h3 class="mb-4" style="font-size:1.25rem;">Order Summary</h3>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Shipping</span>
                        <span><?= ($shipping == 0) ? 'FREE' : '$' . number_format($shipping, 2) ?></span>
                    </div>

                    <?php if ($shipping > 0): ?>
                        <div class="alert alert-secondary py-1 px-2 mt-2" style="font-size:0.75rem; border-radius:6px;">
                            💡 Spend <strong>$50.00</strong> or more to get free shipping!
                        </div>
                    <?php endif; ?>

                    <hr class="my-3" style="border-color: var(--border);">

                    <div class="d-flex justify-content-between mb-4">
                        <span style="font-weight:600; font-size:1.05rem;">Grand Total</span>
                        <span style="font-weight:800; font-size:1.25rem; color:var(--primary);">$<?= number_format($grandTotal, 2) ?></span>
                    </div>

                    <?php if ($isLoggedIn): ?>
                        <a href="checkout.php" class="btn btn-primary-custom w-100 py-2">Proceed to Checkout</a>
                    <?php else: ?>
                        <a href="login.php?redirect=checkout.php" class="btn btn-accent-custom w-100 py-2">Sign in to Checkout</a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    <?php endif; ?>
</main>

<!-- ================= FOOTER ================= -->
<footer class="footer-bookstore text-center mt-5">
    <div class="container">
        <p class="mb-1">© 2026 BookStore Management System.</p>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Cart script -->
<script src="assets/js/cart.js"></script>
</body>
</html>
