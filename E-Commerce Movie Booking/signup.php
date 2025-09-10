<?php
// Handles sign up POST from modal (with optional profile image upload)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/dbconnect.php";

// --- Helper: respond & exit with JS alert/redirect ---
function js_alert_back($msg){
    $m = htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
    echo "<script>alert('{$m}');window.history.back();</script>";
    exit;
}
function js_alert_to($msg, $href){
    $m = htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
    $h = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
    echo "<script>alert('{$m}');window.location.href='{$h}';</script>";
    exit;
}

// Validate inputs
$name     = trim($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');

// Default role for signup
$role = 'customer';   // ENUM('admin','customer')

if ($name === '' || $email === '' || $password === '') {
    js_alert_back('Please fill in all fields.');
}

// Email basic format check
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    js_alert_back('Please enter a valid email address.');
}

// Ensure table has the columns we need (no-op if present)
@mysqli_query($conn, "ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `profile_img` VARCHAR(255) NULL AFTER `email`,
    ADD COLUMN IF NOT EXISTS `password_hash` VARCHAR(255) NULL AFTER `password`;");

// Check if email already exists
$query = "SELECT id FROM users WHERE email = ? LIMIT 1";
$stmt  = mysqli_prepare($conn, $query);
if (!$stmt) js_alert_back('Server error. Please try again.');
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    js_alert_back('Email already registered.');
}
mysqli_stmt_close($stmt);

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// --- Handle optional profile image upload ---
$profile_path = ''; // will store relative path like "image/profiles/uniquename.jpg"
$default_dir  = __DIR__ . "/image/profiles";     // filesystem
$relative_dir = "image/profiles";                // web path stored in DB

if (!is_dir($default_dir)) {
    @mkdir($default_dir, 0775, true);
}

// Process file if provided
if (isset($_FILES['profile_img']) && is_array($_FILES['profile_img']) && $_FILES['profile_img']['error'] !== UPLOAD_ERR_NO_FILE) {
    $err = $_FILES['profile_img']['error'];
    if ($err !== UPLOAD_ERR_OK) {
        js_alert_back('Error uploading image (code ' . (int)$err . ').');
    }

    $tmp  = $_FILES['profile_img']['tmp_name'];
    $size = (int)$_FILES['profile_img']['size'];
    $nameOrig = (string)$_FILES['profile_img']['name'];

    // Limit 5MB
    if ($size > 5 * 1024 * 1024) {
        js_alert_back('Image too large. Max 5 MB.');
    }

    // Validate mime type using finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($allowed[$mime])) {
        js_alert_back('Only JPG, PNG, or WEBP images are allowed.');
    }

    // Generate a safe unique filename
    $ext = $allowed[$mime];
    $slug = preg_replace('~[^a-z0-9]+~i', '-', pathinfo($nameOrig, PATHINFO_FILENAME));
    $slug = trim($slug, '-');
    if ($slug === '') $slug = 'profile';
    $unique = $slug . '-' . bin2hex(random_bytes(6)) . '.' . $ext;

    $dest_fs  = $default_dir . "/" . $unique; // filesystem path
    $dest_rel = $relative_dir . "/" . $unique; // relative URL path

    if (!move_uploaded_file($tmp, $dest_fs)) {
        js_alert_back('Failed to save uploaded image.');
    }

    // Optional: create a lighter copy/permissions
    @chmod($dest_fs, 0644);
    $profile_path = $dest_rel;
}

// Insert new user (with optional profile_img)
if ($profile_path !== '') {
    $query = "INSERT INTO users (name, email, profile_img, password_hash, role) VALUES (?, ?, ?, ?, ?)";
    $stmt  = mysqli_prepare($conn, $query);
    if (!$stmt) js_alert_back('Server error. Please try again.');
    mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $profile_path, $hashed_password, $role);
} else {
    $query = "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)";
    $stmt  = mysqli_prepare($conn, $query);
    if (!$stmt) js_alert_back('Server error. Please try again.');
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashed_password, $role);
}

if (mysqli_stmt_execute($stmt)) {
    // Auto-login after signup (optional). Comment out if you want to force login page instead.
    $user_id = mysqli_insert_id($conn);
    $_SESSION['role'] = 'customer';
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user'] = [
        'id'          => $user_id,
        'username'    => $name ?: $email,
        'email'       => $email,
        'profile_img' => $profile_path, // may be '' (shows default in index)
        'role'        => 'customer',
    ];

    // Go straight to index after signup
    js_alert_to('Signup successful! Welcome 👋', 'customer/index.php');
} else {
    js_alert_back('Signup failed. Please try again.');
}
?>
