# Online Bookstore Management System (BookStore) — PHP & MySQL

A complete, modern Online Bookstore Management System built using a native PHP backend with PDO, a local MySQL database, and a high-fidelity Bootstrap 5 responsive frontend. It is designed to run locally using XAMPP.

---

## Technical Features

### User Features:
- **Registration & Login**: Secure credential authentication featuring PHP session variables and password validation.
- **Dynamic Catalogue**: Browse, keyword search (title/author), and filter books by category.
- **Pagination**: Splitting book catalog displays systematically into pages (6 books per page).
- **Shopping Cart**: Session-based cart storage (`$_SESSION['cart']`) that supports adding books, adjusting item quantities (validated against stock availability), and clearing selections.
- **Atomic Checkout**: Transaction-based order placement:
  1. Creates order records.
  2. Inserts ordered items.
  3. Safely decrements book stock numbers.
- **Order History**: User dashboard detailing placed orders, invoices, and transaction statuses.

### Admin Features:
- **Admin Dashboard**: Real-time sales charts and analytical metrics (total revenue, count of books, total orders, users).
- **Book CRUD Inventory**: Complete control panel to view, search, add, edit, and delete books.
- **Category CRUD**: Manage standard genres.
- **Customer Control**: Promoting/demoting user permissions or deleting user accounts.
- **Orders Pipeline**: Detailed list of customer checkouts. Advance order statuses (Pending, Shipped, Delivered, Cancelled).

---

## Installation & Setup

### 1. Place project under htdocs
Ensure the project folder `task4` is inside your XAMPP `htdocs` directory:
- Windows: `C:\xampp\htdocs\task2\task4`

### 2. Start Services
Open the **XAMPP Control Panel** and click **Start** for:
- **Apache**
- **MySQL**

### 3. Setup Database in phpMyAdmin
1. Open your browser and navigate to `http://localhost/phpmyadmin/`.
2. Click **New** in the sidebar, type `bookstore_management` as the database name, and click **Create**.
3. Select the `bookstore_management` database.
4. Click the **Import** tab at the top.
5. Choose the SQL file located at: `database/bookstore.sql` (inside the `task4` folder).
6. Click **Import** (or **Go**).

### 4. Run the Project
Open your browser and navigate to:
**[http://localhost/task2/task4/index.php](http://localhost/task2/task4/index.php)**

---

## Default Login Credentials

### 1. System Administrator
- **Email**: `admin@bookstore.com`
- **Password**: `Admin@12345`
- **Role**: Admin (Accesses the `/admin/` dashboard)

### 2. Standard Customer
- **Email**: `user@bookstore.com`
- **Password**: `User@12345`
- **Role**: User (Accesses order checkout & dashboard history)

---

## Code Directory Structure

```text
task4/
│
├── assets/
│   ├── css/
│   │   └── style.css            # Custom premium dark-indigo theme overrides
│   └── js/
│       └── cart.js              # Cart management (AJAX updates & items removal)
│
├── config/
│   └── db.php                  # PDO database connector & session helper functions
│
├── database/
│   └── bookstore.sql            # Database creation schemas & seed records
│
├── admin/
│   ├── dashboard.php            # Analytics metrics panel
│   ├── books.php                # Book catalogue inventory management (CRUD)
│   ├── categories.php           # Genre categories manager (CRUD)
│   ├── users.php                # Account registry permissions (CRUD)
│   └── orders.php               # Customer orders dispatch pipeline
│
├── index.php                   # Bookstore landing page (browsing catalog, filters, search, pagination)
├── login.php                   # Login portal
├── register.php                # Account registration
├── logout.php                  # Sign out handler
├── dashboard.php               # User profile & orders list
├── cart.php                    # Shopping cart checkout interface
├── checkout.php                # Shipping input & transaction checkout
└── api_cart.php                # Cart AJAX backend endpoint
```
