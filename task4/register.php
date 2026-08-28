<?php
require_once 'config/db.php';
start_secure_session();

// Redirect if already logged in
if (isLoggedIn()) {
    $redirect = isAdmin() ? 'admin/dashboard.php' : 'dashboard.php';
    header("Location: $redirect");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
        $error = 'Name must only contain letters and spaces.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Check duplicate email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
            $stmt->execute([strtolower($email)]);
            if ($stmt->fetch()) {
                $error = 'An account with this email address already exists.';
            } else {
                // Hash and Save
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'User')");
                $insert->execute([$name, strtolower($email), $hash]);
                
                header("Location: login.php?registered=1");
                exit;
            }
        } catch (\Exception $e) {
            $error = 'An error occurred during registration. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bookstore — Register</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .register-container {
            max-width: 440px;
            margin: 4rem auto;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 2.2rem 1.6rem;
            box-shadow: 0 20px 60px -20px rgba(0,0,0,0.6);
        }
    </style>
</head>
<body>

<div class="glow-bg">
    <div class="glow-circle glow-indigo"></div>
    <div class="glow-circle glow-amber"></div>
</div>

<!-- ================= NAVBAR ================= -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-bookstore">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="me-1"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 2v20"/></svg>
            Book<span>Store</span>
        </a>
    </div>
</nav>

<!-- ================= MAIN ================= -->
<main class="container">
    <div class="register-container">
        <h2 class="mb-2 text-center">Create an Account</h2>
        <p class="text-muted text-center mb-4" style="font-size:0.9rem;">Join to browse books, add to cart, and place orders.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert" style="border-radius: 9px; font-size: 0.88rem;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
            <div class="mb-3">
                <label for="name" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Full Name</label>
                <input type="text" name="name" id="name" class="form-control form-control-bookstore" placeholder="Jordan Lee" value="<?= isset($name) ? htmlspecialchars($name) : '' ?>" required />
            </div>

            <div class="mb-3">
                <label for="email" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Work Email</label>
                <input type="email" name="email" id="email" class="form-control form-control-bookstore" placeholder="you@company.com" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required />
            </div>

            <div class="mb-3">
                <label for="password" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Password</label>
                <input type="password" name="password" id="password" class="form-control form-control-bookstore" placeholder="At least 8 characters" required />
            </div>

            <div class="mb-4">
                <label for="confirm" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Confirm Password</label>
                <input type="password" name="confirm" id="confirm" class="form-control form-control-bookstore" placeholder="Re-enter your password" required />
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 py-2">Create Account</button>
        </form>

        <p class="text-center text-muted mt-4 mb-0" style="font-size: 0.86rem;">
            Already have an account? <a href="login.php" class="text-decoration-none" style="color: var(--primary); font-weight:600;">Sign In</a>
        </p>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
