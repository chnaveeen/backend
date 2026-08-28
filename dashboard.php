<?php
require_once 'config/db.php';
start_secure_session();

// Protect the page
if (!isset($_SESSION['userId'])) {
    header("Location: index.php");
    exit;
}

$currentUserId = $_SESSION['userId'];

try {
    // Fetch latest user details from MySQL
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.phone, u.profile_picture, r.role_name 
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.id = ?
    ");
    $stmt->execute([$currentUserId]);
    $user = $stmt->fetch();

    if (!$user) {
        // Safe fallback if account was removed
        header("Location: logout.php");
        exit;
    }

    $name = htmlspecialchars($user['name']);
    $email = htmlspecialchars($user['email']);
    $phone = !empty($user['phone']) ? htmlspecialchars($user['phone']) : '—';
    $roleName = htmlspecialchars($user['role_name']);
    $profilePic = $user['profile_picture'];

    // Generate Initials if no profile picture is uploaded
    $initials = '';
    $nameParts = explode(' ', $user['name']);
    foreach ($nameParts as $part) {
        if (!empty($part)) {
            $initials .= strtoupper($part[0]);
        }
    }
    $initials = substr($initials, 0, 2);

} catch (\Exception $e) {
    die("An error occurred loading dashboard data.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Dashboard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific layouts for Dashboard */
        main { flex: 1; padding: 2rem 1.25rem 4rem; }
        .shell { max-width: var(--max); margin: 0 auto; }
        .welcome-header { margin-bottom: 2rem; }
        .welcome-header h1 { font-size: 2.2rem; font-weight: 700; margin-bottom: 0.4rem; }
        .welcome-header p { color: var(--text-muted); font-size: 0.95rem; }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        @media (min-width: 900px) {
            .dashboard-grid { grid-template-columns: 280px 1fr; }
        }
        
        /* Sidebar layout */
        .profile-sidebar {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem 1.4rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            height: fit-content;
        }
        .avatar-wrap { position: relative; margin-bottom: 1.25rem; }
        .avatar {
            width: 110px; height: 110px; border-radius: 50%; object-fit: cover;
            border: 3px solid var(--border); background: var(--surface-2);
        }
        .avatar-letters {
            width: 110px; height: 110px; border-radius: 50%;
            background: linear-gradient(135deg, var(--amber), var(--amber-dim));
            color: #161005; font-size: 2.5rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            border: 3px solid var(--border);
        }
        .profile-sidebar h2 { font-size: 1.25rem; margin-bottom: 0.25rem; word-break: break-all; }
        .profile-sidebar .role-badge {
            font-size: 0.75rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.05em; color: var(--text-muted);
            background: var(--surface-2); border: 1px solid var(--border);
            padding: 0.2rem 0.6rem; border-radius: 100px; margin-bottom: 1.5rem;
        }
        
        .profile-info-list {
            width: 100%; border-top: 1px solid var(--border);
            padding-top: 1.25rem; text-align: left;
            display: flex; flex-direction: column; gap: 0.9rem;
        }
        .info-item { display: flex; flex-direction: column; gap: 0.2rem; }
        .info-label { font-size: 0.72rem; text-transform: uppercase; color: var(--text-faint); font-weight: 600; letter-spacing: 0.04em; }
        .info-val { font-size: 0.88rem; color: var(--text); word-break: break-all; }
        
        /* Dashboard content panels */
        .panel-cards { display: flex; flex-direction: column; gap: 1.5rem; }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.2rem;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.4rem;
        }
        .stat-card .label { font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.4rem; font-weight: 500; }
        .stat-card .val { font-size: 1.8rem; font-family: 'Space Grotesk', sans-serif; font-weight: 700; color: var(--amber); }
        
        .action-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            position: relative;
            overflow: hidden;
        }
        .action-card h3 { font-size: 1.25rem; font-weight: 600; }
        .action-card p { color: var(--text-muted); font-size: 0.9rem; line-height: 1.55; max-width: 60ch; }
    </style>
</head>
<body>

<div class="backdrop">
    <div class="glow amber"></div>
    <div class="glow blue"></div>
</div>

