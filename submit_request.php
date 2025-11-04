<?php
require_once __DIR__ . '/config.php';

// Basic honeypot block
if (!empty($_POST['website'])) {
  header('Location: thankyou.html');
  exit;
}

// Validate required fields
$required = ['fullname','phone','email','office','requestType','request','serviceTime'];
foreach ($required as $field) {
  if (empty($_POST[$field])) {
    http_response_code(400);
    echo 'Missing required field: ' . e($field);
    exit;
  }
}

// Sanitize inputs
$fullname    = trim($_POST['fullname']);
$phone       = trim($_POST['phone']);
$email       = trim($_POST['email']);
$office      = trim($_POST['office']);
$requestType = trim($_POST['requestType']);
$request     = trim($_POST['request']);
$serviceTime = trim($_POST['serviceTime']);
$priority    = isset($_POST['priority']) ? trim($_POST['priority']) : 'Normal';

// File upload handling
$attachment_path = null;
if (isset($_FILES['attachments']) && $_FILES['attachments']['error'] !== UPLOAD_ERR_NO_FILE) {
  $file = $_FILES['attachments'];

  if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo 'File upload error.';
    exit;
  }

  if ($file['size'] > MAX_FILE_SIZE) {
    http_response_code(400);
    echo 'File too large. Max 5 MB.';
    exit;
  }

  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  global $ALLOWED_EXTENSIONS;
  if (!in_array($ext, $ALLOWED_EXTENSIONS, true)) {
    http_response_code(400);
    echo 'Invalid file type.';
    exit;
  }

  if (!is_dir(UPLOAD_DIR)) { mkdir(UPLOAD_DIR, 0755, true); }

  $safeName = preg_replace('/[^A-Za-z0-9._-]/','_', basename($file['name']));
  $newName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . $safeName;
  $dest = UPLOAD_DIR . $newName;

  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    http_response_code(500);
    echo 'Failed to store upload.';
    exit;
  }
  $attachment_path = 'uploads/' . $newName;
}

// Insert into DB
$stmt = db()->prepare("INSERT INTO requests (fullname, phone, email, office, request_type, request_text, attachment, service_time, priority, status) VALUES (?,?,?,?,?,?,?,?,?,?)");
$status = 'Pending';
$stmt->bind_param('ssssssssss', $fullname, $phone, $email, $office, $requestType, $request, $attachment_path, $serviceTime, $priority, $status);

if (!$stmt->execute()) {
  http_response_code(500);
  echo 'Database error: ' . e($stmt->error);
  exit;
}
$stmt->close();

// Optional email
if ($ENABLE_EMAIL && filter_var($NOTIFY_EMAIL, FILTER_VALIDATE_EMAIL)) {
  $subject = 'New ICT Request from ' . $fullname;
  $body = "A new request has been submitted:\n\n"
        . "Name: $fullname\nPhone: $phone\nEmail: $email\nOffice: $office\n"
        . "Type: $requestType\nPriority: $priority\nPreferred time: $serviceTime\n\n"
        . "Request:\n$request\n";
  @mail($NOTIFY_EMAIL, $subject, $body, "From: noreply@kstu.edu.gh");
}

// Redirect to thank you page
header('Location: thankyou.html');
exit;
?>