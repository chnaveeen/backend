<?php
require_once 'config/db.php';
start_secure_session();

// Protect page
if (!isset($_SESSION['userId'])) {
    header("Location: index.php");
    exit;
}

try {
    // Fetch all teammates from DB
    $stmt = $pdo->query("
        SELECT u.name, u.email, u.phone, u.profile_picture, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        ORDER BY u.name ASC
    ");
    $teammates = $stmt->fetchAll();
} catch (\Exception $e) {
    die("An error occurred loading team roster.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Team Roster</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific page layouts for Team page */
        main { flex: 1; padding: 2rem 1.25rem 4rem; }
        .shell { max-width: var(--max); margin: 0 auto; }
        
        .header-section { margin-bottom: 3rem; }
        .header-section h1 { font-size: 2.2rem; font-weight: 700; margin-bottom: 0.4rem; }
        .header-section p { color: var(--text-muted); font-size: 0.95rem; }
        
        /* Team Cards Grid */
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.5rem;
        }
        
        .team-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: transform .15s, border-color .15s;
        }
        
        .team-card:hover {
            transform: translateY(-2px);
            border-color: var(--text-faint);
        }
        
        .team-avatar {
            width: 76px; height: 76px; border-radius: 50%; object-fit: cover;
            border: 2px solid var(--border); background: var(--surface-2);
            margin-bottom: 1rem;
        }
        
        .team-avatar-letters {
            width: 76px; height: 76px; border-radius: 50%;
            background: linear-gradient(135deg, var(--amber), var(--amber-dim));
            color: #161005; font-size: 1.8rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            border: 2px solid var(--border);
            margin-bottom: 1rem;
        }
        
        .team-name { font-size: 1.1rem; font-weight: 600; margin-bottom: 0.2rem; }
        .team-role {
            font-size: 0.72rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.04em; color: var(--text-muted);
            background: var(--surface-2); border: 1px solid var(--border);
            padding: 0.15rem 0.5rem; border-radius: 100px;
            margin-bottom: 1.25rem;
        }
        
        .contact-details {
            width: 100%; border-top: 1px solid var(--border);
            padding-top: 1rem; display: flex; flex-direction: column; gap: 0.6rem;
            text-align: left; font-size: 0.82rem;
        }
        
        .detail-row { display: flex; flex-direction: column; gap: 0.15rem; }
        .detail-lbl { font-size: 0.68rem; text-transform: uppercase; color: var(--text-faint); font-weight: 600; }
        .detail-val { color: var(--text-muted); word-break: break-all; }
        
        .mobile-panel {
            display: none;
            flex-direction: column;
            border-bottom: 1px solid var(--border);
            background: var(--surface);
            padding: 0.75rem 1.25rem 1.1rem;
        }
        .mobile-panel.open { display: flex; }
        .mobile-panel a {
            padding: 0.7rem 0.2rem; font-size: 0.95rem; color: var(--text-muted);
            border-bottom: 1px solid var(--border);
        }
        .mobile-panel a.active { color: var(--text); font-weight: 600; }
        .mobile-panel a:last-of-type { border-bottom: none; }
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
            <a href="team.php" class="active">Team</a>
            <a href="pricing.php">Pricing</a>
            <a href="help.php">Help</a>
        </nav>

        <div class="nav-actions">
            <?php if ($_SESSION['roleName'] === 'Admin'): ?>
                <a href="admin_dashboard.php" class="btn-custom btn-custom-ghost me-2">Admin Panel</a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn-custom btn-custom-ghost me-2">Dashboard</a>
            <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
        </div>
    </div>
</header>

<!-- ================= MAIN CONTENT ================= -->
<main class="container-fluid">
    <div class="shell">
        
        <div class="header-section">
            <span class="eyebrow-custom">Night Shift Crew</span>
            <h1>Team Roster</h1>
            <p>Meet the roster members who cover the hours when the rest of the world is asleep.</p>
        </div>

        <!-- Teammate Cards Grid -->
        <div class="team-grid" id="teamGrid">
            <?php foreach ($teammates as $t): 
                // Calculate Initials
                $initials = '';
                $nameParts = explode(' ', $t['name']);
                foreach ($nameParts as $part) {
                    if (!empty($part)) {
                        $initials .= strtoupper($part[0]);
                    }
                }
                $initials = substr($initials, 0, 2);
            ?>
                <div class="team-card">
                    <?php if (!empty($t['profile_picture']) && file_exists($t['profile_picture'])): ?>
                        <img class="team-avatar" src="<?= htmlspecialchars($t['profile_picture']) ?>" alt="Avatar" />
                    <?php else: ?>
                        <div class="team-avatar-letters"><?= htmlspecialchars($initials) ?></div>
                    <?php endif; ?>

                    <div class="team-name"><?= htmlspecialchars($t['name']) ?></div>
                    <span class="team-role"><?= htmlspecialchars($t['role_name']) ?></span>

                    <div class="contact-details">
                        <div class="detail-row">
                            <span class="detail-lbl">Email</span>
                            <span class="detail-val"><?= htmlspecialchars($t['email']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-lbl">Phone</span>
                            <span class="detail-val"><?= !empty($t['phone']) ? htmlspecialchars($t['phone']) : '—' ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer>
    <div class="footer-inner">
        <div class="copyright">
            <span>© 2026 Nightshift, Inc.</span>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Shared JS Helper -->
<script src="assets/js/main.js"></script>
</body>
</html>