<!-- ================= NAVBAR ================= -->
<header class="navbar-custom">
    <div class="nav-inner">
        <a href="dashboard.php" class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z" fill="#161005"/></svg>
            </span>
            Nightshift
        </a>

        <nav class="nav-links d-none d-md-flex" aria-label="Primary">
            <a href="schedules.php">Schedules</a>
            <a href="team.php">Team</a>
            <a href="pricing.php">Pricing</a>
            <a href="help.php">Help</a>
        </nav>

        <div class="nav-actions">
            <?php if ($_SESSION['roleName'] === 'Admin'): ?>
                <a href="admin_dashboard.php" class="btn-custom btn-custom-ghost me-2">Admin Dashboard</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
            <button class="d-md-none btn-custom btn-custom-ghost" id="menuToggle" aria-label="Toggle menu" aria-expanded="false" style="padding: 6px 10px;">
                <svg id="menuIconOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                <svg id="menuIconClose" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <div class="mobile-panel" id="mobilePanel">
        <a href="schedules.php">Schedules</a>
        <a href="team.php">Team</a>
        <a href="pricing.php">Pricing</a>
        <a href="help.php">Help</a>
        <?php if ($_SESSION['roleName'] === 'Admin'): ?>
            <a href="admin_dashboard.php">Admin Panel</a>
        <?php endif; ?>
        <a href="logout.php" class="text-danger">Sign out</a>
    </div>
</header>

<!-- ================= MAIN ================= -->
<main class="container-fluid">
    <div class="shell">
        <div class="welcome-header">
            <span class="eyebrow-custom">Roster Member Overview</span>
            <h1>Welcome back, <?= $name ?>!</h1>
            <p>You are clocked in as a <strong><?= $roleName ?></strong>. Check your shifts and details below.</p>
        </div>

        <div class="dashboard-grid">
            
            <!-- Profile Sidebar -->
            <div class="profile-sidebar">
                <div class="avatar-wrap">
                    <?php if (!empty($profilePic) && file_exists($profilePic)): ?>
                        <img class="avatar" src="<?= htmlspecialchars($profilePic) ?>" alt="Profile avatar" />
                    <?php else: ?>
                        <div class="avatar-letters"><?= htmlspecialchars($initials) ?></div>
                    <?php endif; ?>
                </div>

                <h2><?= $name ?></h2>
                <span class="role-badge"><?= $roleName ?></span>

                <div class="profile-info-list">
                    <div class="info-item">
                        <span class="info-label">Email address</span>
                        <span class="info-val"><?= $email ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Phone contact</span>
                        <span class="info-val"><?= $phone ?></span>
                    </div>
                </div>

                <a href="profile.php" class="btn-custom btn-custom-edit w-100 mt-4">Edit Profile</a>
            </div>

            <!-- Dashboard Statistics and Shifts Info -->
            <div class="panel-cards">
                
                <!-- Quick Stats Row -->
                <div class="stats-row">
                    <div class="stat-card">
                        <div class="label">Total hours (this week)</div>
                        <div class="val mono">38.5h</div>
                    </div>
                    <div class="stat-card">
                        <div class="label">Upcoming shifts scheduled</div>
                        <div class="val mono">4</div>
                    </div>
                    <div class="stat-card">
                        <div class="label">Swaps pending approval</div>
                        <div class="val mono">1</div>
                    </div>
                </div>

                <!-- Schedule Card (Dynamic context) -->
                <div class="action-card">
                    <h3>Your next upcoming shift</h3>
                    <p><strong>Tonight, 10:00 PM — 06:00 AM</strong> (8.0 hrs)<br>
                    Role duty: Night Supervisor | Location: Core Ward A</p>
                    <div class="d-flex gap-2">
                        <a href="schedules.php" class="btn-custom btn-custom-primary">View Full Schedule</a>
                        <button class="btn-custom btn-custom-ghost" onclick="alert('Swap request form opened!')">Request swap</button>
                    </div>
                </div>

                <!-- Announcement banner -->
                <div class="action-card" style="border-left: 4px solid var(--amber);">
                    <h3>Co-workers Roster Notice</h3>
                    <p>The schedules for next month will lock on Sunday at midnight. Please submit all holiday or leave swap requests to the roster controller prior to the lockout threshold.</p>
                </div>

            </div>

        </div>
    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer>
    <div class="footer-inner">
        <div class="copyright">
            <span>© 2026 Nightshift, Inc.</span>
            <span>Premium Roster Scheduling Control.</span>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Shared JS Helper -->
<script src="assets/js/main.js"></script>
</body>
</html>
