<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/dbconnect.php";

$email    = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    echo "<script>alert('Please fill in all fields.');window.history.back();</script>";
    exit;
}

// fetch by email (id, name, password_hash, role)
$sql  = "SELECT id, name, email, profile_img, password_hash, role FROM users WHERE email = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    echo "<script>alert('Server error: cannot prepare statement.');window.history.back();</script>";
    exit;
}
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if ($res && $row = mysqli_fetch_assoc($res)) {
    $user_id   = (int)$row['id'];
    $user_name = (string)$row['name'];
    $hash      = (string)$row['password_hash'];
    $role      = strtolower((string)$row['role']);

    if ($hash !== '' && password_verify($password, $hash)) {
        // login ok
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user_id;
        $_SESSION['user_name'] = $user_name;
        $_SESSION['email']      = (string)($row['email'] ?? $email); // email from DB (fallback to input)
        $_SESSION['profile_img'] = (string)($row['profile_img'] ?? '');
        $_SESSION['role']      = in_array($role, ['admin','customer'], true) ? $role : 'customer';
        // also set a unified user payload for UI components
        $_SESSION['user'] = [
            'id'          => $user_id,
            'username'    => $user_name,
            'email'       => $email,
            'profile_img' => (string)($row['profile_img'] ?? ''),
            'role'        => $_SESSION['role'],
        ];

        // redirect by role
        if ($_SESSION['role'] === 'admin') {
            header("Location: /admin/admin_dashboard.php");
        } elseif ($_SESSION['role'] === 'customer'){
            header("Location: /customer/index.php"); // or main.php if you prefer
        }
        exit;
    } else {
        echo "<script>alert('Incorrect password.');window.history.back();</script>";
        exit;
    }
} else {
    echo "<script>alert('User not found.');window.history.back();</script>";
    exit;
}
