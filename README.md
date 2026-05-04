# Smart Attendance System - Full Package (Updated)
This package contains a working skeleton of the Smart Attendance System with:
- PHP (WAMP/XAMPP) backend
- MySQL schema
- Excel upload helpers (PhpSpreadsheet)
- QR generation (Endroid QR Code)
- Browser QR scanner (jsQR) + selfie + GPS capture
- Python verifier (DeepFace + OpenCV + geopy) called via shell_exec


**How to use**
1. Place the `smart_attendance` folder into your `www` or `htdocs` directory.
2. Import `database/smart_attendance.sql` into MySQL.
3. Run `composer install` in project root to install PHP libs (if available).
4. Install Python requirements: `pip install -r python/requirements.txt`

