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
    <title>Nightshift — Pricing</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific layouts for pricing page */
        main { flex:1; padding:3rem 1.25rem 5rem; }
        .shell { max-width:var(--max); margin:0 auto; text-align:center; }
        .header-section { margin-bottom:3.5rem; }
        .header-section h1 { font-size:2.5rem; font-weight:700; margin-bottom:0.6rem; }
        .header-section p { color:var(--text-muted); font-size:1.05rem; max-width:55ch; margin:0 auto; line-height:1.55; }
        
        .pricing-grid {
            display:grid; grid-template-columns: 1fr; gap:1.75rem;
            max-width:960px; margin:0 auto; text-align:left;
        }
        @media (min-width: 760px) {
            .pricing-grid { grid-template-columns: repeat(3, 1fr); }
        }
        
        .pricing-card {
            background:var(--surface); border:1px solid var(--border);
            border-radius:var(--radius); padding:2.2rem 1.6rem;
            display:flex; flex-direction:column; position:relative;
            transition:transform .2s, border-color .2s;
        }
        .pricing-card:hover { transform:translateY(-4px); border-color:var(--text-faint); }
        .pricing-card.featured {
            border-color:var(--amber);
            box-shadow: 0 15px 40px -15px rgba(245,166,35,0.25);
        }
        .pricing-card.featured::before {
            content:'POPULAR'; position:absolute; top:-12px; right:20px;
            font-size:0.65rem; font-weight:700; letter-spacing:0.06em;
            background:var(--amber); color:#161005; padding:0.25rem 0.65rem; border-radius:100px;
        }
        
        .plan-name { font-size:1.15rem; font-weight:600; color:var(--text); margin-bottom:0.35rem; }
        .plan-desc { font-size:0.83rem; color:var(--text-muted); line-height:1.45; margin-bottom:1.5rem; height:45px; }
        
        .price-row { display:flex; align-items:baseline; gap:0.2rem; margin-bottom:1.75rem; border-bottom:1px solid var(--border); padding-bottom:1.25rem; }
        .price-amount { font-size:2.25rem; font-family:'Space Grotesk', sans-serif; font-weight:700; color:var(--text); }
        .price-term { font-size:0.83rem; color:var(--text-faint); }
        
        .features-list { display:flex; flex-direction:column; gap:0.85rem; margin-bottom:2.2rem; flex:1; }
        .feature-item { display:flex; align-items:center; gap:0.6rem; font-size:0.86rem; color:var(--text-muted); }
        .feature-item svg { color:var(--amber); flex-shrink:0; }
        
        .pricing-btn {
            width:100%; border:none; border-radius:9px; padding:0.75rem;
            font-size:0.9rem; font-weight:700; text-align:center; transition:background .15s, transform .1s;
        }
        .pricing-btn:active { transform:scale(0.985); }
        .btn-outline { background:var(--surface-2); color:var(--text); border:1px solid var(--border); }
        .btn-outline:hover { background:var(--surface); border-color:var(--text-muted); }
        
        .btn-featured { background:var(--amber); color:#161005; }
        .btn-featured:hover { background:#ffb63e; }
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
            <a href="pricing.php" class="active">Pricing</a>
            <a href="help.php">Help</a>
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
            <span class="eyebrow-custom">Pricing Plans</span>
            <h1>Plans that grow with your team.</h1>
            <p>Simple, transparent pricing built for teams of all sizes. No hidden setup fees.</p>
        </div>

        <div class="pricing-grid">
            
            <!-- Card 1: Starter -->
            <div class="pricing-card">
                <h3 class="plan-name">Starter</h3>
                <p class="plan-desc">For small crews managing shift times and contacts.</p>
                <div class="price-row">
                    <span class="price-amount">$0</span>
                    <span class="price-term">/ forever</span>
                </div>
                <ul class="features-list">
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Up to 5 roster members
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Basic shift scheduling
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Profile avatars
                    </li>
                </ul>
                <button class="pricing-btn btn-outline" onclick="window.location.href='index.php'">Choose Starter</button>
            </div>

            <!-- Card 2: Professional -->
            <div class="pricing-card featured">
                <h3 class="plan-name">Professional</h3>
                <p class="plan-desc">For active 24/7 night-crews requiring flexible swap pipelines.</p>
                <div class="price-row">
                    <span class="price-amount">$29</span>
                    <span class="price-term">/ month</span>
                </div>
                <ul class="features-list">
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Unlimited roster members
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Shift swap pipeline
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Instant notifications
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Roster metrics & stats
                    </li>
                </ul>
                <button class="pricing-btn btn-featured" onclick="window.location.href='index.php'">Try Professional</button>
            </div>

            <!-- Card 3: Enterprise -->
            <div class="pricing-card">
                <h3 class="plan-name">Enterprise</h3>
                <p class="plan-desc">For multi-location setups with custom payroll connections.</p>
                <div class="price-row">
                    <span class="price-amount">Custom</span>
                    <span class="price-term">/ contact sales</span>
                </div>
                <ul class="features-list">
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Multi-branch control
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        SLA support guarantees
                    </li>
                    <li class="feature-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                        Custom API integrations
                    </li>
                </ul>
                <button class="pricing-btn btn-outline" onclick="alert('Contacting sales system...')">Contact Sales</button>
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
</body>
</html>
