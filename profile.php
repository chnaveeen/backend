<?php
require_once 'config/db.php';
start_secure_session();

// Protect page
if (!isset($_SESSION['userId'])) {
    header("Location: index.php");
    exit;
}

$currentUserId = $_SESSION['userId'];

try {
    // Fetch user details from DB
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.phone, u.profile_picture, r.role_name 
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.id = ?
    ");
    $stmt->execute([$currentUserId]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: logout.php");
        exit;
    }

    $name = htmlspecialchars($user['name']);
    $email = htmlspecialchars($user['email']);
    $phone = htmlspecialchars($user['phone'] ?? '');
    $roleName = htmlspecialchars($user['role_name']);
    $profilePic = $user['profile_picture'];

    // Generate Initials
    $initials = '';
    $nameParts = explode(' ', $user['name']);
    foreach ($nameParts as $part) {
        if (!empty($part)) {
            $initials .= strtoupper($part[0]);
        }
    }
    $initials = substr($initials, 0, 2);

} catch (\Exception $e) {
    die("An error occurred loading profile data.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Profile Settings</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific page styles for profile page */
        main { flex: 1; padding: 2rem 1.25rem 4rem; }
        .shell { max-width: var(--max); margin: 0 auto; }
        .back-btn {
            display: inline-flex; align-items: center; gap: 0.4rem;
            font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem;
            transition: color .12s;
        }
        .back-btn:hover { color: var(--text); }
        .profile-header { margin-bottom: 2rem; }
        .profile-header h1 { font-size: 2.2rem; font-weight: 700; margin-bottom: 0.4rem; }
        .profile-header p { color: var(--text-muted); font-size: 0.95rem; }
        
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        @media (min-width: 760px) {
            .profile-grid { grid-template-columns: 320px 1fr; }
        }
        
        .avatar-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem 1.4rem;
            height: fit-content;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        .avatar-wrap { position: relative; margin-bottom: 1.25rem; }
        .avatar {
            width: 120px; height: 120px; border-radius: 50%; object-fit: cover;
            border: 3px solid var(--border); background: var(--surface-2);
        }
        .avatar-letters {
            width: 120px; height: 120px; border-radius: 50%;
            background: linear-gradient(135deg, var(--amber), var(--amber-dim));
            color: #161005; font-size: 3rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            border: 3px solid var(--border);
        }
        
        .file-input-wrap { width: 100%; margin-bottom: 1rem; }
        .file-label {
            display: block; padding: 0.6rem 1rem; border-radius: 9px;
            background: var(--surface-2); border: 1px solid var(--border);
            font-size: 0.83rem; font-weight: 600; cursor: pointer;
            transition: background .15s, border-color .15s;
            word-break: break-all;
        }
        .file-label:hover { background: var(--surface); border-color: var(--text-faint); }
        .file-input-wrap input[type="file"] { display: none; }
        
        .avatar-upload-btn {
            width: 100%; background: var(--amber); color: #161005;
            border: none; border-radius: 9px; padding: 0.65rem;
            font-weight: 700; font-size: 0.85rem;
            transition: background .15s, transform .12s;
        }
        .avatar-upload-btn:hover { background: #ffb63e; }
        .avatar-upload-btn:active { transform: scale(0.98); }
        .avatar-upload-btn:disabled { background: var(--text-faint); color: var(--text-muted); cursor: not-allowed; }
        
        .details-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem 1.4rem;
        }
        .details-card h2 { font-size: 1.35rem; margin-bottom: 1.4rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem; }
        
        .field { margin-bottom: 1.25rem; }
        .field label {
            display: block; font-size: 0.78rem; font-weight: 600;
            color: var(--text-muted); margin-bottom: 0.4rem;
        }
        .input-wrap { position: relative; }
        .field input {
            width: 100%;
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: 9px;
            padding: 0.72rem 0.85rem;
            font-size: 0.92rem;
            transition: border-color .15s, background .15s;
        }
        .field input:focus { border-color: var(--amber); background: var(--surface); outline: none; }
        .field-error { font-size: 0.76rem; color: var(--danger); margin-top: 0.35rem; display: none; }
        .field.invalid input { border-color: var(--danger); }
        .field.invalid .field-error { display: block; }
        
        .toggle-visibility {
            position: absolute; right: 0.6rem; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--text-faint);
            display: flex; padding: 0.25rem;
        }
        .toggle-visibility:hover { color: var(--text-muted); }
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
                <a href="admin_dashboard.php" class="btn-custom btn-custom-ghost me-2">Admin Panel</a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn-custom btn-custom-ghost me-2">Dashboard</a>
            <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
        </div>
    </div>
</header>

<!-- ================= MAIN ================= -->
<main class="container-fluid">
    <div class="shell">
        <a href="dashboard.php" class="back-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Back to Dashboard
        </a>

        <div class="profile-header">
            <h1>Account Settings</h1>
            <p>Update your personal information, profile photo, and password security.</p>
        </div>

        <div class="profile-grid">
            
            <!-- Left Side: Profile Photo Upload -->
            <div class="avatar-card">
                <div class="form-banner-custom" id="avatarBanner"></div>
                
                <div class="avatar-wrap">
                    <?php if (!empty($profilePic) && file_exists($profilePic)): ?>
                        <img class="avatar" id="avatarDisplay" src="<?= htmlspecialchars($profilePic) ?>" alt="Avatar" />
                    <?php else: ?>
                        <div class="avatar-letters" id="avatarInitials"><?= htmlspecialchars($initials) ?></div>
                    <?php endif; ?>
                </div>

                <h3 style="font-size:1.15rem; margin-bottom:0.25rem;"><?= $name ?></h3>
                <span class="badge-custom user mb-4"><?= $roleName ?></span>

                <form id="avatarForm">
                    <div class="file-input-wrap">
                        <label for="avatarFile" class="file-label" id="fileLabel">Choose image file...</label>
                        <input type="file" id="avatarFile" accept=".png, .jpg, .jpeg, .webp" required />
                    </div>
                    <button type="submit" class="avatar-upload-btn" id="uploadAvatarBtn" disabled>Upload Photo</button>
                    <p class="text-muted mt-2" style="font-size:0.75rem;">JPG, PNG or WEBP, max 2MB.</p>
                </form>
            </div>

            <!-- Right Side: Account Details Edit Form -->
            <div class="details-card">
                <div class="form-banner-custom" id="detailsBanner"></div>
                <h2>Personal Details</h2>

                <form id="detailsForm" novalidate>
                    <div class="field" id="nameField">
                        <label for="profileName">Full name</label>
                        <input type="text" id="profileName" value="<?= $name ?>" required />
                        <div class="field-error">Enter your name.</div>
                    </div>

                    <div class="field" id="emailField">
                        <label for="profileEmail">Work email</label>
                        <input type="email" id="profileEmail" value="<?= $email ?>" required />
                        <div class="field-error">Enter a valid email address.</div>
                    </div>

                    <div class="field" id="phoneField">
                        <label for="profilePhone">Phone contact</label>
                        <input type="text" id="profilePhone" value="<?= $phone ?>" placeholder="+1 555-0100" />
                        <div class="field-error">Phone is invalid.</div>
                    </div>

                    <h2 class="mt-4 pt-3">Password Security</h2>
                    <p class="text-muted mb-4" style="font-size:0.85rem;">Leave these blank if you do not wish to change your password.</p>

                    <div class="field" id="currentPasswordField">
                        <label for="currentPassword">Current password</label>
                        <div class="input-wrap">
                            <input type="password" id="currentPassword" placeholder="••••••••" autocomplete="current-password" />
                            <button type="button" class="toggle-visibility" data-target="currentPassword" aria-label="Show password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div class="field-error">Current password is required to verify changes.</div>
                    </div>

                    <div class="field" id="newPasswordField">
                        <label for="newPassword">New password</label>
                        <div class="input-wrap">
                            <input type="password" id="newPassword" placeholder="Minimum 8 characters" autocomplete="new-password" minlength="8" />
                            <button type="button" class="toggle-visibility" data-target="newPassword" aria-label="Show password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div class="field-error">New password must be at least 8 characters long.</div>
                    </div>

                    <div class="field" id="confirmPasswordField">
                        <label for="confirmPassword">Confirm new password</label>
                        <input type="password" id="confirmPassword" placeholder="Confirm your new password" autocomplete="new-password" />
                        <div class="field-error">Passwords do not match.</div>
                    </div>

                    <button type="submit" class="btn-custom btn-custom-primary mt-3 px-4">Save Changes</button>
                </form>
            </div>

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

<script>
    // Avatar upload buttons enable & text changes
    const avatarFile = document.getElementById('avatarFile');
    const fileLabel = document.getElementById('fileLabel');
    const uploadAvatarBtn = document.getElementById('uploadAvatarBtn');
    const avatarBanner = document.getElementById('avatarBanner');
    const detailsBanner = document.getElementById('detailsBanner');

    avatarFile.addEventListener('change', () => {
        if (avatarFile.files && avatarFile.files[0]) {
            fileLabel.innerText = avatarFile.files[0].name;
            uploadAvatarBtn.disabled = false;
        } else {
            fileLabel.innerText = "Choose image file...";
            uploadAvatarBtn.disabled = true;
        }
    });

    // Handle profile picture form submit
    document.getElementById('avatarForm').addEventListener('submit', (e) => {
        e.preventDefault();
        hideBanner(avatarBanner);
        
        if (!avatarFile.files || !avatarFile.files[0]) return;
        
        const formData = new FormData();
        formData.append('profile_picture', avatarFile.files[0]);

        uploadAvatarBtn.disabled = true;
        uploadAvatarBtn.innerText = 'Uploading...';

        fetch('api/api_upload_avatar.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ status, data }) => {
            if (status !== 200) {
                throw new Error(data.message || 'Avatar upload failed.');
            }
            showBanner(avatarBanner, data.message || 'Avatar uploaded successfully!', true);
            
            // Dynamically update avatar display on page
            const container = document.querySelector('.avatar-wrap');
            container.innerHTML = `<img class="avatar" id="avatarDisplay" src="${data.path}?t=${new Date().getTime()}" alt="Avatar" />`;
            
            // Reset form inputs
            e.target.reset();
            fileLabel.innerText = "Choose image file...";
            uploadAvatarBtn.disabled = true;
            uploadAvatarBtn.innerText = 'Upload Photo';
        })
        .catch(err => {
            showBanner(avatarBanner, err.message);
            uploadAvatarBtn.disabled = false;
            uploadAvatarBtn.innerText = 'Upload Photo';
        });
    });

    // Handle details form submission
    function setInvalid(fieldEl, invalid) {
        fieldEl.classList.toggle('invalid', invalid);
    }
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    document.getElementById('detailsForm').addEventListener('submit', (e) => {
        e.preventDefault();
        hideBanner(detailsBanner);

        const nameField = document.getElementById('nameField');
        const emailField = document.getElementById('emailField');
        const phoneField = document.getElementById('phoneField');
        const currentPasswordField = document.getElementById('currentPasswordField');
        const newPasswordField = document.getElementById('newPasswordField');
        const confirmPasswordField = document.getElementById('confirmPasswordField');

        const name = document.getElementById('profileName').value.trim();
        const email = document.getElementById('profileEmail').value.trim();
        const phone = document.getElementById('profilePhone').value.trim();
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        // Validations
        const nameOk = /^[a-zA-Z\s]+$/.test(name) && name.length > 0;
        const emailOk = emailRe.test(email);
        
        let passValidationOk = true;
        if (newPassword.length > 0) {
            const currentOk = currentPassword.length > 0;
            const newOk = newPassword.length >= 8;
            const confirmOk = confirmPassword === newPassword;
            
            setInvalid(currentPasswordField, !currentOk);
            setInvalid(newPasswordField, !newOk);
            setInvalid(confirmPasswordField, !confirmOk);
            
            passValidationOk = currentOk && newOk && confirmOk;
        } else {
            setInvalid(currentPasswordField, false);
            setInvalid(newPasswordField, false);
            setInvalid(confirmPasswordField, false);
        }

        setInvalid(nameField, !nameOk);
        setInvalid(emailField, !emailOk);

        if (nameOk && emailOk && passValidationOk) {
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerText = 'Saving changes...';

            fetch('api/api_profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name: name,
                    email: email,
                    phone: phone,
                    current_password: currentPassword,
                    new_password: newPassword,
                    confirm_new_password: confirmPassword
                })
            })
            .then(res => res.json().then(data => ({ status: res.status, data })))
            .then(({ status, data }) => {
                if (status !== 200) {
                    throw new Error(data.message || 'Failed to update profile.');
                }
                showBanner(detailsBanner, data.message || 'Changes saved successfully!', true);
                
                // Clear password fields on success
                document.getElementById('currentPassword').value = '';
                document.getElementById('newPassword').value = '';
                document.getElementById('confirmPassword').value = '';
                
                // Update headers on success
                document.querySelector('.avatar-card h3').innerText = name;
                
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            })
            .catch(err => {
                showBanner(detailsBanner, err.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
    });
</script>
</body>
</html>
