const express = require('express');
const router = express.Router();
const bcrypt = require('bcryptjs');
const path = require('path');
const fs = require('fs');
const { requireAdmin } = require('../middleware/auth');
const User = require('../models/User');
const Role = require('../models/Role');

const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// Protect all routes in this router with Admin credentials
router.use(requireAdmin);

// @route   GET /api/users
// @desc    Retrieve all users registry list (excluding passwords)
router.get('/', async (req, res) => {
  try {
    const users = await User.find()
      .populate('role', 'name')
      .select('-password')
      .sort({ createdAt: 1 });

    const formattedUsers = users.map(user => ({
      id: user._id,
      name: user.name,
      email: user.email,
      phone: user.phone || '',
      profile_picture: user.profilePicture || '',
      role_id: user.role._id,
      role_name: user.role.name,
      created_at: user.createdAt
    }));

    return res.json({ success: true, users: formattedUsers });

  } catch (err) {
    console.error('Admin Get users list error:', err);
    return res.status(500).json({ success: false, message: 'Server error retrieving user registry.' });
  }
});

// @route   GET /api/users/:id
// @desc    Retrieve a single user details
router.get('/:id', async (req, res) => {
  try {
    const user = await User.findById(req.params.id).populate('role', 'name');
    if (!user) {
      return res.status(404).json({ success: false, message: 'User not found.' });
    }

    return res.json({
      success: true,
      user: {
        id: user._id,
        name: user.name,
        email: user.email,
        phone: user.phone || '',
        profile_picture: user.profilePicture || '',
        role_id: user.role._id,
        role_name: user.role.name,
        created_at: user.createdAt
      }
    });

  } catch (err) {
    console.error('Admin Get single user error:', err);
    return res.status(500).json({ success: false, message: 'Server error retrieving user details.' });
  }
});

// @route   POST /api/users
// @desc    Create a new user (Admin CRUD)
router.post('/', async (req, res) => {
  const { name, email, phone, role_id, password } = req.body;

  if (!name || !email || !password || !role_id) {
    return res.status(400).json({ success: false, message: 'Name, email, password, and role are required.' });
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

  try {
    // Check if role exists
    const role = await Role.findById(role_id);
    if (!role) {
      return res.status(400).json({ success: false, message: 'Invalid role specified.' });
    }

    // Check duplicate email
    const duplicate = await User.findOne({ email: email.toLowerCase() });
    if (duplicate) {
      return res.status(409).json({ success: false, message: 'An account with this email address already exists.' });
    }

    const hashedPassword = await bcrypt.hash(password, 10);

    const newUser = new User({
      name,
      email: email.toLowerCase(),
      phone: phone || '',
      role: role._id,
      password: hashedPassword
    });
    await newUser.save();

    return res.json({ success: true, message: 'User created successfully!' });

  } catch (err) {
    console.error('Admin Create user error:', err);
    return res.status(500).json({ success: false, message: 'Server error creating user.' });
  }
});

// @route   PUT /api/users/:id
// @desc    Update user details (Admin CRUD)
router.put('/:id', async (req, res) => {
  const { name, email, phone, role_id, password } = req.body;
  const userId = req.params.id;

  if (!name || !email || !role_id) {
    return res.status(400).json({ success: false, message: 'Name, email, and role are required.' });
  }

  if (!/^[a-zA-Z\s]+$/.test(name)) {
    return res.status(400).json({ success: false, message: 'Name should only contain letters and spaces.' });
  }

  if (!emailRe.test(email)) {
    return res.status(400).json({ success: false, message: 'Please enter a valid email address.' });
  }

  try {
    const user = await User.findById(userId);
    if (!user) {
      return res.status(404).json({ success: false, message: 'User not found.' });
    }

    // Check duplicate email (excluding current edited user)
    const duplicate = await User.findOne({ email: email.toLowerCase(), _id: { $ne: userId } });
    if (duplicate) {
      return res.status(409).json({ success: false, message: 'This email address is already in use by another account.' });
    }

    // Validate role
    const role = await Role.findById(role_id);
    if (!role) {
      return res.status(400).json({ success: false, message: 'Invalid role specified.' });
    }

    user.name = name;
    user.email = email.toLowerCase();
    user.phone = phone || '';
    user.role = role._id;

    // Optional password reset
    if (password) {
      if (password.length < 8) {
        return res.status(400).json({ success: false, message: 'Password must be at least 8 characters long.' });
      }
      user.password = await bcrypt.hash(password, 10);
    }

    await user.save();

    // If updating own credentials, update session variables
    if (userId === req.session.userId) {
      req.session.name = user.name;
      req.session.email = user.email;
      req.session.roleName = role.name;
    }

    return res.json({ success: true, message: 'User updated successfully!' });

  } catch (err) {
    console.error('Admin Update user error:', err);
    return res.status(500).json({ success: false, message: 'Server error updating user details.' });
  }
});

// @route   DELETE /api/users/:id
// @desc    Delete user record & purge their avatar files
router.delete('/:id', async (req, res) => {
  const userId = req.params.id;

  if (userId === req.session.userId) {
    return res.status(400).json({ success: false, message: 'Operation forbidden: You cannot delete your own admin account.' });
  }

  try {
    const user = await User.findById(userId);
    if (!user) {
      return res.status(404).json({ success: false, message: 'User not found.' });
    }

    // Delete record from DB
    await User.findByIdAndDelete(userId);

    // Physical clean up of avatar image file from disk
    if (user.profilePicture) {
      const filePath = path.join(__dirname, '../../', user.profilePicture);
      if (fs.existsSync(filePath)) {
        fs.unlinkSync(filePath);
      }
    }

    return res.json({ success: true, message: 'User deleted successfully!' });

  } catch (err) {
    console.error('Admin Delete user error:', err);
    return res.status(500).json({ success: false, message: 'Server error deleting user.' });
  }
});

module.exports = router;
