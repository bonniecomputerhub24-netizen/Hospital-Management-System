<?php
// Authentication Module
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in, redirect to login if not
function require_login() {
    if (!isset($_SESSION['user'])) {
        header('Location: /hms/modules/auth/login.php');
        exit;
    }
}

// Check if user has required role, redirect to unauthorized page if not
function require_role($roles) {
    require_login();
    
    // Convert single role to array for consistency
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    // Check if user's role is in the allowed roles array
    if (!in_array($_SESSION['user']['role'], $roles)) {
        header('Location: /hms/modules/auth/unauthorized.php');
        exit;
    }
}

// Get current logged-in user
function current_user() {
    return $_SESSION['user'] ?? null;
}
