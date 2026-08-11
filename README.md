# User Management System (Nightshift)

A premium, secure User Management System designed with a modern dark-mode aesthetic for rosters and shift management. This project connects a high-fidelity frontend directly to a normalized MySQL database through a modular PHP 8+ backend.

---

## Features

- **User Registration**: Client-side validation combined with secure server-side validation to prevent duplicate registrations and validate names, emails, and passwords.
- **Login / Logout**: PHP session-based authentication featuring session ID regeneration to protect against Session Fixation.
- **Role-Based Authentication**: Custom endpoints and templates protected by session-based authorization middleware. Differs access between `Admin` (Roster Control Panel) and `User` (Dashboard/Profile Settings).
- **Admin Dashboard (Roster Control)**: Renders user statistics (Totals, Admins, Standard Users) and displays an interactive management registry for creating, viewing, editing, and deleting accounts.
- **User Profile Management**: Personal data modification (Name, Email, Phone, Password) dynamically saved using prepared statements.
- **Secure Profile Picture Upload**: Direct file validation (verifying max file size 2 MB, filename extension, and MIME type safety) that moves and stores files inside a protected upload directory under a randomized unique name.
- **Strict Security Architecture**: Protection against SQL Injection using PDO prepared statements, XSS defense using `htmlspecialchars()`, password security via bcrypt hashing (`password_hash` and `password_verify`), and direct page access blocks.

---

## Technologies

- **Frontend**: HTML5, CSS3 Variables (Modern Custom Tokens), Vanilla JavaScript (Fetch API, asynchronous DOM rendering, form validation handlers).
- **Backend**: PHP 8+ (Modular Session checking, Middleware, JSON API responses).
- **Database**: MySQL (Normalized 1NF, 2NF, 3NF schema, Indexes, Foreign keys).
- **Local Server Environment**: Apache via XAMPP.

---

## Installation & Setup

Follow these steps to deploy and run this project locally:

### 1. Install XAMPP
Download and install **XAMPP for Windows** (v8.0 or newer recommended) from the official [Apache Friends website](https://www.apachefriends.org/).

### 2. Start Services
- Open the **XAMPP Control Panel**.
- Click the **Start** button next to **Apache** and **MySQL** to launch the local web server and database server.

### 3. Clone / Move Project Files
Place the project folder inside XAMPP's root document directory:
`C:\xampp\htdocs\<project-name>` (e.g. `C:\xampp\htdocs\nightshift`)

### 4. Create and Seed Database
- Open your browser and navigate to **phpMyAdmin**: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
- Click on **New** in the sidebar to create a new database.
- Name the database: `user_management`
- Select the database, navigate to the **Import** tab.
- Click **Choose File** and select the schema script: `database/database.sql`
- Click **Go** at the bottom to execute the tables creation and seed initial mock accounts.

### 5. Configure Database Connection
- Go to the directory: `backend/config/`
- Locate the example credentials file: `db_credentials.example.php`
- Copy it and rename the copy to: `db_credentials.php`
- Open `db_credentials.php` and verify/update the database credentials to match your MySQL settings:
  ```php
  define('DB_HOST', 'localhost');
  define('DB_USER', 'root'); // Default XAMPP MySQL user
  define('DB_PASS', '');     // Default XAMPP MySQL password is empty
  define('DB_NAME', 'user_management');
  define('DB_PORT', '3306');
  ```
  *(Note: `db_credentials.php` is configured in `.gitignore` so your local passwords will never be accidentally committed to Git).*

### 6. Run in Browser
Open your browser and navigate to the project entrypoint:
[http://localhost/nightshift/1.html](http://localhost/nightshift/1.html)

---

## Default Seed Accounts

The database seed script (`database/database.sql`) populates two default users with preset permissions. You can log in using these default credentials:

### 1. System Administrator
- **Email**: `admin@nightshift.com`
- **Password**: `Admin@12345`
- **Role**: Admin (Redirects to [admin_dashboard.php](file:///d:/task2/admin_dashboard.php))

### 2. Normal Roster Member
- **Email**: `user@nightshift.com`
- **Password**: `User@12345`
- **Role**: User (Redirects to [dashboard.php](file:///d:/task2/dashboard.php))

---

## Frontend-Backend Communication Diagram

The frontend utilizes asynchronous Javascript `fetch` calls to communicate with the PHP controllers which output clean JSON payloads:

```mermaid
sequenceDiagram
    autonumber
    actor User as Client Browser
    participant API as PHP Backend
    participant DB as MySQL Database

    User->>API: POST /backend/auth/login.php (JSON payload)
    activate API
    API->>DB: Prepared Select (email lookup)
    activate DB
    DB-->>API: Return user info + hashed password
    deactivate DB
    API->>API: password_verify() and session_start()
    API-->>User: {"success": true, "redirect": "dashboard.php"}
    deactivate API
    
    User->>User: Location redirect to dashboard.php
```

### Session Protection & Redirect flow:
- When a page load request (e.g. `dashboard.php` or `admin_dashboard.php`) is processed, the page imports `require_login.php` or `require_admin.php` at the very first line.
- If the session variable `$_SESSION['user_id']` is absent, the server immediately issues a `Location: 1.html` redirect header, preventing unauthorized rendering.
- For client AJAX requests, the middleware responds with a HTTP `401 Unauthorized` or `403 Forbidden` JSON response code, which Javascript catches to display warning banners.

---

## Common Errors & Solutions

### 1. Database Connection Failed
- **Symptoms**: Form submissions return "Database connection failed" or page displays "We are experiencing database connectivity issues."
- **Root Cause**: MySQL service is stopped in XAMPP, or database name/credentials in `backend/config/db_credentials.php` are incorrect.
- **Solution**: Open XAMPP Control Panel, ensure MySQL is green and running on port 3306. Check your `db_credentials.php` file settings.

### 2. Profile Picture Upload Fails with Size Limit
- **Symptoms**: Image uploads return "File size is too large. Maximum size is 2 MB."
- **Root Cause**: The image file size exceeds the 2MB limit in the script, or PHP's built-in file upload upload limit is set lower in `php.ini`.
- **Solution**: Compress your image or use a smaller PNG/JPG. If you need larger uploads, modify `upload_max_filesize` and `post_max_size` inside `php.ini` of XAMPP.

### 3. Modifying User Details Returns "Conflict"
- **Symptoms**: Saving changes returns "This email address is already in use by another account."
- **Root Cause**: You changed your email to an email address that is already registered to a different user in the database.
- **Solution**: Use a unique email address. The database enforces standard email uniqueness to prevent registration account hijacking.

### 4. Admin Dashboard table displays "Connection Error"
- **Symptoms**: Registry table remains empty showing a connection or JSON parse error.
- **Root Cause**: Session has expired or you are accessing the page directly without being logged in.
- **Solution**: Go back to `1.html`, log in using the Admin credentials (`admin@nightshift.com`), and verify that your session cookie is correctly created.
