<?php
require_once __DIR__ . '/backend/middleware/require_admin.php';
require_once __DIR__ . '/backend/config/database.php';

// Fetch stats for cards
try {
    // Total Users
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    // Admin Count (role_id = 1)
    $totalAdmins = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 1")->fetchColumn();
    // User Count (role_id = 2)
    $totalNormalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 2")->fetchColumn();
    // Recent Users (joined in the last 7 days)
    $totalRecent = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
} catch (PDOException $e) {
    error_log("Admin stats load database error: " . $e->getMessage());
    $totalUsers = $totalAdmins = $totalNormalUsers = $totalRecent = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Nightshift — Admin Control Panel</title>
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
    --max: 1200px;
  }

  *{ box-sizing:border-box; margin:0; padding:0; }
  body{
    background:var(--bg);
    color:var(--text);
    font-family:'Inter', system-ui, sans-serif;
    -webkit-font-smoothing:antialiased;
    min-height:100vh;
    display:flex;
    flex-direction:column;
  }
  h1,h2,h3{ font-family:'Space Grotesk', sans-serif; letter-spacing:-0.01em; }
  .mono{ font-family:'JetBrains Mono', monospace; letter-spacing:0.02em; }
  a{ color:inherit; text-decoration:none; }
  button{ font-family:inherit; cursor:pointer; }
  input, select{ font-family:inherit; }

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

  .admin-header{
    display:flex; flex-direction:column; gap:1rem; margin-bottom:2rem;
  }
  @media (min-width: 600px) {
    .admin-header{ flex-direction:row; justify-content:space-between; align-items:center; }
  }
  .header-text h1{ font-size:2.2rem; font-weight:700; margin-bottom:0.4rem; }
  .header-text p{ color:var(--text-muted); font-size:0.95rem; }
  
  .header-actions{ display:flex; align-items:center; gap:0.75rem; }

  /* Stats cards */
  .stats-grid{
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap:1.25rem;
    margin-bottom:2rem;
  }
  .stat-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.5rem;
  }
  .stat-card .label{ font-size:0.8rem; color:var(--text-muted); margin-bottom:0.4rem; font-weight:500; }
  .stat-card .val{ font-size:2.1rem; font-family:'Space Grotesk', sans-serif; font-weight:700; color:var(--amber); }

  /* Table Card styling */
  .table-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    overflow:hidden;
    margin-bottom:2rem;
  }
  .table-head{
    padding:1.25rem 1.5rem;
    border-bottom:1px solid var(--border);
    display:flex; justify-content:space-between; align-items:center;
  }
  .table-head h2{ font-size:1.25rem; font-weight:600; }
  
  .table-scroll{
    overflow-x:auto;
  }
  table{
    width:100%;
    border-collapse:collapse;
    text-align:left;
    font-size:0.9rem;
  }
  th{
    background:rgba(25,32,40,0.4);
    color:var(--text-muted);
    font-weight:600;
    font-size:0.78rem;
    text-transform:uppercase;
    letter-spacing:0.04em;
    padding:0.9rem 1.5rem;
    border-bottom:1px solid var(--border);
  }
  td{
    padding:1rem 1.5rem;
    border-bottom:1px solid var(--border);
    vertical-align:middle;
  }
  tr:last-child td{ border-bottom:none; }
  tr:hover td{ background:rgba(30,39,48,0.25); }

  /* Avatars inside table */
  .table-avatar{
    width:38px; height:38px; border-radius:50%; object-fit:cover;
    border:1px solid var(--border); background:var(--surface-2);
  }
  .table-avatar-letters{
    width:38px; height:38px; border-radius:50%;
    background:linear-gradient(135deg, var(--amber), var(--amber-dim));
    color:#161005; font-size:0.95rem; font-weight:700;
    display:flex; align-items:center; justify-content:center;
    border:1px solid var(--border);
  }

  /* Role Badges */
  .badge{
    display:inline-flex; align-items:center;
    font-size:0.75rem; font-weight:600; text-transform:uppercase;
    letter-spacing:0.03em; padding:0.15rem 0.5rem; border-radius:100px;
    border:1px solid transparent;
  }
  .badge.admin{
    color:var(--amber); background:rgba(245,166,35,0.08); border-color:rgba(245,166,35,0.2);
  }
  .badge.user{
    color:var(--blue); background:rgba(74,158,255,0.08); border-color:rgba(74,158,255,0.2);
  }

  /* Table Actions */
  .action-buttons{ display:flex; gap:0.4rem; }
  .btn-sm{
    border:none; border-radius:6px; padding:0.35rem 0.65rem;
    font-size:0.78rem; font-weight:600; transition:background .12s, color .12s;
  }
  .btn-edit{ background:var(--surface-2); color:var(--text); border:1px solid var(--border); }
  .btn-edit:hover{ background:var(--border); }
  .btn-delete{ background:rgba(229,101,78,0.1); color:var(--danger); border:1px solid rgba(229,101,78,0.2); }
  .btn-delete:hover{ background:var(--danger); color:#fff; }

  /* ================= MODAL STYLING ================= */
  .modal-overlay{
    position:fixed; inset:0; z-index:100;
    background:rgba(15,20,25,0.8);
    backdrop-filter:blur(6px);
    display:none; align-items:center; justify-content:center;
    padding:1.25rem;
  }
  .modal-overlay.open{ display:flex; }
  
  .modal-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.75rem;
    width:100%;
    max-width:480px;
    box-shadow: 0 30px 70px rgba(0,0,0,0.7);
    animation: zoom .22s ease-out;
  }
  @keyframes zoom { from{ transform:scale(0.96); opacity:0; } to{ transform:scale(1); opacity:1; } }

  .modal-head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; }
  .modal-head h3{ font-size:1.35rem; }
  .close-modal-btn{ background:none; border:none; color:var(--text-faint); display:flex; padding:0.25rem; }
  .close-modal-btn:hover{ color:var(--text-muted); }

  .field{ margin-bottom:1.1rem; }
  .field label{
    display:block; font-size:0.78rem; font-weight:600;
    color:var(--text-muted); margin-bottom:0.4rem;
  }
  .field input, .field select{
    width:100%;
    background:var(--surface-2);
    border:1px solid var(--border);
    color:var(--text);
    border-radius:9px;
    padding:0.7rem 0.8rem;
    font-size:0.9rem;
    transition:border-color .15s, background .15s;
  }
  .field select{
    appearance:none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%238B94A3' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.8rem center;
    padding-right: 2.2rem;
  }
  .field input:focus, .field select:focus{ border-color:var(--amber); background:var(--surface); outline:none; }
  .field-error{ font-size:0.75rem; color:var(--danger); margin-top:0.35rem; display:none; }
  .field.invalid input, .field.invalid select{ border-color:var(--danger); }
  .field.invalid .field-error{ display:block; }

  .modal-actions{
    display:flex; justify-content:flex-end; gap:0.75rem; margin-top:1.75rem;
  }

  .form-banner{
    padding:0.7rem 0.85rem;
    border-radius:9px;
    margin-bottom:1.1rem;
    font-size:0.85rem;
    line-height:1.4;
  }
  .form-banner.error{
    background:rgba(229,101,78,0.12); border:1px solid var(--danger); color:var(--danger);
  }
  .form-banner.success{
    background:rgba(74,223,128,0.12); border:1px solid #4ADF80; color:#4ADF80;
  }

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
    <a href="admin_dashboard.php" class="brand">
      <span class="brand-mark" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z" fill="#161005"/></svg>
      </span>
      Nightshift
    </a>

    <nav class="nav-links" aria-label="Primary">
      <a href="admin_dashboard.php" class="active">Admin Roster</a>
      <a href="profile.php">My Profile</a>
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
    <a href="admin_dashboard.php" class="active">Admin Roster</a>
    <a href="profile.php">My Profile</a>
    <a href="backend/auth/logout.php">Logout</a>
  </div>
