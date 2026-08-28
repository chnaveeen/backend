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
$currentAdminId = (int)$_SESSION['bookstore_user_id'];

// 1. DELETE USER
if ($action === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    
    if ($deleteId === $currentAdminId) {
        $error = 'You cannot delete your own admin account.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$deleteId]);
            header("Location: users.php?success_msg=User+account+deleted+successfully");
            exit;
        } catch (\Exception $e) {
            $error = 'Failed to delete user account: They might have active or past orders.';
        }
    }
}

// 2. EDIT USER SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user']) && $editId > 0) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $role = isset($_POST['role']) ? $_POST['role'] : 'User';

    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($role, ['Admin', 'User'])) {
        $error = 'Invalid role specified.';
    } else {
        try {
            // Check duplication
            $check = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? AND id != ?");
            $check->execute([strtolower($email), $editId]);
            if ($check->fetch()) {
                $error = 'An account with this email address already exists.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, strtolower($email), $role, $editId]);
                
                // If editing own role to User, downgrade session
                if ($editId === $currentAdminId && $role === 'User') {
                    $_SESSION['bookstore_role'] = 'User';
                    header("Location: ../dashboard.php");
                    exit;
                }

                header("Location: users.php?success_msg=User+updated+successfully");
                exit;
            }
        } catch (\Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Success message
if (isset($_GET['success_msg'])) {
    $success = htmlspecialchars($_GET['success_msg']);
}

// Fetch edit user data if editing
$editUser = null;
if ($action === 'edit' && $editId > 0) {
    try {
        $editStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $editStmt->execute([$editId]);
        $editUser = $editStmt->fetch();
        if (!$editUser) $error = 'User not found.';
    } catch (\Exception $e) {
        $error = 'Failed to load user.';
    }
}

// Fetch all users
try {
    $usersStmt = $pdo->query("
        SELECT id, name, email, role, created_at,
               (SELECT COUNT(*) FROM orders WHERE user_id = users.id) as order_count
        FROM users
        ORDER BY created_at DESC
    ");
    $users = $usersStmt->fetchAll();
} catch (\Exception $e) {
    die("Database error loading user registry.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookStore Admin — Users</title>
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
                <li class="nav-item"><a class="nav-link" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link active" href="users.php">Users</a></li>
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
        <h1>User Registry</h1>
        <p class="text-muted">Monitor registered accounts, adjust authorization roles, or purge user registrations.</p>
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
        
        <!-- User Edit Panel -->
        <div class="col-lg-4">
            <?php if ($action === 'edit' && $editUser): ?>
                <div class="crud-card">
                    <h3 class="mb-3" style="font-size:1.25rem;">Edit User Account</h3>
                    <form method="POST" action="users.php?action=edit&edit_id=<?= $editUser['id'] ?>">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Full Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control form-control-bookstore" value="<?= htmlspecialchars($editUser['name']) ?>" required />
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">Email Address</label>
                            <input type="email" name="email" id="edit_email" class="form-control form-control-bookstore" value="<?= htmlspecialchars($editUser['email']) ?>" required />
                        </div>
                        <div class="mb-4">
                            <label for="edit_role" class="form-label text-muted" style="font-size:0.75rem; font-weight:600;">System Privilege Role</label>
                            <select name="role" id="edit_role" class="form-select form-select-bookstore" required>
                                <option value="User" <?= ($editUser['role'] === 'User') ? 'selected' : '' ?>>User (Customer)</option>
                                <option value="Admin" <?= ($editUser['role'] === 'Admin') ? 'selected' : '' ?>>Admin (Staff)</option>
                            </select>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="edit_user" class="btn btn-primary-custom flex-1">Save Changes</button>
                            <a href="users.php" class="btn-custom btn-custom-ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="crud-card">
                    <h3 style="font-size:1.15rem; margin-bottom:0.50rem;">Managing Accounts</h3>
                    <p class="text-muted mb-0" style="font-size:0.85rem; line-height:1.5;">To edit a customer's permissions or update their email address, click the **Edit** action button in the registry table.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Registry List Table -->
        <div class="col-lg-8">
            <div class="dashboard-card">
                <h3 class="mb-3" style="font-size:1.25rem;">Account Register</h3>
                
                <?php if (count($users) === 0): ?>
                    <p class="text-muted py-4 text-center">No users registered.</p>
                <?php else: ?>
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-dark table-bookstore align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Email Address</th>
                                    <th>Privilege</th>
                                    <th>Orders</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): 
                                    $roleBadge = ($u['role'] === 'Admin') ? 'admin' : 'user';
                                ?>
                                    <tr>
                                        <td>#<?= $u['id'] ?></td>
                                        <td style="font-weight:600;"><?= htmlspecialchars($u['name']) ?></td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td>
                                            <span class="badge-custom badge-custom-<?= ($u['role'] === 'Admin') ? 'delivered' : 'pending' ?>">
                                                <?= $u['role'] ?>
                                            </span>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= $u['order_count'] ?> orders</span></td>
                                        <td style="text-align:right;">
                                            <div class="d-inline-flex gap-2">
                                                <a href="users.php?action=edit&edit_id=<?= $u['id'] ?>" class="btn-custom btn-custom-edit px-2 py-1" style="font-size:0.76rem;">Edit</a>
                                                <?php if ($u['id'] !== $currentAdminId): ?>
                                                    <a href="users.php?action=delete&id=<?= $u['id'] ?>" class="btn-custom btn-custom-danger px-2 py-1" style="font-size:0.76rem;" onclick="return confirm('Are you sure you want to delete this user? All their orders and history will also be permanently deleted.');">Delete</a>
                                                <?php else: ?>
                                                    <button class="btn-custom btn-custom-ghost px-2 py-1" style="font-size:0.76rem;" disabled title="Cannot delete own active profile">Self</button>
                                                <?php endif; ?>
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
