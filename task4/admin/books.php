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

// Handle CRUD operations
$action = isset($_GET['action']) ? $_GET['action'] : '';
$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;

// 1. DELETE BOOK
if ($action === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$deleteId]);
        header("Location: books.php?success_msg=Book+deleted+successfully");
        exit;
    } catch (\Exception $e) {
        $error = 'Failed to delete book: It might be ordered in a customer checkout.';
    }
}

// 2. ADD BOOK SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? (double)$_POST['price'] : 0.00;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $cover_image = isset($_POST['cover_image']) ? trim($_POST['cover_image']) : '';

    if (empty($title) || empty($author) || $category_id <= 0 || $price < 0 || $stock < 0) {
        $error = 'All fields are required. Price and Stock must be positive values.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO books (category_id, title, author, description, price, cover_image, stock) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$category_id, $title, $author, $description, $price, $cover_image, $stock]);
            header("Location: books.php?success_msg=Book+added+successfully");
            exit;
        } catch (\Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// 3. EDIT BOOK SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_book']) && $editId > 0) {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? (double)$_POST['price'] : 0.00;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $cover_image = isset($_POST['cover_image']) ? trim($_POST['cover_image']) : '';

    if (empty($title) || empty($author) || $category_id <= 0 || $price < 0 || $stock < 0) {
        $error = 'All fields are required. Price and Stock must be positive values.';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE books 
                SET category_id = ?, title = ?, author = ?, description = ?, price = ?, cover_image = ?, stock = ?
                WHERE id = ?
            ");
            $stmt->execute([$category_id, $title, $author, $description, $price, $cover_image, $stock, $editId]);
            header("Location: books.php?success_msg=Book+updated+successfully");
            exit;
        } catch (\Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Success message from redirects
if (isset($_GET['success_msg'])) {
    $success = htmlspecialchars($_GET['success_msg']);
}

// Load Categories for dropdown
try {
    $catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $catStmt->fetchAll();
} catch (\Exception $e) {
    die("Error fetching categories.");
}

// Fetch edit book data if editing
$editBook = null;
if ($action === 'edit' && $editId > 0) {
    try {
        $editStmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
        $editStmt->execute([$editId]);
        $editBook = $editStmt->fetch();
        if (!$editBook) $error = 'Book not found for editing.';
    } catch (\Exception $e) {
        $error = 'Failed to load book data.';
    }
}

// Paginated lists
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    $countStmt = $pdo->query("SELECT COUNT(*) FROM books");
    $totalBooks = $countStmt->fetchColumn();
    $totalPages = ceil($totalBooks / $limit);
    if ($totalPages < 1) $totalPages = 1;
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $limit;

    $booksStmt = $pdo->query("
        SELECT b.id, b.title, b.author, b.price, b.stock, c.name as category_name
        FROM books b
        INNER JOIN categories c ON b.category_id = c.id
        ORDER BY b.id DESC
        LIMIT $limit OFFSET $offset
    ");
    $books = $booksStmt->fetchAll();
} catch (\Exception $e) {
    die("Database error fetching inventory.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore Admin — Book Inventory</title>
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
                <li class="nav-item"><a class="nav-link active" href="books.php">Manage Books</a></li>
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
    
    <div class="mb-4">
        <h1>Book Inventory</h1>
        <p class="text-muted">Create new titles, adjust pricing and stock levels, or edit book cataloging details.</p>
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
        
        <!-- Add / Edit book form card -->
        <div class="col-lg-4">
            
            <?php if ($action === 'edit' && $editBook): ?>
                <!-- Edit book form layout -->
                <div class="crud-card">
                    <h3 class="mb-3" style="font-size:1.25rem;">Edit Book Details</h3>
                    <form method="POST" action="books.php?action=edit&edit_id=<?= $editBook['id'] ?>">
                        <div class="mb-3">
                            <label for="edit_title" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Book Title</label>
                            <input type="text" name="title" id="edit_title" class="form-control form-control-bookstore" value="<?= htmlspecialchars($editBook['title']) ?>" required />
                        </div>
                        <div class="mb-3">
                            <label for="edit_author" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Author Name</label>
                            <input type="text" name="author" id="edit_author" class="form-control form-control-bookstore" value="<?= htmlspecialchars($editBook['author']) ?>" required />
                        </div>
                        <div class="mb-3">
                            <label for="edit_category" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Category</label>
                            <select name="category_id" id="edit_category" class="form-select form-select-bookstore" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($editBook['category_id'] === $cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label for="edit_price" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Price ($)</label>
                                <input type="number" name="price" id="edit_price" class="form-control form-control-bookstore" step="0.01" value="<?= $editBook['price'] ?>" required />
                            </div>
                            <div class="col-6">
                                <label for="edit_stock" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Stock</label>
                                <input type="number" name="stock" id="edit_stock" class="form-control form-control-bookstore" value="<?= $editBook['stock'] ?>" required />
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_cover" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Cover Image URL</label>
                            <input type="url" name="cover_image" id="edit_cover" class="form-control form-control-bookstore" value="<?= htmlspecialchars($editBook['cover_image']) ?>" />
                        </div>
                        <div class="mb-4">
                            <label for="edit_description" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Description</label>
                            <textarea name="description" id="edit_description" class="form-control form-control-bookstore" rows="4"><?= htmlspecialchars($editBook['description']) ?></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="edit_book" class="btn btn-primary-custom flex-1">Save Changes</button>
                            <a href="books.php" class="btn-custom btn-custom-ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Add book form layout -->
                <div class="crud-card">
                    <h3 class="mb-3" style="font-size:1.25rem;">Add New Book</h3>
                    <form method="POST" action="books.php">
                        <div class="mb-3">
                            <label for="add_title" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Book Title</label>
                            <input type="text" name="title" id="add_title" class="form-control form-control-bookstore" placeholder="Enter book title" required />
                        </div>
                        <div class="mb-3">
                            <label for="add_author" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Author Name</label>
                            <input type="text" name="author" id="add_author" class="form-control form-control-bookstore" placeholder="Author name" required />
                        </div>
                        <div class="mb-3">
                            <label for="add_category" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Category</label>
                            <select name="category_id" id="add_category" class="form-select form-select-bookstore" required>
                                <option value="">Select Category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label for="add_price" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Price ($)</label>
                                <input type="number" name="price" id="add_price" class="form-control form-control-bookstore" step="0.01" placeholder="19.99" required />
                            </div>
                            <div class="col-6">
                                <label for="add_stock" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Stock</label>
                                <input type="number" name="stock" id="add_stock" class="form-control form-control-bookstore" placeholder="10" required />
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="add_cover" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Cover Image URL</label>
                            <input type="url" name="cover_image" id="add_cover" class="form-control form-control-bookstore" placeholder="https://images.unsplash.com/..." />
                        </div>
                        <div class="mb-4">
                            <label for="add_description" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Description</label>
                            <textarea name="description" id="add_description" class="form-control form-control-bookstore" rows="3" placeholder="Book synopsis..."></textarea>
                        </div>
                        
                        <button type="submit" name="add_book" class="btn btn-primary-custom w-100 py-2">Create Book</button>
                    </form>
                </div>
            <?php endif; ?>

        </div>

        <!-- Inventory List Table card -->
        <div class="col-lg-8">
            <div class="dashboard-card">
                <h3 class="mb-3" style="font-size:1.25rem;">Inventory Register</h3>
                
                <?php if (count($books) === 0): ?>
                    <p class="text-muted py-4 text-center">No books in catalog inventory yet.</p>
                <?php else: ?>
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-dark table-bookstore align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Book Detail</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($books as $b): ?>
                                    <tr>
                                        <td>#<?= $b['id'] ?></td>
                                        <td>
                                            <div style="font-weight:600;" class="text-truncate" style="max-width: 200px;"><?= htmlspecialchars($b['title']) ?></div>
                                            <div class="text-muted" style="font-size:0.78rem;">by <?= htmlspecialchars($b['author']) ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($b['category_name']) ?></td>
                                        <td style="font-weight:600;">$<?= number_format($b['price'], 2) ?></td>
                                        <td>
                                            <?php if ($b['stock'] > 5): ?>
                                                <span class="text-success" style="font-weight:600;"><?= $b['stock'] ?></span>
                                            <?php elseif ($b['stock'] > 0): ?>
                                                <span class="text-warning" style="font-weight:600;"><?= $b['stock'] ?> (Low)</span>
                                            <?php else: ?>
                                                <span class="text-danger" style="font-weight:600;">Out</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right;">
                                            <div class="d-inline-flex gap-2">
                                                <a href="books.php?action=edit&edit_id=<?= $b['id'] ?>&page=<?= $page ?>" class="btn-custom btn-custom-edit px-2 py-1" style="font-size:0.76rem;">Edit</a>
                                                <a href="books.php?action=delete&id=<?= $b['id'] ?>" class="btn-custom btn-custom-danger px-2 py-1" style="font-size:0.76rem;" onclick="return confirm('Are you sure you want to delete this book?');">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination controls -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4 d-flex justify-content-center" aria-label="Inventory pagination">
                            <ul class="pagination pagination-custom">
                                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="books.php?page=<?= $page-1 ?>">&laquo;</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
                                        <a class="page-link" href="books.php?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="books.php?page=<?= $page+1 ?>">&raquo;</a>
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
