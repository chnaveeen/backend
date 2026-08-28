<?php
require_once 'config/db.php';
start_secure_session();

// Direct check authentication
if (!isLoggedIn()) {
    header("Location: login.php?redirect=checkout.php");
    exit;
}

$cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
if ($cartCount === 0) {
    header("Location: cart.php");
    exit;
}

$currentUserId = $_SESSION['bookstore_user_id'];
$cartItems = [];
$subtotal = 0;

// Resolve cart items details
try {
    $bookIds = array_keys($_SESSION['cart']);
    if (count($bookIds) > 0) {
        $placeholders = implode(',', array_fill(0, count($bookIds), '?'));
        $stmt = $pdo->prepare("SELECT id, title, author, price, stock FROM books WHERE id IN ($placeholders)");
        $stmt->execute($bookIds);
        $books = $stmt->fetchAll();

        foreach ($books as $b) {
            $qty = $_SESSION['cart'][$b['id']];
            // Enforce stock check
            if ($qty > $b['stock']) {
                // Adjust cart down to max stock and reload
                $_SESSION['cart'][$b['id']] = $b['stock'];
                if ($b['stock'] === 0) unset($_SESSION['cart'][$b['id']]);
                header("Location: cart.php?adjusted=1");
                exit;
            }

            $itemSubtotal = $b['price'] * $qty;
            $subtotal += $itemSubtotal;

            $cartItems[] = [
                'id' => $b['id'],
                'title' => $b['title'],
                'price' => $b['price'],
                'quantity' => $qty,
                'subtotal' => $itemSubtotal
            ];
        }
    }
} catch (\Exception $e) {
    die("Database error loading checkout details.");
}

$shipping = ($subtotal > 50) ? 0.00 : 4.99;
$grandTotal = $subtotal + $shipping;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = isset($_POST['shipping_address']) ? trim($_POST['shipping_address']) : '';

    if (empty($address)) {
        $error = 'Shipping address is required to place an order.';
    } else {
        try {
            // Begin Transaction for atomic persistence
            $pdo->beginTransaction();

            // 1. Insert order
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_price, shipping_address, status) 
                VALUES (?, ?, ?, 'Pending')
            ");
            $orderStmt->execute([$currentUserId, $grandTotal, $address]);
            $orderId = $pdo->lastInsertId();

            // 2. Insert order items & adjust book stock
            $itemInsertStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, book_id, quantity, price) 
                VALUES (?, ?, ?, ?)
            ");
            
            $stockUpdateStmt = $pdo->prepare("
                UPDATE books 
                SET stock = stock - ? 
                WHERE id = ? AND stock >= ?
            ");

            foreach ($cartItems as $item) {
                // Insert item record
                $itemInsertStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['quantity'],
                    $item['price']
                ]);

                // Update stock and check affected rows to verify stock availability
                $stockUpdateStmt->execute([
                    $item['quantity'],
                    $item['id'],
                    $item['quantity']
                ]);

                if ($stockUpdateStmt->rowCount() === 0) {
                    throw new \Exception("Stock constraint failed for book: " . $item['title']);
                }
            }

            // Commit transaction
            $pdo->commit();

            // Clear session cart
            $_SESSION['cart'] = [];

            // Redirect to user dashboard
            header("Location: dashboard.php?order_success=1");
            exit;

        } catch (\Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to place order: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore — Checkout</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        main { flex: 1; padding: 3rem 0; }
        .checkout-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 1.75rem 1.5rem;
        }
        .summary-item { font-size: 0.88rem; margin-bottom: 0.6rem; color: var(--text-muted); }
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
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto"></ul>
            <span class="navbar-text text-muted" style="font-size:0.85rem;">
                Logged in: <strong><?= htmlspecialchars($_SESSION['bookstore_name']) ?></strong>
            </span>
        </div>
    </div>
</nav>

<!-- ================= MAIN CONTENT ================= -->
<main class="container">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="cart.php" class="text-decoration-none text-muted" style="font-size:0.9rem; font-weight:600;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="me-1"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Back to Cart
        </a>
    </div>

    <h1 class="mb-4">Checkout Details</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger mb-4" role="alert" style="border-radius:9px;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- Shipping details form -->
        <div class="col-lg-7">
            <div class="checkout-card">
                <h3 class="mb-3" style="font-size: 1.25rem;">Shipping Address</h3>
                <form method="POST" action="checkout.php">
                    <div class="mb-4">
                        <label for="shipping_address" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Deliver Address</label>
                        <textarea name="shipping_address" id="shipping_address" class="form-control form-control-bookstore" rows="4" placeholder="Enter your complete home or work shipping address..." required></textarea>
                    </div>

                    <h3 class="mb-3" style="font-size: 1.25rem;">Payment Method</h3>
                    <div class="alert alert-secondary py-3 px-3 mb-4" style="font-size:0.88rem; border-radius:9px; background: rgba(25,32,40,0.4); border-color:var(--border);">
                        💳 <strong>Mock Payment System</strong><br>
                        For review purposes, this checkout runs in testing mode. Your order will be placed as <strong>Pending</strong>.
                    </div>

                    <button type="submit" class="btn btn-primary-custom w-100 py-2">Place Order — $<?= number_format($grandTotal, 2) ?></button>
                </form>
            </div>
        </div>

        <!-- Order Summary side layout -->
        <div class="col-lg-5">
            <div class="checkout-card">
                <h3 class="mb-4" style="font-size: 1.25rem; border-bottom:1px solid var(--border); padding-bottom:0.75rem;">Your Order</h3>
                
                <div class="mb-4" style="max-height: 240px; overflow-y:auto; padding-right:5px;">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div style="font-weight:600; font-size:0.88rem;"><?= htmlspecialchars($item['title']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;">Qty: <?= $item['quantity'] ?> @ $<?= number_format($item['price'], 2) ?></div>
                            </div>
                            <span style="font-weight:600; font-size:0.88rem;">$<?= number_format($item['subtotal'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr style="border-color: var(--border);">

                <div class="summary-item d-flex justify-content-between mt-3">
                    <span>Subtotal</span>
                    <span class="text-white">$<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="summary-item d-flex justify-content-between">
                    <span>Shipping fee</span>
                    <span class="text-white"><?= ($shipping == 0) ? 'FREE' : '$' . number_format($shipping, 2) ?></span>
                </div>
                
                <hr class="my-3" style="border-color: var(--border);">

                <div class="d-flex justify-content-between align-items-center">
                    <span style="font-weight:600;">Total Amount</span>
                    <span style="font-weight:800; font-size:1.25rem; color:var(--primary);">$<?= number_format($grandTotal, 2) ?></span>
                </div>
            </div>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
