# User Management System (Nightshift)

A premium, secure User Management System designed with a modern dark-mode aesthetic for rosters and shift management. This project connects a high-fidelity frontend directly to a local MongoDB database through a modular Node.js Express backend.

---

## Features

- **User Registration**: Client-side validation combined with secure server-side validation to prevent duplicate registrations and validate names, emails, and passwords.
- **Login / Logout**: Session-based authentication using `express-session` featuring session ID regeneration on login to protect against Session Fixation.
- **Role-Based Authentication**: Middleware endpoints and static HTML templates protected by session-based authorization checks. Differentiates access between `Admin` (Roster Control Panel) and `User` (Dashboard/Profile Settings).
- **Admin Dashboard (Roster Control)**: Renders user statistics (Totals, Admins, Standard Users) and displays an interactive management registry for creating, viewing, editing, and deleting accounts.
- **User Profile Management**: Personal data modification (Name, Email, Phone, Password) dynamically saved.
- **Secure Profile Picture Upload**: Direct file validation via `multer` (verifying max file size 2 MB, filename extension, and MIME type safety) that moves and stores files inside a protected upload directory under a randomized unique name.
- **Strict Security Architecture**: Protection against SQL/NoSQL Injection using Mongoose schemas and strict JSON bindings, XSS defense, password security via bcrypt hashing (`bcryptjs`), and direct route access blocks.
- **Auto-Seeding Database**: The server automatically connects to MongoDB, seeds the Roles, and seeds default User/Admin accounts on the first launch if they don't exist.

---

## Technologies

- **Frontend**: HTML5, CSS3 Variables (Modern Custom Tokens), Vanilla JavaScript (Fetch API, asynchronous DOM rendering, form validation handlers).
- **Backend**: Node.js, Express (Routing, Session storage).
- **Database**: MongoDB (Mongoose models, Indexes).

---

## Installation & Setup

Follow these steps to deploy and run this project locally:

### 1. Pre-requisites
Make sure you have **Node.js** (v18 or higher) and **MongoDB** installed and running on your computer.
- MongoDB is typically running locally on `mongodb://127.0.0.1:27017`.

### 2. Install Project Dependencies
Open your project terminal and install all required NPM packages:
```bash
npm install
```

### 3. Configure Environment Variables
- Copy the environment variables template file:
  ```bash
  copy .env.example .env
  ```
- Open `.env` and verify the values:
  - `PORT=3000` (The port the server will run on).
  - `MONGO_URI=mongodb://127.0.0.1:27017/user_management` (Your local MongoDB URI).
  - `SESSION_SECRET` (A secure random string key used to encrypt cookie sessions).

### 4. Run the Server
Start the development server:
```bash
npm run dev
```
You should see:
```text
Server is running at http://localhost:3000
MongoDB connection established successfully.
Role "Admin" pre-seeded.
Role "User" pre-seeded.
Default Admin user pre-seeded.
Default User pre-seeded.
```

### 5. Access in Browser
Open your browser and navigate to:
**[http://localhost:3000/1.html](http://localhost:3000/1.html)**

---

## Default Seed Accounts

The server seeds two default users on startup. You can log in using these default credentials:

### 1. System Administrator
- **Email**: `admin@nightshift.com`
- **Password**: `Admin@12345`
- **Role**: Admin (Redirects to [admin_dashboard.html](file:///d:/task2/admin_dashboard.html))

### 2. Normal Roster Member
- **Email**: `user@nightshift.com`
- **Password**: `User@12345`
- **Role**: User (Redirects to [dashboard.html](file:///d:/task2/dashboard.html))

---

## Frontend-Backend Communication Diagram

The frontend utilizes asynchronous JavaScript `fetch` calls to communicate with the Express API router which outputs clean JSON payloads:

```mermaid
sequenceDiagram
    autonumber
    actor User as Client Browser
    participant API as Express Router
    participant DB as MongoDB

    User->>API: POST /api/auth/login (JSON payload)
    activate API
    API->>DB: User.findOne({ email }).populate('role')
    activate DB
    DB-->>API: Return User document (hashed password)
    deactivate DB
    API->>API: bcrypt.compare() and req.session.regenerate()
    API-->>User: {"success": true, "redirect": "dashboard.html"}
    deactivate API
    
    User->>User: Location redirect to dashboard.html
```

### Session Protection & Redirect flow:
- When a page load request (e.g. `dashboard.html` or `admin_dashboard.html`) is processed, a static script fetches `/api/auth/session` on load.
- If the session is invalid, the client automatically redirects to `1.html`.
- For routes that execute backend actions, the request is intercepted by `requireLogin` or `requireAdmin` middlewares. If unauthorized, they respond with HTTP `401` or `403` JSON errors, which the frontend catches to display warning banners.

---

## Common Errors & Solutions

### 1. MongoDB Connection Error
- **Symptoms**: The server crashes on launch showing `MongooseServerSelectionError: connect ECONNREFUSED 127.0.0.1:27017`.
- **Root Cause**: The MongoDB database service is not started on your machine.
- **Solution**: Open your terminal (or services panel) and start MongoDB:
  - Windows: `net start MongoDB` or start "MongoDB Server" in Services.msc.
  - Mac: `brew services start mongodb-community`.

### 2. Profile Picture Upload Fails
- **Symptoms**: Image uploads return "File size is too large. Maximum size is 2 MB."
- **Root Cause**: The image file size exceeds the 2MB limit.
- **Solution**: Compress your image or use a smaller PNG/JPG. 

### 3. Modifying User Details Returns "Conflict"
- **Symptoms**: Saving changes returns "This email address is already in use by another account."
- **Root Cause**: You changed your email to an email address that is already registered to a different user.
- **Solution**: Use a unique email address.
