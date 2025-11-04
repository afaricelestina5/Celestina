<?php
// KsTU ICT Directorate - Configuration
date_default_timezone_set('Africa/Accra');

// Database credentials - update for your environment
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // change in production
define('DB_PASS', '');          // set strong password in production
define('DB_NAME', 'ict_requests_db');

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
$ALLOWED_EXTENSIONS = ['pdf','doc','docx','png','jpg','jpeg'];

// Email notification (optional)
$ENABLE_EMAIL = false;          // set to true to enable email notification
$NOTIFY_EMAIL = 'ict@kstu.edu.gh';

function db() {
  static $conn;
  if ($conn === null) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
      die('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
  }
  return $conn;
}

function e($str){ return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }
?>