</header>

<!-- ================= MAIN ================= -->
<main>
  <div class="shell">
    
    <div class="admin-header">
      <div class="header-text">
        <h1>Roster Control Panel</h1>
        <p>Monitor system registrations, update roles, and manage users securely.</p>
      </div>
      <div class="header-actions">
        <button class="btn btn-primary" id="openAddModalBtn">
          Add Roster Member
        </button>
      </div>
    </div>

    <!-- Quick Stats row -->
    <section class="stats-grid">
      <div class="stat-card">
        <div class="label">Total Members</div>
        <div class="val"><?php echo $totalUsers; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Admins</div>
        <div class="val"><?php echo $totalAdmins; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Standard Users</div>
        <div class="val"><?php echo $totalNormalUsers; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">New (Last 7 Days)</div>
        <div class="val"><?php echo $totalRecent; ?></div>
      </div>
    </section>

    <!-- User Management Table Section -->
    <section class="table-card">
      <div class="table-head">
        <h2>Roster Registry</h2>
        <span id="refreshIndicator" style="font-size:0.75rem; color:var(--text-faint);">Loading data...</span>
      </div>
      <div class="table-scroll">
        <table id="usersTable">
          <thead>
            <tr>
              <th style="width: 80px;">ID</th>
              <th style="width: 80px;">Avatar</th>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Created Date</th>
              <th style="width: 150px; text-align: center;">Actions</th>
            </tr>
          </thead>
          <tbody id="usersTableBody">
            <!-- Dynamically populated via JS -->
            <tr>
              <td colspan="7" style="text-align: center; color: var(--text-faint); padding: 2rem;">Loading roster members...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

  </div>
