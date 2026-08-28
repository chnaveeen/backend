<?php
require_once 'config/db.php';
start_secure_session();

// Server-side redirect if already logged in
if (isset($_SESSION['userId'])) {
    $redirect = ($_SESSION['roleName'] === 'Admin') ? 'admin_dashboard.php' : 'dashboard.php';
    header("Location: $redirect");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Nightshift — Sign in</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style Asset -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific page styles for index card */
        .auth-shell {
            width: 100%;
            max-width: var(--max);
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            padding: 1.75rem 1.25rem 3rem;
            flex: 1;
        }
        .auth-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
            align-items: center;
            flex: 1;
        }
        .pitch { display: none; }
        .pitch h1 { font-size: 2.15rem; line-height: 1.12; font-weight: 700; margin-bottom: 0.9rem; }
        .pitch p { color: var(--text-muted); font-size: 0.98rem; line-height: 1.6; max-width: 38ch; margin-bottom: 1.5rem; }
        .stat-row { display: flex; gap: 1.75rem; }
        .stat-row .n { font-family: 'JetBrains Mono', monospace; font-size: 1.35rem; color: var(--text); font-weight: 500; }
        .stat-row .l { font-size: 0.75rem; color: var(--text-faint); margin-top: 0.15rem; }
        
        .card-wrap { position: relative; width: 100%; max-width: 440px; margin: 0 auto; }
        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 2rem 1.5rem;
            box-shadow: 0 20px 60px -20px rgba(0,0,0,0.6);
        }
        .card-head { margin-bottom: 1.4rem; }
        .card-head h2 { font-size: 1.35rem; margin-bottom: 0.35rem; }
        .card-head p { color: var(--text-muted); font-size: 0.88rem; }
        
        .field { margin-bottom: 1rem; }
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
        .field input::placeholder { color: var(--text-faint); }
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
        
        .row-between { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.3rem; }
        .checkbox-line { display: flex; align-items: center; gap: 0.5rem; font-size: 0.82rem; color: var(--text-muted); }
        .checkbox-line input { width: 15px; height: 15px; accent-color: var(--amber); }
        .link-muted { font-size: 0.82rem; color: var(--blue); }
        .link-muted:hover { text-decoration: underline; }
        
        .submit-btn {
            width: 100%; background: var(--amber); color: #161005;
            border: none; border-radius: 9px; padding: 0.8rem;
            font-weight: 700; font-size: 0.92rem;
            display: flex; align-items: center; justify-content: center; gap: 0.5rem;
            transition: background .15s, transform .12s;
        }
        .submit-btn:hover { background: #ffb63e; }
        .submit-btn:active { transform: scale(0.985); }
        
        .divider {
            display: flex; align-items: center; gap: 0.75rem;
            margin: 1.3rem 0; color: var(--text-faint); font-size: 0.78rem;
        }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }
        
        .oauth-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.7rem; margin-bottom: 1.3rem; }
        .oauth-btn {
            display: flex; align-items: center; justify-content: center; gap: 0.5rem;
            background: var(--surface-2); border: 1px solid var(--border); color: var(--text);
            border-radius: 9px; padding: 0.65rem; font-size: 0.83rem; font-weight: 600;
        }
        .oauth-btn:hover { border-color: var(--text-faint); }
        
        .switch-line { text-align: center; font-size: 0.86rem; color: var(--text-muted); }
        .switch-line button {
            background: none; border: none; color: var(--amber); font-weight: 600; font-size: 0.86rem;
        }
        .switch-line button:hover { text-decoration: underline; }
        
        .panel { display: none; }
        .panel.active { display: block; animation: rise .35s ease; }
        @keyframes rise { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
        
        @media (min-width: 900px) {
            .auth-shell { padding: 3rem 2rem 4rem; }
            .auth-grid { grid-template-columns: 1fr 1fr; gap: 3rem; }
            .pitch { display: block; }
        }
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
        <a href="index.php" class="brand">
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
            <button class="btn-custom btn-custom-ghost d-none d-md-inline-block" id="navLoginBtn">Sign in</button>
            <button class="btn-custom btn-custom-primary" id="navSignupBtn">Get started</button>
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
    </div>
</header>

<!-- ================= MAIN ================= -->
<main class="container-fluid d-flex align-items-center">
    <div class="auth-shell">
        <div class="auth-grid">

            <!-- Left pitch panel (desktop only) -->
            <div class="pitch">
                <span class="eyebrow-custom">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z"/></svg>
                    Built for the overnight crew
                </span>
                <h1>Schedules that don't fight your body clock.</h1>
                <p>See your upcoming shifts, request a swap, and get covered in seconds — whenever you're awake to do it.</p>
                <div class="stat-row">
                    <div>
                        <div class="n mono">24/7</div>
                        <div class="l">shift coverage</div>
                    </div>
                    <div>
                        <div class="n mono">2.1k</div>
                        <div class="l">teams onboard</div>
                    </div>
                    <div>
                        <div class="n mono">&lt;1min</div>
                        <div class="l">to swap a shift</div>
                    </div>
                </div>
            </div>

            <!-- Auth card -->
            <div class="card-wrap">
                <div class="auth-card">

                    <!-- LOGIN PANEL -->
                    <div class="panel active" id="loginPanel">
                        <div class="card-head">
                            <h2>Clock back in</h2>
                            <p>Sign in to see your shifts, swaps, and team updates.</p>
                        </div>
                        <div class="form-banner-custom" id="loginBanner"></div>

                        <form id="loginForm" novalidate>
                            <div class="field" id="loginEmailField">
                                <label for="loginEmail">Email</label>
                                <input type="email" id="loginEmail" placeholder="you@company.com" autocomplete="email" required />
                                <div class="field-error">Enter a valid email address.</div>
                            </div>

                            <div class="field" id="loginPasswordField">
                                <label for="loginPassword">Password</label>
                                <div class="input-wrap">
                                    <input type="password" id="loginPassword" placeholder="••••••••" autocomplete="current-password" required />
                                    <button type="button" class="toggle-visibility" data-target="loginPassword" aria-label="Show password">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <div class="field-error">Password is required.</div>
                            </div>

                            <div class="row-between">
                                <label class="checkbox-line">
                                    <input type="checkbox" id="rememberMe" />
                                    Keep me signed in
                                </label>
                                <a href="#" class="link-muted">Forgot password?</a>
                            </div>

                            <button type="submit" class="submit-btn">
                                Sign in
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                        </form>

                        <div class="divider">or continue with</div>
                        <div class="oauth-row">
                            <button class="oauth-btn" type="button">
                                <svg width="16" height="16" viewBox="0 0 24 24"><path fill="#EA4335" d="M12 10.2v3.9h5.5c-.24 1.4-1.7 4.1-5.5 4.1-3.3 0-6-2.7-6-6.2s2.7-6.2 6-6.2c1.9 0 3.2.8 3.9 1.5l2.7-2.6C16.9 3.2 14.7 2.2 12 2.2 6.9 2.2 2.7 6.4 2.7 12s4.2 9.8 9.3 9.8c5.4 0 9-3.8 9-9.1 0-.6-.1-1.1-.1-1.5H12Z"/></svg>
                                Google
                            </button>
                            <button class="oauth-btn" type="button">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M16.365 1.43c0 1.14-.47 2.2-1.23 3.02-.83.88-2.16 1.55-3.27 1.46-.14-1.1.44-2.25 1.2-3.03.83-.85 2.26-1.5 3.3-1.45ZM20.6 17.34c-.55 1.27-.82 1.84-1.53 2.96-1 1.57-2.4 3.53-4.15 3.55-1.55.02-1.95-1-4.05-1-2.1 0-2.55.98-4.1.96-1.75-.02-3.08-1.78-4.08-3.35-2.8-4.33-3.09-9.42-1.36-12.13 1.22-1.92 3.15-3.04 4.96-3.04 1.85 0 3.01 1.02 4.54 1.02 1.48 0 2.38-1.03 4.53-1.03 1.6 0 3.3.87 4.5 2.38-3.96 2.17-3.32 7.85.74 9.68Z"/></svg>
                                Apple
                            </button>
                        </div>

                        <p class="switch-line">
                            New to Nightshift? <button type="button" id="toRegister">Create an account</button>
                        </p>
                    </div>

                    <!-- REGISTER PANEL -->
                    <div class="panel" id="registerPanel">
                        <div class="card-head">
                            <h2>Set up your roster</h2>
                            <p>Create an account to start building schedules that work.</p>
                        </div>
                        <div class="form-banner-custom" id="registerBanner"></div>

                        <form id="registerForm" novalidate>
                            <div class="field" id="regNameField">
                                <label for="regName">Full name</label>
                                <input type="text" id="regName" placeholder="Jordan Lee" autocomplete="name" required />
                                <div class="field-error">Enter your name.</div>
                            </div>

                            <div class="field" id="regEmailField">
                                <label for="regEmail">Work email</label>
                                <input type="email" id="regEmail" placeholder="you@company.com" autocomplete="email" required />
                                <div class="field-error">Enter a valid email address.</div>
                            </div>

                            <div class="field" id="regPasswordField">
                                <label for="regPassword">Password</label>
                                <div class="input-wrap">
                                    <input type="password" id="regPassword" placeholder="At least 8 characters" autocomplete="new-password" required minlength="8" />
                                    <button type="button" class="toggle-visibility" data-target="regPassword" aria-label="Show password">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <div class="field-error">Password must be at least 8 characters.</div>
                            </div>

                            <div class="field" id="regConfirmField">
                                <label for="regConfirm">Confirm password</label>
                                <input type="password" id="regConfirm" placeholder="Re-enter your password" autocomplete="new-password" required />
                                <div class="field-error">Passwords don't match.</div>
                            </div>

                            <label class="checkbox-line style-margin-bottom" style="margin-bottom:1.3rem;">
                                <input type="checkbox" id="agreeTerms" required />
                                I agree to the Terms of Service and Privacy Policy
                            </label>

                            <button type="submit" class="submit-btn">
                                Create account
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                        </form>

                        <p class="switch-line" style="margin-top:1.2rem;">
                            Already have an account? <button type="button" id="toLogin">Sign in</button>
                        </p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</main>

<!-- ================= FOOTER ================= -->
<footer>
    <div class="footer-inner">
        <div class="footer-top">
            <div class="footer-brand">
                <a href="#" class="brand">
                    <span class="brand-mark" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 12.5A9 9 0 1 1 11.5 3a7 7 0 0 0 9.5 9.5Z" fill="#161005"/></svg>
                    </span>
                    Nightshift
                </a>
                <p>Scheduling built for people who work when others sleep. Swap shifts, track hours, and stay covered.</p>
            </div>

            <div class="footer-cols">
                <div class="footer-col">
                    <h4>Product</h4>
                    <a href="schedules.php">Schedules</a>
                    <a href="help.php">Time clock</a>
                    <a href="help.php">Shift swaps</a>
                </div>
                <div class="footer-col">
                    <h4>Company</h4>
                    <a href="help.php">About</a>
                    <a href="help.php">Careers</a>
                    <a href="help.php">Contact</a>
                </div>
                <div class="footer-col">
                    <h4>Legal</h4>
                    <a href="help.php">Privacy</a>
                    <a href="help.php">Terms</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="copyright">
                <span>© 2026 Nightshift, Inc.</span>
                <span>Made for people who work when others sleep.</span>
            </div>
            <div class="socials">
                <a href="#" aria-label="X / Twitter"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2H22l-7.6 8.7L23 22h-6.9l-5.4-6.9L4.5 22H1.3l8.1-9.3L1 2h7.1l4.9 6.3L18.9 2Zm-1.2 18h1.9L7.4 4H5.4l12.3 16Z"/></svg></a>
                <a href="#" aria-label="LinkedIn"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3 9h4v12H3V9Zm7 0h3.8v1.7h.05c.53-1 1.83-2.05 3.77-2.05 4.03 0 4.78 2.65 4.78 6.1V21h-4v-5.6c0-1.34-.02-3.07-1.87-3.07-1.87 0-2.16 1.46-2.16 2.97V21h-4V9Z"/></svg></a>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Shared JS Helper -->
<script src="assets/js/main.js"></script>

<script>
    // ----- Panel switching (login / register) -----
    const loginPanel = document.getElementById('loginPanel');
    const registerPanel = document.getElementById('registerPanel');
    const loginBanner = document.getElementById('loginBanner');
    const registerBanner = document.getElementById('registerBanner');

    function showLogin() {
        registerPanel.classList.remove('active');
        loginPanel.classList.add('active');
        clearBanners();
    }
    function showRegister() {
        loginPanel.classList.remove('active');
        registerPanel.classList.add('active');
        clearBanners();
    }

    function clearBanners() {
        hideBanner(loginBanner);
        hideBanner(registerBanner);
    }

    document.getElementById('toRegister').addEventListener('click', showRegister);
    document.getElementById('toLogin').addEventListener('click', showLogin);
    document.getElementById('navSignupBtn').addEventListener('click', () => { showRegister(); if (mobilePanel) mobilePanel.classList.remove('open'); });
    document.getElementById('navLoginBtn').addEventListener('click', () => { showLogin(); if (mobilePanel) mobilePanel.classList.remove('open'); });

    // ----- Simple Client-Side Validations -----
    function setInvalid(fieldEl, invalid) {
        fieldEl.classList.toggle('invalid', invalid);
    }
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    // LOGIN form submission
    document.getElementById('loginForm').addEventListener('submit', (e) => {
        e.preventDefault();
        hideBanner(loginBanner);
        const emailField = document.getElementById('loginEmailField');
        const passField = document.getElementById('loginPasswordField');
        const email = document.getElementById('loginEmail').value.trim();
        const pass = document.getElementById('loginPassword').value;

        const emailOk = emailRe.test(email);
        const passOk = pass.length > 0;
        setInvalid(emailField, !emailOk);
        setInvalid(passField, !passOk);

        if (emailOk && passOk) {
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerText = 'Signing in...';

            fetch('api/api_login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email: email, password: pass })
            })
            .then(res => res.json().then(data => ({ status: res.status, data })))
            .then(({ status, data }) => {
                if (status !== 200) {
                    throw new Error(data.message || 'Login failed');
                }
                showBanner(loginBanner, data.message || 'Login successful!', true);
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 600);
            })
            .catch(err => {
                showBanner(loginBanner, err.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
    });

    // REGISTER form submission
    document.getElementById('registerForm').addEventListener('submit', (e) => {
        e.preventDefault();
        hideBanner(registerBanner);
        const nameField = document.getElementById('regNameField');
        const emailField = document.getElementById('regEmailField');
        const passField = document.getElementById('regPasswordField');
        const confirmField = document.getElementById('regConfirmField');

        const name = document.getElementById('regName').value.trim();
        const email = document.getElementById('regEmail').value.trim();
        const pass = document.getElementById('regPassword').value;
        const confirm = document.getElementById('regConfirm').value;

        const nameOk = /^[a-zA-Z\s]+$/.test(name) && name.length > 0;
        const emailOk = emailRe.test(email);
        const passOk = pass.length >= 8;
        const confirmOk = confirm === pass && confirm.length > 0;

        setInvalid(nameField, !nameOk);
        setInvalid(emailField, !emailOk);
        setInvalid(passField, !passOk);
        setInvalid(confirmField, !confirmOk);

        if (nameOk && emailOk && passOk && confirmOk) {
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerText = 'Creating account...';

            fetch('api/api_register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name: name,
                    email: email,
                    password: pass,
                    confirm: confirm
                })
            })
            .then(res => res.json().then(data => ({ status: res.status, data })))
            .then(({ status, data }) => {
                if (status !== 200) {
                    throw new Error(data.message || 'Registration failed');
                }
                showBanner(registerBanner, data.message || 'Registration successful!', true);
                e.target.reset();
                setTimeout(() => {
                    showLogin();
                }, 1500);
            })
            .catch(err => {
                showBanner(registerBanner, err.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
    });
</script>
</body>
</html>
