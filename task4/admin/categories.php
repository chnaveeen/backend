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
$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;

// 1. DELETE CATEGORY
if ($action === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$deleteId]);
        header("Location: categories.php?success_msg=Category+deleted+successfully");
        exit;
    } catch (\Exception $e) {
        $error = 'Failed to delete category: Ensure no books are currently assigned to it.';
    }
}

// 2. ADD CATEGORY SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';

    if (empty($name)) {
        $error = 'Category Name is required.';
    } else {
        try {
            // Check duplication
            $check = $pdo->prepare("SELECT id FROM categories WHERE LOWER(name) = ?");
            $check->execute([strtolower($name)]);
            if ($check->fetch()) {
                $error = 'A category with this name already exists.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
                header("Location: categories.php?success_msg=Category+created+successfully");
                exit;
            }
        } catch (\Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// 3. EDIT CATEGORY SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category']) && $editId > 0) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';

    if (empty($name)) {
        $error = 'Category Name is required.';
    } else {
        try {
            // Check duplication excluding self
            $check = $pdo->prepare("SELECT id FROM categories WHERE LOWER(name) = ? AND id != ?");
            $check->execute([strtolower($name), $editId]);
            if ($check->fetch()) {
                $error = 'Another category with this name already exists.';
            } else {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $description, $editId]);
                header("Location: categories.php?success_msg=Category+updated+successfully");
                exit;
            }
        } catch (\Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Success message from redirects
if (isset($_GET['success_msg'])) {
    $success = htmlspecialchars($_GET['success_msg']);
}

// Fetch edit category data if editing
$editCategory = null;
if ($action === 'edit' && $editId > 0) {
    try {
        $editStmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $editStmt->execute([$editId]);
        $editCategory = $editStmt->fetch();
        if (!$editCategory) $error = 'Category not found.';
    } catch (\Exception $e) {
        $error = 'Failed to load category.';
    }
}

// Fetch all categories
try {
    $stmt = $pdo->query("
        SELECT c.id, c.name, c.description, COUNT(b.id) as book_count 
        FROM categories c
        LEFT JOIN books b ON c.id = b.category_id
        GROUP BY c.id
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (\Exception $e) {
    die("Database error loading categories.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore Admin — Categories</title>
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
                <li class="nav-item"><a class="nav-link active" href="categories.php">Categories</a></li>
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
        <h1>Book Categories</h1>
        <p class="text-muted">Manage standard genres and literature classifications used across the catalog.</p>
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
        
        <!-- Add / Edit Category Form layout -->
        <div class="col-lg-4">
            
            <?php if ($action === 'edit' && $editCategory): ?>
                <div class="crud-card">
                    <h3 class="mb-3" style="font-size:1.25rem;">Edit Category</h3>
                    <form method="POST" action="categories.php?action=edit&edit_id=<?= $editCategory['id'] ?>">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Category Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control form-control-bookstore" value="<?= htmlspecialchars($editCategory['name']) ?>" required />
                        </div>
                        <div class="mb-4">
                            <label for="edit_desc" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Description</label>
                            <textarea name="description" id="edit_desc" class="form-control form-control-bookstore" rows="4"><?= htmlspecialchars($editCategory['description']) ?></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="edit_category" class="btn btn-primary-custom flex-1">Save Changes</button>
                            <a href="categories.php" class="btn-custom btn-custom-ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="crud-card">
                    <h3 class="mb-3" style="font-size:1.25rem;">Add Category</h3>
                    <form method="POST" action="categories.php">
                        <div class="mb-3">
                            <label for="add_name" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Category Name</label>
                            <input type="text" name="name" id="add_name" class="form-control form-control-bookstore" placeholder="e.g. Science Fiction" required />
                        </div>
                        <div class="mb-4">
                            <label for="add_desc" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Description</label>
                            <textarea name="description" id="add_desc" class="form-control form-control-bookstore" rows="4" placeholder="Brief summary of books in this category..."></textarea>
                        </div>
                        
                        <button type="submit" name="add_category" class="btn btn-primary-custom w-100 py-2">Create Category</button>
                    </form>
                </div>
            <?php endif; ?>

        </div>

        <!-- Categories List table card -->
        <div class="col-lg-8">
            <div class="dashboard-card">
                <h3 class="mb-3" style="font-size:1.25rem;">Category Register</h3>
                
                <?php if (count($categories) === 0): ?>
                    <p class="text-muted py-4 text-center">No categories registered yet.</p>
                <?php else: ?>
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-dark table-bookstore align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Category Name</th>
                                    <th>Description</th>
                                    <th>Books Count</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td>#<?= $cat['id'] ?></td>
                                        <td style="font-weight:600;"><?= htmlspecialchars($cat['name']) ?></td>
                                        <td class="text-muted" style="font-size:0.83rem; max-width: 250px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">
                                            <?= htmlspecialchars($cat['description'] ?? '—') ?>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= $cat['book_count'] ?> books</span></td>
                                        <td style="text-align:right;">
                                            <div class="d-inline-flex gap-2">
                                                <a href="categories.php?action=edit&edit_id=<?= $cat['id'] ?>" class="btn-custom btn-custom-edit px-2 py-1" style="font-size:0.76rem;">Edit</a>
                                                <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn-custom btn-custom-danger px-2 py-1" style="font-size:0.76rem;" onclick="return confirm('Are you sure you want to delete this category? All books associated with it will also be deleted.');">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
