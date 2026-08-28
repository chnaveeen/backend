<?php
require_once 'config/db.php';
start_secure_session();

// Protect page - restrict to Admins only
if (!isset($_SESSION['userId']) || $_SESSION['roleName'] !== 'Admin') {
    header("Location: index.php");
    exit;
}

$currentUserId = $_SESSION['userId'];

try {
    // 1. Fetch statistics
    // Total Users
    $stmtTotal = $pdo->query("SELECT COUNT(*) FROM users");
    $totalUsers = $stmtTotal->fetchColumn();

    // Total Admins
    $stmtAdmins = $pdo->query("
        SELECT COUNT(*) 
        FROM users u 
        INNER JOIN roles r ON u.role_id = r.id 
        WHERE r.role_name = 'Admin'
    ");
    $totalAdmins = $stmtAdmins->fetchColumn();

    // Total Users (Standard)
    $stmtStandard = $pdo->query("
        SELECT COUNT(*) 
        FROM users u 
        INNER JOIN roles r ON u.role_id = r.id 
        WHERE r.role_name = 'User'
    ");
    $totalStandard = $stmtStandard->fetchColumn();

    // 2. Fetch all users for registry
    $stmtUsers = $pdo->query("
        SELECT u.id, u.name, u.email, u.phone, u.profile_picture, u.role_id, r.role_name, u.created_at
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        ORDER BY u.created_at ASC
    ");
    $users = $stmtUsers->fetchAll();

    // Fetch all roles for forms
    $stmtRoles = $pdo->query("SELECT id, role_name FROM roles ORDER BY id ASC");
    $roles = $stmtRoles->fetchAll();

} catch (\Exception $e) {
    die("An error occurred loading admin dashboard data.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Admin Control Panel</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific page layout for Admin panel */
        main { flex: 1; padding: 2rem 1.25rem 4rem; }
        .shell { max-width: var(--max); margin: 0 auto; }
        .admin-header {
            display: flex; flex-direction: column; gap: 1rem; margin-bottom: 2rem;
        }
        @media (min-width: 600px) {
            .admin-header { flex-direction: row; justify-content: space-between; align-items: center; }
        }
        .header-text h1 { font-size: 2.2rem; font-weight: 700; margin-bottom: 0.4rem; }
        .header-text p { color: var(--text-muted); font-size: 0.95rem; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
        }
        .stat-card .label { font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.4rem; font-weight: 500; }
        .stat-card .val { font-size: 2.1rem; font-family: 'Space Grotesk', sans-serif; font-weight: 700; color: var(--amber); }
        
        /* Table styles */
        .table-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .table-head {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center;
        }
        .table-head h2 { font-size: 1.25rem; font-weight: 600; }
        .table-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem; }
        th {
            background: rgba(25,32,40,0.4); color: var(--text-muted);
            font-weight: 600; font-size: 0.78rem; text-transform: uppercase;
            letter-spacing: 0.04em; padding: 0.9rem 1.5rem;
            border-bottom: 1px solid var(--border);
        }
        td { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(30,39,48,0.25); }
        
        .table-avatar {
            width: 38px; height: 38px; border-radius: 50%; object-fit: cover;
            border: 1px solid var(--border); background: var(--surface-2);
        }
        .table-avatar-letters {
            width: 38px; height: 38px; border-radius: 50%;
            background: linear-gradient(135deg, var(--amber), var(--amber-dim));
            color: #161005; font-size: 0.95rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            border: 1px solid var(--border);
        }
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
            <a href="dashboard.php" class="btn-custom btn-custom-ghost me-2">Dashboard</a>
            <a href="profile.php" class="btn-custom btn-custom-ghost me-2">Profile</a>
            <a href="logout.php" class="btn-custom btn-custom-danger">Sign out</a>
        </div>
    </div>
</header>

<!-- ================= MAIN ================= -->
<main class="container-fluid">
    <div class="shell">
        
        <div class="admin-header">
            <div class="header-text">
                <h1>Roster Control Panel</h1>
                <p>Manage registered system accounts, assign structural roles, and monitor status metrics.</p>
            </div>
            <div>
                <button class="btn-custom btn-custom-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                    Add Roster Member
                </button>
            </div>
        </div>

        <!-- System Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total Roster Accounts</div>
                <div class="val mono"><?= $totalUsers ?></div>
            </div>
            <div class="stat-card">
                <div class="label">System Administrators</div>
                <div class="val mono"><?= $totalAdmins ?></div>
            </div>
            <div class="stat-card">
                <div class="label">Standard Members</div>
                <div class="val mono"><?= $totalStandard ?></div>
            </div>
        </div>

        <!-- User CRUD Registry Card -->
        <div class="table-card">
            <div class="table-head">
                <h2>Roster Registry</h2>
                <span class="text-muted" style="font-size:0.8rem;">Showing <?= count($users) ?> accounts</span>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Contact Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): 
                            // Initials calculation
                            $initials = '';
                            $nameParts = explode(' ', $u['name']);
                            foreach ($nameParts as $part) {
                                if (!empty($part)) {
                                    $initials .= strtoupper($part[0]);
                                }
                            }
                            $initials = substr($initials, 0, 2);
                            
                            $roleClass = (strtolower($u['role_name']) === 'admin') ? 'admin' : 'user';
                        ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if (!empty($u['profile_picture']) && file_exists($u['profile_picture'])): ?>
                                            <img class="table-avatar" src="<?= htmlspecialchars($u['profile_picture']) ?>" alt="Avatar" />
                                        <?php else: ?>
                                            <div class="table-avatar-letters"><?= htmlspecialchars($initials) ?></div>
                                        <?php endif; ?>
                                        <div style="font-weight: 600;"><?= htmlspecialchars($u['name']) ?></div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= !empty($u['phone']) ? htmlspecialchars($u['phone']) : '—' ?></td>
                                <td>
                                    <span class="badge-custom <?= $roleClass ?>"><?= htmlspecialchars($u['role_name']) ?></span>
                                </td>
                                <td class="text-muted" style="font-size:0.82rem;"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                                <td style="text-align:right;">
                                    <div class="d-inline-flex gap-2">
                                        <button class="btn-custom btn-custom-edit px-2 py-1" style="font-size: 0.78rem;" 
                                                onclick="openEditModal(<?= $u['id'] ?>)">
                                            Edit
                                        </button>
                                        <?php if ($u['id'] !== (int)$_SESSION['userId']): ?>
                                            <button class="btn-custom btn-custom-danger px-2 py-1" style="font-size: 0.78rem;" 
                                                    onclick="confirmDelete(<?= $u['id'] ?>, '<?= addslashes(htmlspecialchars($u['name'])) ?>')">
                                                Delete
                                            </button>
                                        <?php else: ?>
                                            <button class="btn-custom btn-custom-ghost px-2 py-1" style="font-size: 0.78rem;" disabled title="Cannot delete logged-in account">
                                                Self
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<!-- ================= MODALS ================= -->

<!-- ADD USER MODAL -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title" id="addUserModalLabel" style="font-family:'Space Grotesk', sans-serif; font-weight:700;">Add Roster Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addUserForm" novalidate>
                <div class="modal-body p-4">
                    <div class="form-banner-custom" id="addUserBanner"></div>

                    <div class="mb-3">
                        <label for="addName" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Full Name</label>
                        <input type="text" class="form-control form-control-custom" id="addName" placeholder="Jordan Lee" required />
                    </div>

                    <div class="mb-3">
                        <label for="addEmail" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Email Address</label>
                        <input type="email" class="form-control form-control-custom" id="addEmail" placeholder="you@company.com" required />
                    </div>

                    <div class="mb-3">
                        <label for="addPhone" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Phone Number</label>
                        <input type="text" class="form-control form-control-custom" id="addPhone" placeholder="+1 555-0100" />
                    </div>

                    <div class="mb-3">
                        <label for="addRole" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Roster Authorization Role</label>
                        <select class="form-select form-select-custom" id="addRole" required>
                            <option value="">Select Role...</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="addPassword" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Account Password</label>
                        <input type="password" class="form-control form-control-custom" id="addPassword" placeholder="Minimum 8 characters" required minlength="8" />
                    </div>
                </div>
                <div class="modal-footer modal-footer-custom">
                    <button type="button" class="btn-custom btn-custom-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-custom btn-custom-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title" id="editUserModalLabel" style="font-family:'Space Grotesk', sans-serif; font-weight:700;">Edit Roster Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editUserForm" novalidate>
                <div class="modal-body p-4">
                    <div class="form-banner-custom" id="editUserBanner"></div>
                    <input type="hidden" id="editUserId" />

                    <div class="mb-3">
                        <label for="editName" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Full Name</label>
                        <input type="text" class="form-control form-control-custom" id="editName" required />
                    </div>

                    <div class="mb-3">
                        <label for="editEmail" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Email Address</label>
                        <input type="email" class="form-control form-control-custom" id="editEmail" required />
                    </div>

                    <div class="mb-3">
                        <label for="editPhone" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Phone Number</label>
                        <input type="text" class="form-control form-control-custom" id="editPhone" />
                    </div>

                    <div class="mb-3">
                        <label for="editRole" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Roster Authorization Role</label>
                        <select class="form-select form-select-custom" id="editRole" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="editPassword" class="form-label text-muted" style="font-size: 0.8rem; font-weight:600;">Reset Password (Optional)</label>
                        <input type="password" class="form-control form-control-custom" id="editPassword" placeholder="Leave blank to keep current password" minlength="8" />
                    </div>
                </div>
                <div class="modal-footer modal-footer-custom">
                    <button type="button" class="btn-custom btn-custom-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-custom btn-custom-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom" style="border-bottom:none !important;">
                <h5 class="modal-title" id="deleteConfirmModalLabel" style="font-family:'Space Grotesk', sans-serif; font-weight:700; color:var(--danger);">Delete Account?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pb-2 pt-1">
                <div class="form-banner-custom" id="deleteUserBanner"></div>
                <p>Are you sure you want to permanently delete <strong id="deleteTargetName"></strong>'s account? This action is irreversible.</p>
                <input type="hidden" id="deleteUserId" />
            </div>
            <div class="modal-footer modal-footer-custom" style="border-top:none !important;">
                <button type="button" class="btn-custom btn-custom-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-custom btn-custom-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Shared JS Helper -->
<script src="assets/js/main.js"></script>

<script>
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    // Add Bootstrap modal instances
    const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));

    // ----- ADD USER SUBMISSION -----
    document.getElementById('addUserForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const banner = document.getElementById('addUserBanner');
        hideBanner(banner);

        const name = document.getElementById('addName').value.trim();
        const email = document.getElementById('addEmail').value.trim();
        const phone = document.getElementById('addPhone').value.trim();
        const role_id = document.getElementById('addRole').value;
        const password = document.getElementById('addPassword').value;

        // Form validation
        if (!name || !email || !role_id || !password) {
            showBanner(banner, 'All required fields must be completed.');
            return;
        }

        if (!/^[a-zA-Z\s]+$/.test(name)) {
            showBanner(banner, 'Name should only contain letters and spaces.');
            return;
        }

        if (!emailRe.test(email)) {
            showBanner(banner, 'Please enter a valid email address.');
            return;
        }

        if (password.length < 8) {
            showBanner(banner, 'Password must be at least 8 characters long.');
            return;
        }

        const submitBtn = e.target.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Creating...';

        fetch('api/api_users.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ name, email, phone, role_id, password })
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ status, data }) => {
            if (status !== 200) {
                throw new Error(data.message || 'Failed to create user.');
            }
            showBanner(banner, 'User created successfully!', true);
            setTimeout(() => {
                window.location.reload();
            }, 600);
        })
        .catch(err => {
            showBanner(banner, err.message);
            submitBtn.disabled = false;
            submitBtn.innerText = 'Create User';
        });
    });

    // ----- EDIT USER LOADER -----
    function openEditModal(id) {
        const banner = document.getElementById('editUserBanner');
        hideBanner(banner);
        document.getElementById('editUserId').value = id;
        document.getElementById('editPassword').value = '';

        // Load details via api_users
        fetch(`api/api_users.php?id=${id}`)
        .then(res => {
            if (!res.ok) throw new Error('Could not fetch user details.');
            return res.json();
        })
        .then(data => {
            if (data.success) {
                document.getElementById('editName').value = data.user.name;
                document.getElementById('editEmail').value = data.user.email;
                document.getElementById('editPhone').value = data.user.phone;
                document.getElementById('editRole').value = data.user.role_id;
                
                editModal.show();
            }
        })
        .catch(err => alert(err.message));
    }

    // ----- EDIT USER SUBMISSION -----
    document.getElementById('editUserForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const banner = document.getElementById('editUserBanner');
        hideBanner(banner);

        const id = document.getElementById('editUserId').value;
        const name = document.getElementById('editName').value.trim();
        const email = document.getElementById('editEmail').value.trim();
        const phone = document.getElementById('editPhone').value.trim();
        const role_id = document.getElementById('editRole').value;
        const password = document.getElementById('editPassword').value;

        // Validation
        if (!name || !email || !role_id) {
            showBanner(banner, 'Name, email, and role are required.');
            return;
        }

        if (!/^[a-zA-Z\s]+$/.test(name)) {
            showBanner(banner, 'Name should only contain letters and spaces.');
            return;
        }

        if (!emailRe.test(email)) {
            showBanner(banner, 'Please enter a valid email address.');
            return;
        }

        if (password && password.length < 8) {
            showBanner(banner, 'Password must be at least 8 characters long.');
            return;
        }

        const submitBtn = e.target.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Updating...';

        fetch(`api/api_users.php?id=${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ name, email, phone, role_id, password })
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ status, data }) => {
            if (status !== 200) {
                throw new Error(data.message || 'Failed to update user.');
            }
            showBanner(banner, 'User updated successfully!', true);
            setTimeout(() => {
                window.location.reload();
            }, 600);
        })
        .catch(err => {
            showBanner(banner, err.message);
            submitBtn.disabled = false;
            submitBtn.innerText = 'Update User';
        });
    });

    // ----- DELETE CONFIRM POPUP -----
    function confirmDelete(id, name) {
        document.getElementById('deleteUserId').value = id;
        document.getElementById('deleteTargetName').innerText = name;
        hideBanner(document.getElementById('deleteUserBanner'));
        deleteModal.show();
    }

    document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
        const id = document.getElementById('deleteUserId').value;
        const banner = document.getElementById('deleteUserBanner');
        hideBanner(banner);

        const btn = document.getElementById('confirmDeleteBtn');
        btn.disabled = true;
        btn.innerText = 'Deleting...';

        fetch(`api/api_users.php?id=${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ status, data }) => {
            if (status !== 200) {
                throw new Error(data.message || 'Failed to delete user.');
            }
            showBanner(banner, 'User deleted successfully!', true);
            setTimeout(() => {
                window.location.reload();
            }, 600);
        })
        .catch(err => {
            showBanner(banner, err.message);
            btn.disabled = false;
            btn.innerText = 'Delete';
        });
    });
</script>
</body>
</html>
