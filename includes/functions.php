<?php
// General Helper Functions

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Redirect helper
function redirect($url) {
    header("Location: $url");
    exit;
}

// Format currency
function format_kes($amount) {
    return 'KES ' . number_format($amount, 2);
}

// Generate CSRF token
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verify_csrf() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        return false;
    }
    
    return true;
}

// Generate unique patient number
function generatePatientNo($pdo) {
    $prefix = 'PAT';
    $year = date('Y');
    
    // Get last patient number for current year
    $stmt = $pdo->prepare("SELECT patient_no FROM patients WHERE patient_no LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . $year . '%']);
    $lastPatient = $stmt->fetch();
    
    if ($lastPatient) {
        $lastNumber = intval(substr($lastPatient['patient_no'], -4));
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }
    
    return $prefix . $year . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
}

// Format date
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

// Format currency
function formatCurrency($amount) {
    return 'KES ' . number_format($amount, 2);
}

// Get user role badge color
function getRoleBadgeClass($role) {
    $badges = [
        'admin' => 'danger',
        'doctor' => 'primary',
        'receptionist' => 'info',
        'pharmacist' => 'success',
        'cashier' => 'warning'
    ];
    
    return $badges[$role] ?? 'secondary';
}

// Get status badge color
function getStatusBadgeClass($status) {
    $badges = [
        'active' => 'success',
        'inactive' => 'secondary',
        'pending' => 'warning',
        'confirmed' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
        'paid' => 'success',
        'unpaid' => 'danger',
        'partial' => 'warning',
        'dispensed' => 'success'
    ];
    
    return $badges[$status] ?? 'secondary';
}

// Redirect with message
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header('Location: ' . $url);
    exit;
}

// Display flash message
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($message);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

// Calculate age from date of birth
function calculateAge($dob) {
    $birthDate = new DateTime($dob);
    $today = new DateTime('today');
    $age = $birthDate->diff($today)->y;
    return $age;
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
