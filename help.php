<?php
require_once 'config/db.php';
start_secure_session();

$isLoggedIn = isset($_SESSION['userId']);
$dashboardUrl = $isLoggedIn ? (($_SESSION['roleName'] === 'Admin') ? 'admin_dashboard.php' : 'dashboard.php') : 'index.php';
$dashboardName = $isLoggedIn ? (($_SESSION['roleName'] === 'Admin') ? 'Admin Panel' : 'Dashboard') : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Help Center</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific layouts for FAQ page */
        main { flex:1; padding:3rem 1.25rem 5rem; }
        .shell { max-width:var(--max); margin:0 auto; }
        .header-section { text-align:center; margin-bottom:3.5rem; }
        .header-section h1 { font-size:2.5rem; font-weight:700; margin-bottom:0.6rem; }
        .header-section p { color:var(--text-muted); font-size:1.05rem; }
        
        .faq-list { display:flex; flex-direction:column; gap:1.25rem; }
        .faq-item {
            background:var(--surface); border:1px solid var(--border);
            border-radius:var(--radius); padding:1.5rem; cursor:pointer;
            transition:border-color .15s, background .15s;
        }
        .faq-item:hover { border-color:var(--text-faint); background:rgba(23,30,38,0.85); }
        .faq-question {
            display:flex; justify-content:space-between; align-items:center;
            font-weight:600; font-size:1.05rem; color:var(--text);
        }
        .faq-question svg { color:var(--text-faint); transition:transform .2s; }
        .faq-item.open .faq-question svg { transform:rotate(180deg); color:var(--amber); }
        
        .faq-answer {
            display:none; margin-top:1rem; font-size:0.9rem; color:var(--text-muted);
            line-height:1.6; border-top:1px solid var(--border); padding-top:1rem;
        }
        .faq-item.open .faq-answer { display:block; }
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
            <?php if ($isLoggedIn): ?>
                <a href="<?= $dashboardUrl ?>"><?= $dashboardName ?></a>
            <?php endif; ?>
            <a href="schedules.php">Schedules</a>
            <a href="team.php">Team</a>
            <a href="pricing.php">Pricing</a>
            <a href="help.php" class="active">Help</a>
        </nav>

        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <a href="profile.php" class="btn-custom btn-custom-ghost me-2">Settings</a>
                <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
            <?php else: ?>
                <a href="index.php" class="btn-custom btn-custom-ghost me-2">Sign in</a>
                <a href="index.php" class="btn-custom btn-custom-primary">Get started</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- ================= MAIN CONTENT ================= -->
<main class="container-fluid">
    <div class="shell">
        
        <div class="header-section">
            <span class="eyebrow-custom">FAQs</span>
            <h1>How can we help?</h1>
            <p>Answers to common questions regarding rosters, profiles, and admin capabilities.</p>
        </div>

        <div class="faq-list">
            <!-- FAQ 1 -->
            <div class="faq-item">
                <div class="faq-question">
                    <span>How do I modify my contact details?</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                <div class="faq-answer">
                    Once logged in, click on "Profile Settings" in the navigation bar. You can update your Full Name, Email, Phone Number, change your Password, and upload a profile picture. Click "Save Changes" at the bottom to commit details.
                </div>
            </div>

            <!-- FAQ 2 -->
            <div class="faq-item">
                <div class="faq-question">
                    <span>What are the requirements for profile pictures?</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                <div class="faq-answer">
                    To ensure security, uploaded files must be valid images in JPG, JPEG, PNG, or WEBP format. The maximum file size limit is 2 MB. The system automatically sanitizes filenames and deletes previous avatars to keep server space clear.
                </div>
            </div>

            <!-- FAQ 3 -->
            <div class="faq-item">
                <div class="faq-question">
                    <span>How can I check my scheduled shifts?</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                <div class="faq-answer">
                    Click on the "Schedules" tab in the navbar. If you are logged in, it will render your active shifts timeline, details of your roster, and upcoming shift calendars.
                </div>
            </div>

            <!-- FAQ 4 -->
            <div class="faq-item">
                <div class="faq-question">
                    <span>Who is allowed to access the Roster Control Panel?</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                <div class="faq-answer">
                    Only accounts with the "Admin" role are allowed access. The PHP server implements role checks on page access and backend APIs that redirect or block standard users.
                </div>
            </div>

            <!-- FAQ 5 -->
            <div class="faq-item">
                <div class="faq-question">
                    <span>How can admins manage team members?</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                <div class="faq-answer">
                    Admins can click "Admin Panel" to view all registered users. They can create new members, edit details (such as names, emails, roles, and passwords), and delete users securely. Admins are blocked from deleting their own active accounts.
                </div>
            </div>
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
<script>
    // Toggle FAQ Accordions
    document.querySelectorAll('.faq-item').forEach(item => {
        item.addEventListener('click', () => {
            item.classList.toggle('open');
        });
    });
</script>
</body>
</html>