</main>

<!-- ================= ADD USER MODAL ================= -->
<div class="modal-overlay" id="addModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3>Add Roster Member</h3>
      <button class="close-modal-btn" data-target="addModal" aria-label="Close modal">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="form-banner" id="addBanner" style="display:none;"></div>
    
    <form id="addUserForm" novalidate>
      <div class="field" id="addNameField">
        <label for="addName">Full Name</label>
        <input type="text" id="addName" placeholder="Jordan Lee" required />
        <div class="field-error">Enter a valid name (letters/spaces only).</div>
      </div>
      
      <div class="field" id="addEmailField">
        <label for="addEmail">Work Email</label>
        <input type="email" id="addEmail" placeholder="you@company.com" required />
        <div class="field-error">Enter a valid email address.</div>
      </div>

      <div class="field" id="addPhoneField">
        <label for="addPhone">Phone Number</label>
        <input type="text" id="addPhone" placeholder="+15550100" />
      </div>

      <div class="field" id="addRoleField">
        <label for="addRole">System Role</label>
        <select id="addRole">
          <option value="2" selected>User (Default)</option>
          <option value="1">Admin</option>
        </select>
      </div>

      <div class="field" id="addPasswordField">
        <label for="addPassword">Initial Password</label>
        <input type="password" id="addPassword" placeholder="Minimum 8 characters" required />
        <div class="field-error">Password must be at least 8 characters.</div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-ghost close-modal-btn" data-target="addModal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveAddBtn">Save Member</button>
      </div>
    </form>
  </div>
</div>

<!-- ================= EDIT USER MODAL ================= -->
<div class="modal-overlay" id="editModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3>Edit Roster Member</h3>
      <button class="close-modal-btn" data-target="editModal" aria-label="Close modal">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="form-banner" id="editBanner" style="display:none;"></div>
    
    <form id="editUserForm" novalidate>
      <input type="hidden" id="editId" />
      
      <div class="field" id="editNameField">
        <label for="editName">Full Name</label>
        <input type="text" id="editName" required />
        <div class="field-error">Enter a valid name (letters/spaces only).</div>
      </div>
      
      <div class="field" id="editEmailField">
        <label for="editEmail">Work Email</label>
        <input type="email" id="editEmail" required />
        <div class="field-error">Enter a valid email address.</div>
      </div>

      <div class="field" id="editPhoneField">
        <label for="editPhone">Phone Number</label>
        <input type="text" id="editPhone" />
      </div>

      <div class="field" id="editRoleField">
        <label for="editRole">System Role</label>
        <select id="editRole">
          <option value="2">User</option>
          <option value="1">Admin</option>
        </select>
      </div>

      <div class="field" id="editPasswordField">
        <label for="editPassword">Reset Password <span style="font-size:0.75rem; color:var(--text-faint); font-weight:normal;">(Leave blank to keep current)</span></label>
        <input type="password" id="editPassword" placeholder="Minimum 8 characters" />
        <div class="field-error">Password must be at least 8 characters.</div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-ghost close-modal-btn" data-target="editModal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveEditBtn">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- ================= DELETE CONFIRMATION MODAL ================= -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal-card" style="max-width: 400px;">
    <div class="modal-head">
      <h3 style="color:var(--danger);">Delete Roster Member?</h3>
      <button class="close-modal-btn" data-target="deleteModal" aria-label="Close modal">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="form-banner" id="deleteBanner" style="display:none;"></div>
    
    <div style="margin-bottom: 1.5rem;">
      <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Are you sure you want to delete <strong id="deleteTargetName">this user</strong>? This action will permanently delete their account and associated profile settings. This cannot be undone.</p>
    </div>
    
    <div class="modal-actions">
      <button type="button" class="btn btn-ghost close-modal-btn" data-target="deleteModal">Cancel</button>
      <button type="button" class="btn btn-primary" id="confirmDeleteBtn" style="background:var(--danger); color:white;">Delete Account</button>
    </div>
  </div>
