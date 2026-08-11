const express = require('express');
const router = express.Router();
const bcrypt = require('bcryptjs');
const User = require('../models/User');
const Role = require('../models/Role');

// Email regex
const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// @route   GET /api/auth/session
// @desc    Check active session context
router.get('/session', (req, res) => {
  if (req.session && req.session.userId) {
    return res.json({
      logged_in: true,
      user: {
        id: req.session.userId,
        name: req.session.name,
        email: req.session.email,
        role_name: req.session.roleName
      }
    });
  }
  return res.json({ logged_in: false });
});

// @route   POST /api/auth/register
// @desc    Register a new user (Assigns 'User' role by default)
router.post('/register', async (req, res) => {
  const { name, email, password, confirm } = req.body;

  // Validation
  if (!name || !email || !password || !confirm) {
    return res.status(400).json({ success: false, message: 'All fields are required.' });
  }

  if (!/^[a-zA-Z\s]+$/.test(name)) {
    return res.status(400).json({ success: false, message: 'Name should only contain letters and spaces.' });
  }

  if (!emailRe.test(email)) {
    return res.status(400).json({ success: false, message: 'Please enter a valid email address.' });
  }

  if (password.length < 8) {
    return res.status(400).json({ success: false, message: 'Password must be at least 8 characters long.' });
  }

  if (password !== confirm) {
    return res.status(400).json({ success: false, message: 'Passwords do not match.' });
  }

  try {
    // Check duplication
    const existingUser = await User.findOne({ email: email.toLowerCase() });
    if (existingUser) {
      return res.status(409).json({ success: false, message: 'An account with this email address already exists.' });
    }

    // Find default User role
    const userRole = await Role.findOne({ name: 'User' });
    if (!userRole) {
      return res.status(500).json({ success: false, message: 'System role definition missing.' });
    }

    // Hash password
    const hashedPassword = await bcrypt.hash(password, 10);

    // Save user
    const newUser = new User({
      name,
      email: email.toLowerCase(),
      password: hashedPassword,
      role: userRole._id
    });
    await newUser.save();

    return res.json({
      success: true,
      message: 'Registration successful! You can now log in.'
    });

  } catch (err) {
    console.error('Registration API Error:', err);
    return res.status(500).json({ success: false, message: 'An internal server error occurred.' });
  }
});

// @route   POST /api/auth/login
// @desc    Login authentication & session startup
router.post('/login', async (req, res) => {
  const { email, password } = req.body;

  if (!email || !password) {
    return res.status(400).json({ success: false, message: 'Both email and password fields are required.' });
  }

  if (!emailRe.test(email)) {
    return res.status(400).json({ success: false, message: 'Please enter a valid email address.' });
  }

  try {
    // Find user and populate their role
    const user = await User.findOne({ email: email.toLowerCase() }).populate('role');
    if (!user) {
      return res.status(401).json({ success: false, message: 'Invalid email or password.' });
    }

    // Verify password
    const isMatch = await bcrypt.compare(password, user.password);
    if (!isMatch) {
      return res.status(401).json({ success: false, message: 'Invalid email or password.' });
    }

    // Regenerate Session ID to prevent session fixation attacks
    req.session.regenerate((err) => {
      if (err) {
        console.error('Session regeneration error:', err);
        return res.status(500).json({ success: false, message: 'Failed to start secure session.' });
      }

      // Populate session variables
      req.session.userId = user._id.toString();
      req.session.name = user.name;
      req.session.email = user.email;
      req.session.roleName = user.role.name;

      // Determine redirect path
      const redirect = (user.role.name === 'Admin') ? 'admin_dashboard.html' : 'dashboard.html';

      return res.json({
        success: true,
        message: `Welcome back, ${user.name}!`,
        redirect: redirect
      });
    });

  } catch (err) {
    console.error('Login API Error:', err);
    return res.status(500).json({ success: false, message: 'An internal server error occurred.' });
  }
});

// @route   POST /api/auth/logout
// @desc    Secure session logout
router.post('/logout', (req, res) => {
  if (req.session) {
    req.session.destroy((err) => {
      if (err) {
        console.error('Session destroy failure:', err);
        return res.status(500).json({ success: false, message: 'Logout failed.' });
      }
      res.clearCookie('connect.sid'); // Clean cookie
      return res.json({ success: true, message: 'Logged out successfully.' });
    });
  } else {
    return res.json({ success: true });
  }
});

module.exports = router;
