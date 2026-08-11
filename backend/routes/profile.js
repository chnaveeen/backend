const express = require('express');
const router = express.Router();
const bcrypt = require('bcryptjs');
const crypto = require('crypto');
const multer = require('multer');
const path = require('path');
const fs = require('fs');
const { requireLogin } = require('../middleware/auth');
const User = require('../models/User');

const uploadDir = path.join(__dirname, '../uploads/profile/');

// Configure Multer Storage
const storage = multer.diskStorage({
  destination: (req, file, cb) => {
    if (!fs.existsSync(uploadDir)) {
      fs.mkdirSync(uploadDir, { recursive: true });
    }
    cb(null, uploadDir);
  },
  filename: (req, file, cb) => {
    const fileExt = path.extname(file.originalname).toLowerCase();
    const uniqueName = crypto.randomBytes(16).toString('hex') + fileExt;
    cb(null, uniqueName);
  }
});

// Configure Multer File Filter & Limits
const upload = multer({
  storage: storage,
  limits: { fileSize: 2 * 1024 * 1024 }, // 2 MB limit
  fileFilter: (req, file, cb) => {
    const allowedExtensions = ['.jpg', '.jpeg', '.png', '.webp'];
    const allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

    const ext = path.extname(file.originalname).toLowerCase();
    const mime = file.mimetype;

    if (!allowedExtensions.includes(ext) || !allowedMimes.includes(mime)) {
      return cb(new Error('Invalid file type. Only JPG, JPEG, PNG, and WEBP images are allowed.'));
    }
    cb(null, true);
  }
}).single('profile_picture');

// Protect all routes in this router
router.use(requireLogin);

// @route   GET /api/profile
// @desc    Retrieve current profile details
router.get('/', async (req, res) => {
  try {
    const user = await User.findById(req.session.userId).populate('role', 'name');
    if (!user) {
      return res.status(404).json({ success: false, message: 'User profile not found.' });
    }
    return res.json({
      success: true,
      user: {
        id: user._id,
        name: user.name,
        email: user.email,
        phone: user.phone || '',
        profile_picture: user.profilePicture,
        role_name: user.role.name
      }
    });
  } catch (err) {
    console.error('Fetch profile API error:', err);
    return res.status(500).json({ success: false, message: 'Server error retrieving profile.' });
  }
});

// @route   POST /api/profile/update
// @desc    Update personal details and password
router.post('/update', async (req, res) => {
  const { name, email, phone, current_password, new_password, confirm_new_password } = req.body;

  if (!name || !email) {
    return res.status(400).json({ success: false, message: 'Name and email are required.' });
  }

  if (!/^[a-zA-Z\s]+$/.test(name)) {
    return res.status(400).json({ success: false, message: 'Name should only contain letters and spaces.' });
  }

  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRe.test(email)) {
    return res.status(400).json({ success: false, message: 'Please enter a valid email address.' });
  }

  try {
    // Check email uniqueness
    const duplicate = await User.findOne({ email: email.toLowerCase(), _id: { $ne: req.session.userId } });
    if (duplicate) {
      return res.status(409).json({ success: false, message: 'This email address is already in use by another account.' });
    }

    const user = await User.findById(req.session.userId);
    if (!user) {
      return res.status(404).json({ success: false, message: 'User not found.' });
    }

    // Assign standard updates
    user.name = name;
    user.email = email.toLowerCase();
    user.phone = phone || '';

    // Check optional password update
    if (new_password) {
      if (!current_password) {
        return res.status(400).json({ success: false, message: 'Current password is required to change password.' });
      }

      const isMatch = await bcrypt.compare(current_password, user.password);
      if (!isMatch) {
        return res.status(401).json({ success: false, message: 'Incorrect current password.' });
      }

      if (new_password.length < 8) {
        return res.status(400).json({ success: false, message: 'New password must be at least 8 characters long.' });
      }

      if (new_password !== confirm_new_password) {
        return res.status(400).json({ success: false, message: 'New passwords do not match.' });
      }

      user.password = await bcrypt.hash(new_password, 10);
    }

    await user.save();

    // Sync session variables
    req.session.name = user.name;
    req.session.email = user.email;

    return res.json({ success: true, message: 'Profile updated successfully!' });

  } catch (err) {
    console.error('Update profile API error:', err);
    return res.status(500).json({ success: false, message: 'Server error updating profile.' });
  }
});

// @route   POST /api/profile/upload-avatar
// @desc    Upload profile picture
router.post('/upload-avatar', (req, res) => {
  upload(req, res, async (err) => {
    if (err) {
      // Check Multer limits or filter errors
      return res.status(400).json({ success: false, message: err.message });
    }

    if (!req.file) {
      return res.status(400).json({ success: false, message: 'No file was uploaded.' });
    }

    try {
      const user = await User.findById(req.session.userId);
      if (!user) {
        // Clean up file if user profile doesn't exist
        fs.unlinkSync(req.file.path);
        return res.status(404).json({ success: false, message: 'User profile not found.' });
      }

      const relativePath = 'backend/uploads/profile/' + req.file.filename;

      // Delete old photo file from disk if it exists
      if (user.profilePicture) {
        const oldPath = path.join(__dirname, '../../', user.profilePicture);
        if (fs.existsSync(oldPath)) {
          fs.unlinkSync(oldPath);
        }
      }

      // Update db record
      user.profilePicture = relativePath;
      await user.save();

      return res.json({
        success: true,
        message: 'Profile picture uploaded successfully!',
        path: relativePath
      });

    } catch (dbErr) {
      console.error('Avatar DB update error:', dbErr);
      // Clean up uploaded file if DB update fails
      if (req.file && fs.existsSync(req.file.path)) {
        fs.unlinkSync(req.file.path);
      }
      return res.status(500).json({ success: false, message: 'Internal server error saving avatar details.' });
    }
  });
});

// @route   GET /api/profile/team
// @desc    Retrieve team members list (Name, Email, Phone, Avatar)
router.get('/team', async (req, res) => {
  try {
    const teammates = await User.find()
      .populate('role', 'name')
      .select('name email phone profilePicture role');
    
    const formatted = teammates.map(user => ({
      name: user.name,
      email: user.email,
      phone: user.phone || '',
      profile_picture: user.profilePicture || '',
      role_name: user.role.name
    }));

    return res.json({ success: true, team: formatted });
  } catch (err) {
    console.error('Teammate fetch API error:', err);
    return res.status(500).json({ success: false, message: 'Server error retrieving teammates.' });
  }
});

module.exports = router;
