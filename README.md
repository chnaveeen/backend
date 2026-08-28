# User Management System (Nightshift) — PHP & MySQL

A premium, secure User Management System designed with a modern dark-mode aesthetic for rosters and shift management. This project connects a high-fidelity Bootstrap 5 frontend to a local MySQL database through a native PHP backend.

---

## Technical Features

- **User Registration**: Client-side validation combined with secure server-side PHP validation (name constraints, valid email structure, minimum 8 characters password limit).
- **Authentication**: Session-based authentication using secure PHP sessions (`session_start()`). ID regeneration on login protects against Session Fixation.
- **Role-Based Authorization**: Middlewares and page routing checks protect views, differentiating access between `Admin` (Roster Control Panel) and `User` (Dashboard).
- **Admin Registry (CRUD Operations)**: Administrators can view all accounts in an interactive table, add new accounts, edit credentials/roles, and delete accounts with a dynamic confirmation modal.
- **Profile Management**: Personal details modifications (Name, Email, Phone) and Password reset capabilities.
- **Secure Avatar Uploads**: Profile picture upload module validates file sizes (max 2 MB) and MIME types (JPG, JPEG, PNG, WEBP), generates randomized unique filenames, and purges previous avatar files.
- **Strict Security Architecture**: Protection against SQL Injection using PDO Prepared Statements. Passwords are securely stored using PHP's `password_hash()` (bcrypt).

---

## Installation & Setup

Follow these steps to run this project locally on your machine using **XAMPP**:

### 1. Download and Install XAMPP
Make sure you have [XAMPP](https://www.apachefriends.org/index.html) installed on your computer.

### 2. Place Project in htdocs
Copy this project folder (`task2`) into the XAMPP directory:
- Windows: `C:\xampp\htdocs\task2`

### 3. Start Apache & MySQL Server
Open the **XAMPP Control Panel** and click **Start** next to:
- **Apache**
- **MySQL**

### 4. Create and Import MySQL Database
1. Open your browser and navigate to `http://localhost/phpmyadmin/`.
2. Click **New** in the sidebar.
3. Set the database name to `user_management` and click **Create**.
4. Select the `user_management` database, click the **Import** tab at the top.
5. Choose the SQL file located at: `database/database.sql` (inside the project folder).
6. Scroll down and click **Import** (or **Go**).

### 5. Access the Web Application
Open your browser and navigate to:
**[http://localhost/task2/index.php](http://localhost/task2/index.php)**

---

## Default Seed Accounts

The database seeds two accounts. You can log in using these credentials:

### 1. System Administrator
- **Email**: `admin@nightshift.com`
- **Password**: `Admin@12345`
- **Role**: Admin (Redirects to `admin_dashboard.php`)

### 2. Regular User
- **Email**: `user@nightshift.com`
- **Password**: `User@12345`
- **Role**: User (Redirects to `dashboard.php`)

---

## Folder Structure

```text
task2/
│
├── assets/
│   ├── css/
│   │   └── style.css            # Premium unified dark mode CSS variables & styles
│   └── js/
│       └── main.js             # Common JavaScript helpers and toggles
│
├── config/
│   └── db.php                  # PDO database connection & secure session helpers
│
├── database/
│   └── database.sql            # Database schema & table seed values
│
├── api/
│   ├── api_session.php         # Check active session context
│   ├── api_login.php           # Log in & session start
│   ├── api_register.php        # Register a new member
│   ├── api_profile.php         # Fetch or update personal details
│   ├── api_upload_avatar.php   # Secure profile picture upload validation
│   ├── api_users.php           # Admin CRUD operations handler
│   └── api_team.php            # Retrieve teammates list
│
├── uploads/
│   └── profile/                # Holds uploaded profile picture images (created dynamically)
│
├── index.php                   # Portal landing page (Login & Register panels)
├── dashboard.php               # Roster member dashboard
├── admin_dashboard.php         # Admin control panel (Roster Registry CRUD)
├── profile.php                 # Account settings page
├── team.php                    # Team roster page
├── schedules.php               # Shift schedules calendar view
├── pricing.php                 # Roster service plans
├── help.php                    # FAQ and Help Center
└── logout.php                  # Sign out handler
```
