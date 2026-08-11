// Auth Middlewares for route protection

module.exports = {
  requireLogin: (req, res, next) => {
    if (!req.session || !req.session.userId) {
      const isJson = req.xhr || (req.headers.accept && req.headers.accept.indexOf('json') !== -1);
      if (isJson) {
        return res.status(401).json({
          success: false,
          message: 'Authentication required. Please sign in.'
        });
      }
      return res.redirect('/1.html');
    }
    next();
  },

  requireAdmin: (req, res, next) => {
    if (!req.session || !req.session.userId) {
      const isJson = req.xhr || (req.headers.accept && req.headers.accept.indexOf('json') !== -1);
      if (isJson) {
        return res.status(401).json({
          success: false,
          message: 'Authentication required. Please sign in.'
        });
      }
      return res.redirect('/1.html');
    }

    if (req.session.roleName !== 'Admin') {
      const isJson = req.xhr || (req.headers.accept && req.headers.accept.indexOf('json') !== -1);
      if (isJson) {
        return res.status(403).json({
          success: false,
          message: 'Forbidden. Administrator privileges required.'
        });
      }
      return res.redirect('/dashboard.html');
    }
    next();
  }
};
