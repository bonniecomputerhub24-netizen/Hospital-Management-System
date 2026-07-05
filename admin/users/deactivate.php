<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin']);

$currentUser = current_user();
$userId = $_GET['id'] ?? 0;

// Prevent deactivating own account
if ($userId == $currentUser['id']) {
    header('Location: index.php');
    exit;
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    
    if ($stmt->fetch()) {
        // Deactivate user
        $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$userId]);
    }
    
    header('Location: index.php?success=1');
    exit;
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}
