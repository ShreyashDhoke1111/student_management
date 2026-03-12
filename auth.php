<?php
// ============================================================
//  auth.php — Session Middleware & Role Checking
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Global user session variables
$auth_id    = $_SESSION['user_id'];
$auth_user  = $_SESSION['username'];
$auth_name  = $_SESSION['full_name'];
$auth_role  = $_SESSION['role']; // 'admin' or 'teacher'

/**
 * Check if the logged-in user is an admin.
 * @return bool True if admin, False if teacher.
 */
function is_admin() {
    global $auth_role;
    return $auth_role === 'admin';
}

/**
 * Secures a page. Redirects to index if user is not an admin.
 */
function require_admin() {
    if (!is_admin()) {
        $_SESSION['error'] = 'Access denied. Administrator privileges required.';
        header('Location: index.php');
        exit;
    }
}
?>
