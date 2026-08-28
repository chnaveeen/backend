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
$registered = isset($_GET['registered']) ? true : false;
$redirect_to = isset($_GET['redirect']) ? trim($_GET['redirect']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $redirect_to = isset($_POST['redirect']) ? trim($_POST['redirect']) : '';

    if (empty($email) || empty($password)) {
        $error = 'Both email and password fields are required.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ?");
            $stmt->execute([strtolower($email)]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Regenerate Session ID to protect against Session Fixation
                session_regenerate_id(true);

                $_SESSION['bookstore_user_id'] = (int)$user['id'];
                $_SESSION['bookstore_name'] = $user['name'];
                $_SESSION['bookstore_email'] = $user['email'];
                $_SESSION['bookstore_role'] = $user['role'];

                // Custom redirect pipeline
                if (!empty($redirect_to) && in_array($redirect_to, ['cart.php', 'checkout.php'])) {
                    header("Location: $redirect_to");
                } else {
                    $target = ($user['role'] === 'Admin') ? 'admin/dashboard.php' : 'dashboard.php';
                    header("Location: $target");
                }
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (\Exception $e) {
            $error = 'An internal server error occurred.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bookstore — Sign in</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-container {
            max-width: 420px;
            margin: 5rem auto;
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
    <div class="login-container">
        <h2 class="mb-2 text-center">Clock Back In</h2>
        <p class="text-muted text-center mb-4" style="font-size:0.9rem;">Sign in to manage orders, see inventory or buy books.</p>

        <?php if ($registered): ?>
            <div class="alert alert-success" role="alert" style="border-radius: 9px; font-size: 0.88rem;">
                Registration successful! You can now log in.
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert" style="border-radius: 9px; font-size: 0.88rem;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_to) ?>" />

            <div class="mb-3">
                <label for="email" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Work Email</label>
                <input type="email" name="email" id="email" class="form-control form-control-bookstore" placeholder="you@company.com" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required />
            </div>

            <div class="mb-4">
                <label for="password" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Password</label>
                <input type="password" name="password" id="password" class="form-control form-control-bookstore" placeholder="••••••••" required />
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 py-2">Sign In</button>
        </form>

        <p class="text-center text-muted mt-4 mb-0" style="font-size: 0.86rem;">
            New to BookStore? <a href="register.php" class="text-decoration-none" style="color: var(--primary); font-weight:600;">Create an account</a>
        </p>
        
        <div class="mt-4 pt-3 border-top text-center text-muted" style="font-size: 0.75rem;">
            <p class="mb-1"><strong>Default Admin Credentials:</strong><br>admin@bookstore.com / Admin@12345</p>
            <p class="mb-0"><strong>Default User Credentials:</strong><br>user@bookstore.com / User@12345</p>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
