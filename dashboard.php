<?php
require_once __DIR__ . '/backend/middleware/require_login.php';

// Redirect Admin to their dashboard
if ((int)$_SESSION['role_id'] === 1) {
    header('Location: admin_dashboard.php');
    exit;
}

// Fetch fresh user data from DB to reflect updates immediately
require_once __DIR__ . '/backend/config/database.php';
try {
    $stmt = $pdo->prepare("SELECT name, email, phone, profile_picture FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // If user was deleted from the database
        header('Location: backend/auth/logout.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Dashboard select error: " . $e->getMessage());
    $user = [
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'phone' => '',
        'profile_picture' => null
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Nightshift — Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg: #0F1419;
    --surface: #171E26;
    --surface-2: #1E2730;
    --border: #2A3440;
    --amber: #F5A623;
    --amber-dim: #C9871A;
    --blue: #4A9EFF;
    --text: #F4F1EA;
    --text-muted: #8B94A3;
    --text-faint: #5C6572;
    --danger: #E5654E;
    --success: #4ADF80;
    --radius: 14px;
    --max: 1180px;
  }

  *{ box-sizing:border-box; margin:0; padding:0; }
  html{ scroll-behavior:smooth; }
  body{
    background:var(--bg);
    color:var(--text);
    font-family:'Inter', system-ui, sans-serif;
    -webkit-font-smoothing:antialiased;
    min-height:100vh;
    display:flex;
    flex-direction:column;
  }
  h1,h2,h3, .display{ font-family:'Space Grotesk', sans-serif; letter-spacing:-0.01em; }
  .mono{ font-family:'JetBrains Mono', monospace; letter-spacing:0.02em; }
  a{ color:inherit; text-decoration:none; }
  button{ font-family:inherit; cursor:pointer; }

  ::selection{ background:var(--amber); color:#12100C; }

  :focus-visible{
    outline: 2px solid var(--amber);
    outline-offset: 2px;
  }

  /* ---------- Ambient backdrop ---------- */
  .backdrop{
    position:fixed; inset:0; z-index:-1; overflow:hidden;
  }
  .glow{
    position:absolute;
    width:60vw; height:60vw; max-width:600px; max-height:600px;
    border-radius:50%;
    filter:blur(90px);
    opacity:0.16;
  }
  .glow.amber{ background:var(--amber); top:-10%; left:-10%; }
  .glow.blue{ background:var(--blue); bottom:-15%; right:-10%; opacity:0.10; }

  /* ================= NAVBAR ================= */
  .navbar{
    position:sticky; top:0; z-index:40;
    background:rgba(15,20,25,0.85);
    backdrop-filter: blur(10px);
    border-bottom:1px solid var(--border);
  }
  .nav-inner{
    max-width:var(--max); margin:0 auto;
    display:flex; align-items:center; justify-content:space-between;
    padding:0.9rem 1.25rem;
  }
  .brand{ display:flex; align-items:center; gap:0.55rem; font-weight:700; font-size:1.05rem; }
  .brand-mark{
    width:30px; height:30px; border-radius:9px;
    background:linear-gradient(135deg, var(--amber), var(--amber-dim));
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0;
  }
  .nav-links{ display:none; gap:1.75rem; align-items:center; }
  .nav-links a{ font-size:0.9rem; color:var(--text-muted); transition:color .15s; }
  .nav-links a:hover, .nav-links a.active{ color:var(--text); }
  .nav-links a.active{ font-weight:600; }

  .nav-actions{ display:flex; align-items:center; gap:0.6rem; }
  .btn{
    border:none; border-radius:9px; padding:0.55rem 1rem;
    font-size:0.85rem; font-weight:600; transition:transform .12s, opacity .12s, background .15s;
  }
  .btn:active{ transform: scale(0.97); }
  .btn-ghost{ background:transparent; color:var(--text-muted); }
  .btn-ghost:hover{ color:var(--text); background:var(--surface); }
  .btn-primary{
    background:var(--amber); color:#161005;
  }
  .btn-primary:hover{ background:#ffb63e; }

  .menu-toggle{
    background:transparent; border:1px solid var(--border); border-radius:9px;
    width:38px; height:38px; display:flex; align-items:center; justify-content:center;
    color:var(--text);
  }

  .mobile-panel{
    display:none;
    flex-direction:column;
    border-bottom:1px solid var(--border);
    background:var(--surface);
    padding:0.75rem 1.25rem 1.1rem;
  }
  .mobile-panel.open{ display:flex; }
  .mobile-panel a{
    padding:0.7rem 0.2rem; font-size:0.95rem; color:var(--text-muted);
    border-bottom:1px solid var(--border);
  }
  .mobile-panel a.active{ color:var(--text); font-weight:600; }
  .mobile-panel a:last-of-type{ border-bottom:none; }

  @media (min-width:760px){
    .nav-links{ display:flex; }
    .menu-toggle{ display:none; }
  }

  /* ================= MAIN CONTENT ================= */
  main{ flex:1; padding:2rem 1.25rem 4rem; }
  .shell{ max-width:var(--max); margin:0 auto; }

  .welcome-header{ margin-bottom:2rem; }
  .eyebrow{
    display:inline-flex; align-items:center; gap:0.4rem;
    font-size:0.72rem; text-transform:uppercase;
    color:var(--amber); font-weight:600; letter-spacing:0.08em;
    background:rgba(245,166,35,0.1);
    border:1px solid rgba(245,166,35,0.25);
    padding:0.3rem 0.65rem; border-radius:100px;
    margin-bottom:0.75rem;
  }
  .welcome-header h1{ font-size:2.2rem; font-weight:700; margin-bottom:0.4rem; }
  .welcome-header p{ color:var(--text-muted); font-size:0.95rem; }

  .dashboard-grid{
    display:grid;
    grid-template-columns:1fr;
    gap:1.5rem;
  }
  @media (min-width: 900px) {
    .dashboard-grid{ grid-template-columns: 280px 1fr; }
  }

  /* Profile Overview Sidebar Card */
  .profile-sidebar{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.75rem 1.4rem;
    display:flex;
    flex-direction:column;
    align-items:center;
    text-align:center;
    height:fit-content;
  }
  .avatar-wrap{ position:relative; margin-bottom:1.25rem; }
  .avatar{
    width:110px;
    height:110px;
    border-radius:50%;
    object-fit:cover;
    border:3px solid var(--border);
    background:var(--surface-2);
  }
  .avatar-letters{
    width:110px;
    height:110px;
    border-radius:50%;
    background:linear-gradient(135deg, var(--amber), var(--amber-dim));
    color:#161005;
    font-size:2.5rem;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    border:3px solid var(--border);
  }
  .profile-sidebar h2{ font-size:1.25rem; margin-bottom:0.25rem; word-break:break-all; }
  .profile-sidebar .role-badge{
    font-size:0.75rem;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:0.05em;
    color:var(--text-muted);
    background:var(--surface-2);
    border:1px solid var(--border);
    padding:0.2rem 0.6rem;
    border-radius:100px;
    margin-bottom:1.5rem;
  }
  .profile-info-list{
    width:100%;
    border-top:1px solid var(--border);
    padding-top:1.25rem;
    text-align:left;
    display:flex;
    flex-direction:column;
    gap:0.9rem;
  }
  .info-item{ display:flex; flex-direction:column; gap:0.2rem; }
  .info-label{ font-size:0.72rem; text-transform:uppercase; color:var(--text-faint); font-weight:600; letter-spacing:0.04em; }
  .info-val{ font-size:0.88rem; color:var(--text); word-break:break-all; }

  /* Dashboard Panels */
  .panel-cards{ display:flex; flex-direction:column; gap:1.5rem; }
  
  .stats-row{
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap:1.2rem;
  }
  .stat-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.4rem;
  }
  .stat-card .label{ font-size:0.78rem; color:var(--text-muted); margin-bottom:0.4rem; font-weight:500; }
  .stat-card .val{ font-size:1.8rem; font-family:'Space Grotesk', sans-serif; font-weight:700; color:var(--amber); }

  .action-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.75rem 1.5rem;
    display:flex;
    flex-direction:column;
    gap:1rem;
    position:relative;
    overflow:hidden;
  }
  .action-card h3{ font-size:1.25rem; font-weight:600; }
  .action-card p{ color:var(--text-muted); font-size:0.9rem; line-height:1.55; max-width:60ch; }
  
  .action-card .btn-primary{ width:fit-content; margin-top:0.5rem; display:inline-flex; align-items:center; gap:0.5rem; }

  /* ================= FOOTER ================= */
  footer{ border-top:1px solid var(--border); background:var(--surface); margin-top:auto; }
  .footer-inner{ max-width:var(--max); margin:0 auto; padding:1.5rem 1.25rem; display:flex; flex-direction:column; gap:1rem; align-items:center; justify-content:space-between; }
  .copyright{ font-size:0.78rem; color:var(--text-faint); text-align:center; }
  @media (min-width:600px){
    .footer-inner{ flex-direction:row; }
  }
</style>
</head>
<body>

<div class="backdrop">
  <div class="glow amber"></div>
  <div class="glow blue"></div>
</div>

<!-- ================= NAVBAR ================= -->
<header class="navbar">
  <div class="nav-inner">
    <a href="dashboard.php" class="brand">
      <span class="brand-mark" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z" fill="#161005"/></svg>
      </span>
      Nightshift
    </a>

    <nav class="nav-links" aria-label="Primary">
      <a href="dashboard.php" class="active">Dashboard</a>
      <a href="profile.php">Profile Settings</a>
    </nav>

    <div class="nav-actions">
      <a href="backend/auth/logout.php" class="btn btn-ghost">Logout</a>
      <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu" aria-expanded="false">
        <svg id="menuIconOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        <svg id="menuIconClose" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
  </div>

  <div class="mobile-panel" id="mobilePanel">
    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="profile.php">Profile Settings</a>
    <a href="backend/auth/logout.php">Logout</a>
  </div>
</header>

<!-- ================= MAIN ================= -->
<main>
  <div class="shell">
    
    <div class="welcome-header">
      <span class="eyebrow">User Dashboard</span>
      <h1>Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h1>
      <p>Manage your Nightshift profile and view active roster statistics.</p>
    </div>

    <div class="dashboard-grid">
      
      <!-- Profile Overview Sidebar -->
      <aside class="profile-sidebar">
        <div class="avatar-wrap">
          <?php if (!empty($user['profile_picture']) && file_exists(__DIR__ . '/' . $user['profile_picture'])): ?>
            <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile avatar" class="avatar" />
          <?php else: ?>
            <div class="avatar-letters"><?php echo strtoupper(substr(htmlspecialchars($user['name']), 0, 1)); ?></div>
          <?php endif; ?>
        </div>
        <h2><?php echo htmlspecialchars($user['name']); ?></h2>
        <span class="role-badge"><?php echo htmlspecialchars($_SESSION['role_name']); ?></span>

        <div class="profile-info-list">
          <div class="info-item">
            <span class="info-label">Email Address</span>
            <span class="info-val"><?php echo htmlspecialchars($user['email']); ?></span>
          </div>
          <div class="info-item">
            <span class="info-label">Phone Number</span>
            <span class="info-val"><?php echo !empty($user['phone']) ? htmlspecialchars($user['phone']) : '<em style="color:var(--text-faint)">No phone added</em>'; ?></span>
          </div>
        </div>
      </aside>

      <!-- Main Panel area -->
      <section class="panel-cards">
        
        <!-- Stats Summary Section -->
        <div class="stats-row">
          <div class="stat-card">
            <div class="label">Hours Scheduled (This Week)</div>
            <div class="val">37.5</div>
          </div>
          <div class="stat-card">
            <div class="label">Active Swaps</div>
            <div class="val">0</div>
          </div>
          <div class="stat-card">
            <div class="label">Roster Health</div>
            <div class="val">100%</div>
          </div>
        </div>

        <!-- Call to action card -->
        <div class="action-card">
          <h3>Roster Details & Profile Configuration</h3>
          <p>Keep your contact details up to date so your team members can reach you for shift swaps. You can update your full name, email, phone number, and password, as well as upload a profile picture.</p>
          <a href="profile.php" class="btn btn-primary">
            Edit profile
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </a>
        </div>

        <!-- Place holder shift roster card for premium experience -->
        <div class="action-card" style="border-left: 3px solid var(--amber);">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3>Upcoming shifts</h3>
            <span class="mono" style="font-size:0.75rem; color:var(--success); background:rgba(74,223,128,0.1); border:1px solid rgba(74,223,128,0.2); padding:0.2rem 0.5rem; border-radius:5px;">Roster Live</span>
          </div>
          <p>Next shift is tomorrow starting at <strong>10:00 PM to 06:00 AM (Night shift)</strong>.</p>
        </div>

      </section>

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

<script>
  // Mobile nav toggle
  const menuToggle = document.getElementById('menuToggle');
  const mobilePanel = document.getElementById('mobilePanel');
  const iconOpen = document.getElementById('menuIconOpen');
  const iconClose = document.getElementById('menuIconClose');

  menuToggle.addEventListener('click', () => {
    const open = mobilePanel.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', open);
    iconOpen.style.display = open ? 'none' : 'block';
    iconClose.style.display = open ? 'block' : 'none';
  });
</script>
</body>
</html>