</div>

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

  // Current Logged In Admin User ID (for restricting self-deletion)
  const currentAdminId = <?php echo (int)$_SESSION['user_id']; ?>;

  // Validation regex
  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  // Set field element invalid class helper
  function setInvalid(fieldEl, invalid){
    fieldEl.classList.toggle('invalid', invalid);
  }

  // Show banner feedback
  function showBanner(bannerEl, message, isSuccess = false) {
    bannerEl.innerText = message;
    bannerEl.className = 'form-banner ' + (isSuccess ? 'success' : 'error');
    bannerEl.style.display = 'block';
  }

  // Clear banners
  function clearBanner(bannerEl) {
    bannerEl.style.display = 'none';
    bannerEl.className = 'form-banner';
    bannerEl.innerText = '';
  }

  // Modal Open/Close handlers
  document.querySelectorAll('.close-modal-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const modalId = btn.dataset.target;
      const modal = document.getElementById(modalId);
      modal.classList.remove('open');
    });
  });

  function openModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.add('open');
    
    // Clear forms and feedback banners inside modal
    const form = modal.querySelector('form');
    if (form) form.reset();
    
    const banner = modal.querySelector('.form-banner');
    if (banner) clearBanner(banner);
    
    modal.querySelectorAll('.field').forEach(el => el.classList.remove('invalid'));
  }

  document.getElementById('openAddModalBtn').addEventListener('click', () => {
    openModal('addModal');
  });

  // Load Registry table dynamically
  function loadUsersTable() {
    const tbody = document.getElementById('usersTableBody');
    const indicator = document.getElementById('refreshIndicator');
    indicator.innerText = 'Syncing...';

    fetch('backend/users/read.php')
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:var(--danger); padding:2rem;">${data.message}</td></tr>`;
          indicator.innerText = 'Sync Error';
          return;
        }

        indicator.innerText = 'Roster Synchronized';
        
        if (data.users.length === 0) {
          tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:var(--text-faint); padding:2rem;">No roster members found.</td></tr>`;
          return;
        }

        tbody.innerHTML = '';
        data.users.forEach(user => {
          const tr = document.createElement('tr');
          
          // ID Cell
          const idCell = document.createElement('td');
          idCell.className = 'mono';
          idCell.innerText = user.id;
          tr.appendChild(idCell);

          // Avatar Cell
          const avatarCell = document.createElement('td');
          if (user.profile_picture) {
            avatarCell.innerHTML = `<img src="${user.profile_picture}" alt="${user.name} Avatar" class="table-avatar" />`;
          } else {
            const letter = user.name.charAt(0).toUpperCase();
            avatarCell.innerHTML = `<div class="table-avatar-letters">${letter}</div>`;
          }
          tr.appendChild(avatarCell);

          // Name Cell
          const nameCell = document.createElement('td');
          nameCell.style.fontWeight = '500';
          nameCell.innerText = user.name;
          tr.appendChild(nameCell);

          // Email Cell
          const emailCell = document.createElement('td');
          emailCell.innerText = user.email;
          tr.appendChild(emailCell);

          // Role Badge Cell
          const roleCell = document.createElement('td');
          const isUserAdmin = (user.role_id === 1);
          roleCell.innerHTML = `<span class="badge ${isUserAdmin ? 'admin' : 'user'}">${user.role_name}</span>`;
          tr.appendChild(roleCell);

          // Created Date Cell
          const dateCell = document.createElement('td');
          dateCell.className = 'mono';
          dateCell.style.fontSize = '0.82rem';
          dateCell.innerText = user.created_at.split(' ')[0]; // Show only date part
          tr.appendChild(dateCell);

          // Action buttons cell
          const actionsCell = document.createElement('td');
          actionsCell.style.textAlign = 'center';
          
          const wrapper = document.createElement('div');
          wrapper.className = 'action-buttons';
          wrapper.style.justifyContent = 'center';

          // Edit action
          const editBtn = document.createElement('button');
          editBtn.className = 'btn-sm btn-edit';
          editBtn.innerText = 'Edit';
          editBtn.addEventListener('click', () => triggerEdit(user.id));
          wrapper.appendChild(editBtn);

          // Delete action (only render if not deleting themselves)
          if (user.id !== currentAdminId) {
            const deleteBtn = document.createElement('button');
            deleteBtn.className = 'btn-sm btn-delete';
            deleteBtn.innerText = 'Delete';
            deleteBtn.addEventListener('click', () => triggerDelete(user.id, user.name));
            wrapper.appendChild(deleteBtn);
          } else {
            // Disabled spacer/indicator for self
            const selfText = document.createElement('span');
            selfText.style.fontSize = '0.75rem';
            selfText.style.color = 'var(--text-faint)';
            selfText.style.padding = '0.35rem 0.5rem';
            selfText.innerText = 'You';
            wrapper.appendChild(selfText);
          }

          actionsCell.appendChild(wrapper);
          tr.appendChild(actionsCell);

          tbody.appendChild(tr);
        });
      })
      .catch(err => {
        tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:var(--danger); padding:2rem;">Connection Error: ${err.message}</td></tr>`;
        indicator.innerText = 'Offline';
      });
  }

  // Load registry tables immediately
  loadUsersTable();

  // Create/Add Form Submit Handling
  const addBanner = document.getElementById('addBanner');
  document.getElementById('addUserForm').addEventListener('submit', (e) => {
    e.preventDefault();
    clearBanner(addBanner);

    const nameField = document.getElementById('addNameField');
    const emailField = document.getElementById('addEmailField');
    const passField = document.getElementById('addPasswordField');

    const name = document.getElementById('addName').value.trim();
    const email = document.getElementById('addEmail').value.trim();
    const phone = document.getElementById('addPhone').value.trim();
    const roleId = parseInt(document.getElementById('addRole').value);
    const password = document.getElementById('addPassword').value;

    const nameOk = /^[a-zA-Z\s]+$/.test(name) && name.length > 0;
    const emailOk = emailRe.test(email);
    const passOk = password.length >= 8;

    setInvalid(nameField, !nameOk);
    setInvalid(emailField, !emailOk);
    setInvalid(passField, !passOk);

    if (nameOk && emailOk && passOk) {
      const saveBtn = document.getElementById('saveAddBtn');
      const originalText = saveBtn.innerText;
      saveBtn.disabled = true;
      saveBtn.innerText = 'Saving...';

      fetch('backend/users/create.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          name: name,
          email: email,
          phone: phone,
          role_id: roleId,
          password: password
        })
      })
      .then(res => {
        return res.json().then(data => {
          if (!res.ok) {
            throw new Error(data.message || 'Creation failed');
          }
          return data;
        });
      })
      .then(data => {
        showBanner(addBanner, data.message, true);
        loadUsersTable();
        setTimeout(() => {
          document.getElementById('addModal').classList.remove('open');
        }, 800);
      })
      .catch(err => {
        showBanner(addBanner, err.message);
      })
      .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerText = originalText;
      });
    }
  });

  // Edit Action Trigger: fetches user details and pre-fills Edit Modal
  function triggerEdit(id) {
    openModal('editModal');
    const editBanner = document.getElementById('editBanner');
    
    fetch(`backend/users/read.php?id=${id}`)
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          showBanner(editBanner, data.message);
          return;
        }
        
        const user = data.user;
        document.getElementById('editId').value = user.id;
        document.getElementById('editName').value = user.name;
        document.getElementById('editEmail').value = user.email;
        document.getElementById('editPhone').value = user.phone;
        document.getElementById('editRole').value = user.role_id;
        document.getElementById('editPassword').value = ''; // keep empty
      })
      .catch(err => {
        showBanner(editBanner, 'Failed to fetch details: ' + err.message);
      });
  }

  // Edit Form Submit Handling
  const editBanner = document.getElementById('editBanner');
  document.getElementById('editUserForm').addEventListener('submit', (e) => {
    e.preventDefault();
    clearBanner(editBanner);

    const id = parseInt(document.getElementById('editId').value);
    const nameField = document.getElementById('editNameField');
    const emailField = document.getElementById('editEmailField');
    const passField = document.getElementById('editPasswordField');

    const name = document.getElementById('editName').value.trim();
    const email = document.getElementById('editEmail').value.trim();
    const phone = document.getElementById('editPhone').value.trim();
    const roleId = parseInt(document.getElementById('editRole').value);
    const password = document.getElementById('editPassword').value;

    const nameOk = /^[a-zA-Z\s]+$/.test(name) && name.length > 0;
    const emailOk = emailRe.test(email);
    
    let passOk = true;
    if (password.length > 0) {
      passOk = password.length >= 8;
    }

    setInvalid(nameField, !nameOk);
    setInvalid(emailField, !emailOk);
    setInvalid(passField, !passOk);

    if (nameOk && emailOk && passOk) {
      const saveBtn = document.getElementById('saveEditBtn');
      const originalText = saveBtn.innerText;
      saveBtn.disabled = true;
      saveBtn.innerText = 'Saving...';

      const payload = {
        id: id,
        name: name,
        email: email,
        phone: phone,
        role_id: roleId
      };
      if (password.length > 0) {
        payload.password = password;
      }

      fetch('backend/users/update.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      })
      .then(res => {
        return res.json().then(data => {
          if (!res.ok) {
            throw new Error(data.message || 'Update failed');
          }
          return data;
        });
      })
      .then(data => {
        showBanner(editBanner, data.message, true);
        loadUsersTable();
        
        // If the admin edited their own role/name, reload the page to refresh UI
        if (id === currentAdminId) {
          setTimeout(() => {
            window.location.reload();
          }, 800);
        } else {
          setTimeout(() => {
            document.getElementById('editModal').classList.remove('open');
          }, 800);
        }
      })
      .catch(err => {
        showBanner(editBanner, err.message);
      })
      .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerText = originalText;
      });
    }
  });

  // Delete Action Trigger
  let deleteId = null;
  function triggerDelete(id, name) {
    deleteId = id;
    document.getElementById('deleteTargetName').innerText = name;
    openModal('deleteModal');
  }

  // Delete Confirm button handler
  const deleteBanner = document.getElementById('deleteBanner');
  document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
    if (!deleteId) return;
    clearBanner(deleteBanner);

    const deleteBtn = document.getElementById('confirmDeleteBtn');
    deleteBtn.disabled = true;
    deleteBtn.innerText = 'Deleting...';

    fetch('backend/users/delete.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({ id: deleteId })
    })
    .then(res => {
      return res.json().then(data => {
        if (!res.ok) {
          throw new Error(data.message || 'Delete failed');
        }
        return data;
      });
    })
    .then(data => {
      showBanner(deleteBanner, data.message, true);
      loadUsersTable();
      setTimeout(() => {
        document.getElementById('deleteModal').classList.remove('open');
        deleteId = null;
      }, 800);
    })
    .catch(err => {
      showBanner(deleteBanner, err.message);
    })
    .finally(() => {
      deleteBtn.disabled = false;
      deleteBtn.innerText = 'Delete Account';
    });
  });
</script>
</body>
</html>
