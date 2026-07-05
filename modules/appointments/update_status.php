<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin', 'receptionist', 'doctor']);

$user = current_user();
$aptId = $_GET['id'] ?? $_POST['id'] ?? 0;
$newStatus = $_GET['status'] ?? $_POST['status'] ?? '';

// Validate status
$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($newStatus, $allowedStatuses)) {
    header('Location: index.php');
    exit;
}

try {
    // Fetch appointment to check permissions
    $stmt = $pdo->prepare("SELECT doctor_id, status FROM appointments WHERE id = ?");
    $stmt->execute([$aptId]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        header('Location: index.php');
        exit;
    }
    
    // Doctors can only update their own appointments
    if ($user['role'] === 'doctor' && $appointment['doctor_id'] != $user['id']) {
        header('Location: index.php');
        exit;
    }
    
    // Update status
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $aptId]);
    
    header("Location: view.php?id=$aptId");
    exit;
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}
