<?php
require_once __DIR__ . '/backend/middleware/require_login.php';

// Fetch current user details
require_once __DIR__ . '/backend/config/database.php';
try {
    $stmt = $pdo->prepare("SELECT name, email, phone, profile_picture FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: backend/auth/logout.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Profile load database error: " . $e->getMessage());
    $user = [
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'phone' => '',
        'profile_picture' => null
    ];
}

// Redirect path back to dashboard depending on role
$dashboardUrl = ((int)$_SESSION['role_id'] === 1) ? 'admin_dashboard.php' : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Nightshift — Profile Settings</title>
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
    --max: 1000px;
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
  a{ color:inherit; text-decoration:none; }
  button{ font-family:inherit; cursor:pointer; }
  input{ font-family:inherit; }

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

  .back-btn{
    display:inline-flex; align-items:center; gap:0.4rem;
    font-size:0.85rem; color:var(--text-muted); margin-bottom:1.5rem;
    transition:color .12s;
  }
  .back-btn:hover{ color:var(--text); }

  .profile-header{ margin-bottom:2rem; }
  .profile-header h1{ font-size:2.2rem; font-weight:700; margin-bottom:0.4rem; }
  .profile-header p{ color:var(--text-muted); font-size:0.95rem; }

  .profile-grid{
    display:grid;
    grid-template-columns: 1fr;
    gap: 2rem;
  }
  @media (min-width: 760px) {
    .profile-grid{ grid-template-columns: 320px 1fr; }
  }

  /* Avatar management card */
  .avatar-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.75rem 1.4rem;
    height:fit-content;
    display:flex;
    flex-direction:column;
    align-items:center;
    text-align:center;
  }
  .avatar-wrap{ position:relative; margin-bottom:1.25rem; }
  .avatar{
    width:120px;
    height:120px;
    border-radius:50%;
    object-fit:cover;
    border:3px solid var(--border);
    background:var(--surface-2);
  }
  .avatar-letters{
    width:120px;
    height:120px;
    border-radius:50%;
    background:linear-gradient(135deg, var(--amber), var(--amber-dim));
    color:#161005;
    font-size:3rem;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    border:3px solid var(--border);
  }
  
  .file-input-wrap{
    width:100%; margin-bottom:1rem;
  }
  .file-label{
    display:block; padding:0.6rem 1rem; border-radius:9px;
    background:var(--surface-2); border:1px solid var(--border);
    font-size:0.83rem; font-weight:600; cursor:pointer;
    transition:background .15s, border-color .15s;
    word-break:break-all;
  }
  .file-label:hover{ background:var(--surface); border-color:var(--text-faint); }
  .file-input-wrap input[type="file"]{ display:none; }

  .avatar-upload-btn{
    width:100%; background:var(--amber); color:#161005;
    border:none; border-radius:9px; padding:0.65rem;
    font-weight:700; font-size:0.85rem;
    transition:background .15s, transform .12s;
  }
  .avatar-upload-btn:hover{ background:#ffb63e; }
  .avatar-upload-btn:active{ transform:scale(0.98); }
  .avatar-upload-btn:disabled{ background:var(--text-faint); color:var(--text-muted); cursor:not-allowed; }

  /* Info Form Card */
  .details-card{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:1.75rem 1.4rem;
  }
  .details-card h2{ font-size:1.35rem; margin-bottom:1.4rem; border-bottom:1px solid var(--border); padding-bottom:0.75rem; }

  .field{ margin-bottom:1.25rem; }
  .field label{
    display:block; font-size:0.78rem; font-weight:600;
    color:var(--text-muted); margin-bottom:0.4rem;
  }
  .input-wrap{ position:relative; }
  .field input{
    width:100%;
    background:var(--surface-2);
    border:1px solid var(--border);
    color:var(--text);
    border-radius:9px;
    padding:0.72rem 0.85rem;
    font-size:0.92rem;
    transition:border-color .15s, background .15s;
  }
  .field input:focus{ border-color:var(--amber); background:var(--surface); outline:none; }
  .field-error{ font-size:0.76rem; color:var(--danger); margin-top:0.35rem; display:none; }
  .field.invalid input{ border-color:var(--danger); }
  .field.invalid .field-error{ display:block; }

  .toggle-visibility{
    position:absolute; right:0.6rem; top:50%; transform:translateY(-50%);
    background:none; border:none; color:var(--text-faint);
    display:flex; padding:0.25rem;
  }
  .toggle-visibility:hover{ color:var(--text-muted); }

  .submit-btn{
    background:var(--amber); color:#161005;
    border:none; border-radius:9px; padding:0.75rem 1.5rem;
    font-weight:700; font-size:0.92rem;
    display:inline-flex; align-items:center; gap:0.5rem;
    transition:background .15s, transform .12s;
  }
  .submit-btn:hover{ background:#ffb63e; }
  .submit-btn:active{ transform:scale(0.985); }
  .submit-btn:disabled{ background:var(--text-faint); color:var(--text-muted); cursor:not-allowed; }

  .form-banner{
    padding:0.75rem 0.9rem;
    border-radius:9px;
    margin-bottom:1.2rem;
    font-size:0.85rem;
    line-height:1.4;
  }
  .form-banner.error{
    background:rgba(229,101,78,0.12);
    border:1px solid var(--danger);
    color:var(--danger);
  }
  .form-banner.success{
    background:rgba(74,223,128,0.12);
    border:1px solid #4ADF80;
    color:#4ADF80;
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
    <a href="<?php echo $dashboardUrl; ?>" class="brand">
      <span class="brand-mark" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z" fill="#161005"/></svg>
      </span>
      Nightshift
    </a>

    <nav class="nav-links" aria-label="Primary">
      <a href="<?php echo $dashboardUrl; ?>">Dashboard</a>
      <a href="profile.php" class="active">Profile Settings</a>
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
    <a href="<?php echo $dashboardUrl; ?>">Dashboard</a>
    <a href="profile.php" class="active">Profile Settings</a>
    <a href="backend/auth/logout.php">Logout</a>
  </div>
</header>

<!-- ================= MAIN ================= -->
<main>
  <div class="shell">
    
    <a href="<?php echo $dashboardUrl; ?>" class="back-btn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Back to Dashboard
    </a>

    <div class="profile-header">
      <h1>Profile Settings</h1>
      <p>Configure personal information and manage user security details.</p>
    </div>

    <div class="profile-grid">
      
      <!-- Avatar Upload Panel -->
      <aside class="avatar-card">
        <div class="form-banner" id="avatarBanner" style="display:none; width:100%;"></div>
        
        <div class="avatar-wrap">
          <?php if (!empty($user['profile_picture']) && file_exists(__DIR__ . '/' . $user['profile_picture'])): ?>
            <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile avatar" class="avatar" id="avatarPreview" />
          <?php else: ?>
            <div class="avatar-letters" id="avatarFallback"><?php echo strtoupper(substr(htmlspecialchars($user['name']), 0, 1)); ?></div>
          <?php endif; ?>
        </div>

        <form id="avatarForm">
          <div class="file-input-wrap">
            <label for="profilePicture" class="file-label" id="fileLabel">Choose image file...</label>
            <input type="file" id="profilePicture" name="profile_picture" accept=".jpg,.jpeg,.png,.webp" />
          </div>
          <button type="submit" class="avatar-upload-btn" id="uploadBtn" disabled>Upload Photo</button>
        </form>
        
        <p style="font-size:0.75rem; color:var(--text-faint); margin-top:1rem; line-height:1.45;">JPG, PNG, or WEBP.<br>Maximum file size: 2 MB.</p>
      </aside>

      <!-- Details Modification Panel -->
      <section class="details-card">
        <div class="form-banner" id="profileBanner" style="display:none;"></div>

        <form id="profileForm" novalidate>
          <h2>Personal Information</h2>
          
          <div class="field" id="nameField">
            <label for="name">Full Name</label>
            <input type="text" id="name" value="<?php echo htmlspecialchars($user['name']); ?>" placeholder="Jordan Lee" required />
            <div class="field-error">Please enter your name (letters and spaces only).</div>
          </div>

          <div class="field" id="emailField">
            <label for="email">Work Email</label>
            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="you@company.com" required />
            <div class="field-error">Please enter a valid email address.</div>
          </div>

          <div class="field" id="phoneField">
            <label for="phone">Phone Number</label>
            <input type="text" id="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" placeholder="+15550100" />
            <div class="field-error">Please enter a phone number.</div>
          </div>

          <h2 style="margin-top:2rem;">Change Password <span style="font-size:0.8rem; font-weight:normal; color:var(--text-faint);">(Optional)</span></h2>

          <div class="field" id="currPasswordField">
            <label for="currentPassword">Current Password</label>
            <div class="input-wrap">
              <input type="password" id="currentPassword" placeholder="Enter current password to verify changes" />
              <button type="button" class="toggle-visibility" data-target="currentPassword" aria-label="Show password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <div class="field-error">Required to save profile changes.</div>
          </div>

          <div class="field" id="newPasswordField">
            <label for="newPassword">New Password</label>
            <div class="input-wrap">
              <input type="password" id="newPassword" placeholder="Minimum 8 characters" />
              <button type="button" class="toggle-visibility" data-target="newPassword" aria-label="Show password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <div class="field-error">New password must be at least 8 characters.</div>
          </div>

          <div class="field" id="confirmNewPasswordField">
            <label for="confirmNewPassword">Confirm New Password</label>
            <input type="password" id="confirmNewPassword" placeholder="Confirm your new password" />
            <div class="field-error">Passwords do not match.</div>
          </div>

          <button type="submit" class="submit-btn" id="saveDetailsBtn">
            Save Changes
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
        </form>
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

  // Password visibility toggle
  document.querySelectorAll('.toggle-visibility').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.target);
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });

  // Simple validation utilities
  function setInvalid(fieldEl, invalid){
    fieldEl.classList.toggle('invalid', invalid);
  }
  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  // File Upload Handling
  const fileInput = document.getElementById('profilePicture');
  const fileLabel = document.getElementById('fileLabel');
  const uploadBtn = document.getElementById('uploadBtn');
  const avatarBanner = document.getElementById('avatarBanner');

  fileInput.addEventListener('change', () => {
    avatarBanner.style.display = 'none';
    if (fileInput.files.length > 0) {
      const file = fileInput.files[0];
      fileLabel.innerText = file.name;
      uploadBtn.disabled = false;
    } else {
      fileLabel.innerText = 'Choose image file...';
      uploadBtn.disabled = true;
    }
  });

  document.getElementById('avatarForm').addEventListener('submit', (e) => {
    e.preventDefault();
    avatarBanner.style.display = 'none';
    
    if (fileInput.files.length === 0) return;
    
    const file = fileInput.files[0];
    if (file.size > 2 * 1024 * 1024) {
      showBanner(avatarBanner, 'File size exceeds the 2 MB limit.');
      return;
    }

    const formData = new FormData();
    formData.append('profile_picture', file);

    uploadBtn.disabled = true;
    uploadBtn.innerText = 'Uploading...';

    fetch('backend/profile/upload_picture.php', {
      method: 'POST',
      body: formData
    })
    .then(res => {
      return res.json().then(data => {
        if (!res.ok) {
          throw new Error(data.message || 'Upload failed');
        }
        return data;
      });
    })
    .then(data => {
      showBanner(avatarBanner, data.message, true);
      
      // Update image previews immediately on client
      const preview = document.getElementById('avatarPreview');
      if (preview) {
        preview.src = data.path + '?' + new Date().getTime(); // break cache
      } else {
        const fallback = document.getElementById('avatarFallback');
        if (fallback) {
          const newImg = document.createElement('img');
          newImg.id = 'avatarPreview';
          newImg.className = 'avatar';
          newImg.alt = 'Profile avatar';
          newImg.src = data.path;
          fallback.parentNode.replaceChild(newImg, fallback);
        }
      }
      
      // Reset upload form
      fileInput.value = '';
      fileLabel.innerText = 'Choose image file...';
      uploadBtn.innerText = 'Upload Photo';
    })
    .catch(err => {
      showBanner(avatarBanner, err.message);
      uploadBtn.disabled = false;
      uploadBtn.innerText = 'Upload Photo';
    });
  });

  // Profile Form Handling
  const profileBanner = document.getElementById('profileBanner');
  
  function showBanner(bannerEl, message, isSuccess = false) {
    bannerEl.innerText = message;
    bannerEl.className = 'form-banner ' + (isSuccess ? 'success' : 'error');
    bannerEl.style.display = 'block';
    bannerEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  document.getElementById('profileForm').addEventListener('submit', (e) => {
    e.preventDefault();
    profileBanner.style.display = 'none';

    const nameField = document.getElementById('nameField');
    const emailField = document.getElementById('emailField');
    const currPasswordField = document.getElementById('currPasswordField');
    const newPasswordField = document.getElementById('newPasswordField');
    const confirmNewPasswordField = document.getElementById('confirmNewPasswordField');

    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const currentPass = document.getElementById('currentPassword').value;
    const newPass = document.getElementById('newPassword').value;
    const confirmNewPass = document.getElementById('confirmNewPassword').value;

    const nameOk = /^[a-zA-Z\s]+$/.test(name) && name.length > 0;
    const emailOk = emailRe.test(email);
    
    let passChangeRequested = newPass.length > 0;
    let currentPassOk = !passChangeRequested || currentPass.length > 0;
    let newPassOk = !passChangeRequested || newPass.length >= 8;
    let confirmOk = !passChangeRequested || (confirmNewPass === newPass && confirmNewPass.length > 0);

    setInvalid(nameField, !nameOk);
    setInvalid(emailField, !emailOk);
    setInvalid(currPasswordField, passChangeRequested && !currentPassOk);
    setInvalid(newPasswordField, passChangeRequested && !newPassOk);
    setInvalid(confirmNewPasswordField, passChangeRequested && !confirmOk);

    if (nameOk && emailOk && currentPassOk && newPassOk && confirmOk) {
      const saveBtn = document.getElementById('saveDetailsBtn');
      const originalText = saveBtn.innerHTML;
      saveBtn.disabled = true;
      saveBtn.innerText = 'Saving changes...';

      const payload = {
        name: name,
        email: email,
        phone: phone
      };

      if (passChangeRequested) {
        payload.current_password = currentPass;
        payload.new_password = newPass;
        payload.confirm_new_password = confirmNewPass;
      }

      fetch('backend/profile/update_profile.php', {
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
            throw new Error(data.message || 'Profile update failed');
          }
          return data;
        });
      })
      .then(data => {
        showBanner(profileBanner, data.message, true);
        
        // Reset password fields
        document.getElementById('currentPassword').value = '';
        document.getElementById('newPassword').value = '';
        document.getElementById('confirmNewPassword').value = '';
        
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
      })
      .catch(err => {
        showBanner(profileBanner, err.message);
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
      });
    }
  });
</script>
</body>
</html>
