<?php
require_once 'config/db.php';
start_secure_session();

// Check if user is authenticated (Optional page access depending on login but standard requires redirect to login if not)
if (!isset($_SESSION['userId'])) {
    header("Location: index.php");
    exit;
}

$isLoggedIn = true;
$dashboardUrl = ($_SESSION['roleName'] === 'Admin') ? 'admin_dashboard.php' : 'dashboard.php';
$dashboardName = ($_SESSION['roleName'] === 'Admin') ? 'Admin Panel' : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Schedules</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific layouts for schedules page */
        main { flex:1; padding:2rem 1.25rem 4rem; }
        .shell { max-width:var(--max); margin:0 auto; }
        .header-section { margin-bottom:2rem; }
        .header-section h1 { font-size:2.2rem; font-weight:700; margin-bottom:0.4rem; }
        .header-section p { color:var(--text-muted); font-size:0.95rem; }
        
        .calendar-card {
            background:var(--surface); border:1px solid var(--border);
            border-radius:var(--radius); padding:1.5rem; margin-bottom:1.5rem;
        }
        .calendar-header {
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:1.5rem; border-bottom:1px solid var(--border);
            padding-bottom:0.75rem;
        }
        .calendar-header h2 { font-size:1.25rem; font-weight:600; }
        .calendar-header .range { font-size:0.83rem; color:var(--text-muted); }
        
        .calendar-grid {
            display:grid; grid-template-columns: 1fr; gap: 1rem;
        }
        @media (min-width: 760px) {
            .calendar-grid { grid-template-columns: repeat(7, 1fr); }
        }
        
        .day-column {
            background:var(--surface-2); border:1px solid var(--border);
            border-radius:9px; padding:1rem 0.75rem;
            display:flex; flex-direction:column; gap:0.75rem; min-height:160px;
        }
        .day-name {
            font-size:0.75rem; font-weight:700; text-transform:uppercase;
            letter-spacing:0.04em; color:var(--text-faint); margin-bottom:0.25rem;
            border-bottom:1px solid var(--border); padding-bottom:0.4rem;
        }
        
        .shift-card {
            background:var(--surface); border:1px solid var(--border);
            border-left: 3px solid var(--amber); border-radius:6px;
            padding:0.6rem; font-size:0.8rem;
        }
        .shift-card.empty { border-left-color: var(--text-faint); opacity: 0.55; }
        .shift-title { font-weight:600; color:var(--text); margin-bottom:0.15rem; }
        .shift-time { color:var(--text-muted); font-size:0.72rem; }
        .shift-assign { font-size:0.72rem; color:var(--text-faint); margin-top:0.35rem; }
        
        .note-card {
            background:var(--surface); border:1px solid var(--border);
            border-radius:var(--radius); padding:1.5rem; line-height:1.5; font-size:0.88rem;
        }
        .note-card h3 { font-size:1.1rem; margin-bottom:0.5rem; }
        .note-card p { color:var(--text-muted); }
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
        <a href="<?= $dashboardUrl ?>" class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z" fill="#161005"/></svg>
            </span>
            Nightshift
        </a>

        <nav class="nav-links d-none d-md-flex" aria-label="Primary">
            <a href="<?= $dashboardUrl ?>"><?= $dashboardName ?></a>
            <a href="schedules.php" class="active">Schedules</a>
            <a href="team.php">Team</a>
            <a href="pricing.php">Pricing</a>
            <a href="help.php">Help</a>
        </nav>

        <div class="nav-actions">
            <a href="profile.php" class="btn-custom btn-custom-ghost me-2">Settings</a>
            <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
        </div>
    </div>
</header>

<!-- ================= MAIN CONTENT ================= -->
<main class="container-fluid">
    <div class="shell">
        
        <div class="header-section">
            <span class="eyebrow-custom">Roster Schedule</span>
            <h1>Shift Schedule</h1>
            <p>Monitor your active shifts and check teammate coverage timings below.</p>
        </div>

        <!-- Calendar Card Roster -->
        <div class="calendar-card">
            <div class="calendar-header">
                <h2>Weekly Calendar</h2>
                <span class="range mono">Aug 11 - Aug 17, 2026</span>
            </div>

            <div class="calendar-grid">
                <!-- Mon -->
                <div class="day-column">
                    <div class="day-name">Mon 11</div>
                    <div class="shift-card">
                        <div class="shift-title">Night Shift</div>
                        <div class="shift-time">10:00 PM - 06:00 AM</div>
                        <div class="shift-assign">Assigned: You</div>
                    </div>
                </div>

                <!-- Tue -->
                <div class="day-column">
                    <div class="day-name">Tue 12</div>
                    <div class="shift-card">
                        <div class="shift-title">Night Shift</div>
                        <div class="shift-time">10:00 PM - 06:00 AM</div>
                        <div class="shift-assign">Assigned: You</div>
                    </div>
                </div>

                <!-- Wed -->
                <div class="day-column">
                    <div class="day-name">Wed 13</div>
                    <div class="shift-card empty">
                        <div class="shift-title">Day Off</div>
                        <div class="shift-time">No shift scheduled</div>
                    </div>
                </div>

                <!-- Thu -->
                <div class="day-column">
                    <div class="day-name">Thu 14</div>
                    <div class="shift-card" style="border-left-color: var(--blue);">
                        <div class="shift-title">Evening Shift</div>
                        <div class="shift-time">04:00 PM - 12:00 AM</div>
                        <div class="shift-assign">Assigned: Jordan Lee</div>
                    </div>
                </div>

                <!-- Fri -->
                <div class="day-column">
                    <div class="day-name">Fri 15</div>
                    <div class="shift-card">
                        <div class="shift-title">Night Shift</div>
                        <div class="shift-time">10:00 PM - 06:00 AM</div>
                        <div class="shift-assign">Assigned: You</div>
                    </div>
                </div>

                <!-- Sat -->
                <div class="day-column">
                    <div class="day-name">Sat 16</div>
                    <div class="shift-card empty">
                        <div class="shift-title">Day Off</div>
                        <div class="shift-time">No shift scheduled</div>
                    </div>
                </div>

                <!-- Sun -->
                <div class="day-column">
                    <div class="day-name">Sun 17</div>
                    <div class="shift-card" style="border-left-color: var(--blue);">
                        <div class="shift-title">Day Shift</div>
                        <div class="shift-time">08:00 AM - 04:00 PM</div>
                        <div class="shift-assign">Assigned: System Admin</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shift Swap details -->
        <div class="note-card">
            <h3>Shift swaps & Coverage Rules</h3>
            <p>Need to swap a shift? Roster members can request shift swaps directly through the team panel. Please make requests at least 12 hours before your shift begins to ensure team members have enough time to respond.</p>
        </div>

    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer>
    <div class="footer-inner">
        <div class="copyright">
            <span>© 2026 Nightshift, Inc. All rights reserved.</span>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Shared JS Helper -->
<script src="assets/js/main.js"></script>
</body>
</html>
