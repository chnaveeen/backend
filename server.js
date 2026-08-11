const express = require('express');
const mongoose = require('mongoose');
const session = require('express-session');
const path = require('path');
const bcrypt = require('bcryptjs');
require('dotenv').config();

const Role = require('./backend/models/Role');
const User = require('./backend/models/User');

const app = express();
const PORT = process.env.PORT || 3000;

// Connect to MongoDB
mongoose.connect(process.env.MONGO_URI || 'mongodb://127.0.0.1:27017/user_management')
  .then(() => {
    console.log('MongoDB connection established successfully.');
    seedDatabase(); // Seed roles and default accounts
  })
  .catch((err) => {
    console.error('MongoDB connection error:', err);
    process.exit(1);
  });

// Express Middlewares
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// Express Session configuration
app.use(session({
  secret: process.env.SESSION_SECRET || 'fallback_secret_for_sessions',
  resave: false,
  saveUninitialized: false,
  cookie: {
    maxAge: 24 * 60 * 60 * 1000, // 24 hours
    httpOnly: true,
    sameSite: 'lax',
    secure: false // Set true if running HTTPS in production
  }
}));

// Serves upload assets dynamically
app.use('/backend/uploads', express.static(path.join(__dirname, 'backend/uploads')));

// Register Routes
app.use('/api/auth', require('./backend/routes/auth'));
app.use('/api/profile', require('./backend/routes/profile'));
app.use('/api/users', require('./backend/routes/users'));

// Serve HTML templates statically (serves root files like 1.html, dashboard.html etc)
app.use(express.static(path.join(__dirname)));

// Fallback to serving 1.html for unmatched requests (except API requests)
app.get('*', (req, res, next) => {
  if (req.path.startsWith('/api/')) return next();
  res.sendFile(path.join(__dirname, '1.html'));
});

// Start Server
app.listen(PORT, () => {
  console.log(`Server is running at http://localhost:${PORT}`);
});

// Seeding DB logic
async function seedDatabase() {
  try {
    // 1. Seed Roles
    let adminRole = await Role.findOne({ name: 'Admin' });
    if (!adminRole) {
      adminRole = new Role({ name: 'Admin' });
      await adminRole.save();
      console.log('Role "Admin" pre-seeded.');
    }

    let userRole = await Role.findOne({ name: 'User' });
    if (!userRole) {
      userRole = new Role({ name: 'User' });
      await userRole.save();
      console.log('Role "User" pre-seeded.');
    }

    // 2. Seed Default Admin Account
    const defaultAdminEmail = 'admin@nightshift.com';
    const adminExists = await User.findOne({ email: defaultAdminEmail });
    if (!adminExists) {
      const hashedAdminPassword = await bcrypt.hash('Admin@12345', 10);
      const defaultAdmin = new User({
        name: 'System Admin',
        email: defaultAdminEmail,
        password: hashedAdminPassword,
        phone: '+15550199',
        role: adminRole._id
      });
      await defaultAdmin.save();
      console.log('Default Admin user pre-seeded.');
    }

    // 3. Seed Default User Account
    const defaultUserEmail = 'user@nightshift.com';
    const userExists = await User.findOne({ email: defaultUserEmail });
    if (!userExists) {
      const hashedUserPassword = await bcrypt.hash('User@12345', 10);
      const defaultUser = new User({
        name: 'Jordan Lee',
        email: defaultUserEmail,
        password: hashedUserPassword,
        phone: '+15550100',
        role: userRole._id
      });
      await defaultUser.save();
      console.log('Default User pre-seeded.');
    }

  } catch (err) {
    console.error('Seeding database error:', err);
  }
}
