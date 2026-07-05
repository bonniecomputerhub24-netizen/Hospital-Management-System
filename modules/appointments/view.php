<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin', 'receptionist', 'doctor']);

$user = current_user();
$aptId = $_GET['id'] ?? 0;

// Fetch appointment with patient and doctor details
try {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               p.name as patient_name, p.patient_no, p.dob, p.gender, p.phone, p.address,
               u.name as doctor_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON a.doctor_id = u.id
        WHERE a.id = ?
    ");
    $stmt->execute([$aptId]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        header('Location: index.php');
        exit;
    }
    
    // Doctors can only view their own appointments
    if ($user['role'] === 'doctor' && $appointment['doctor_id'] != $user['id']) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

// Calculate patient age
$dob = new DateTime($appointment['dob']);
$today = new DateTime();
$age = $dob->diff($today)->y;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Details - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-5xl mx-auto">
                    <!-- Header -->
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Appointment Details</h1>
                            <p class="text-gray-600 mt-1">
                                Appointment Date: <span class="font-semibold"><?= date('M d, Y', strtotime($appointment['date'])) ?></span>
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <?php if (in_array($user['role'], ['admin', 'receptionist'])): ?>
                                <a href="edit.php?id=<?= $aptId ?>" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Edit Appointment
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($user['role'] === 'doctor' && $appointment['status'] === 'confirmed'): ?>
                                <a href="/hms/modules/consultations/add.php?appointment_id=<?= $aptId ?>" 
                                   class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Start Consultation
                                </a>
                            <?php endif; ?>
                            
                            <a href="index.php" 
                               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Back to List
                            </a>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Patient Card -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Patient Information</h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-500">Patient Number</p>
                                    <p class="font-medium text-teal-600"><?= htmlspecialchars($appointment['patient_no']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Full Name</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['patient_name']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Age / Gender</p>
                                    <p class="font-medium text-gray-800">
                                        <?= $age ?> years / <?= ucfirst($appointment['gender']) ?>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Phone Number</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['phone'] ?: 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Address</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['address'] ?: 'N/A') ?></p>
                                </div>
                                <div class="pt-3">
                                    <a href="/hms/modules/patients/view.php?id=<?= $appointment['patient_id'] ?>" 
                                       class="text-teal-600 hover:text-teal-800 text-sm font-medium">
                                        View Full Patient Profile →
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Appointment Card -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Appointment Details</h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-500">Doctor</p>
                                    <p class="font-medium text-gray-800">Dr. <?= htmlspecialchars($appointment['doctor_name']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Date</p>
                                    <p class="font-medium text-gray-800"><?= date('l, F d, Y', strtotime($appointment['date'])) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Time</p>
                                    <p class="font-medium text-gray-800"><?= date('h:i A', strtotime($appointment['time'])) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Status</p>
                                    <?php
                                    $statusColors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'confirmed' => 'bg-blue-100 text-blue-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800'
                                    ];
                                    $statusClass = $statusColors[$appointment['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="inline-block px-3 py-1 text-sm font-semibold rounded-full <?= $statusClass ?>">
                                        <?= ucfirst($appointment['status']) ?>
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Reason for Visit</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['reason']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Created At</p>
                                    <p class="font-medium text-gray-800">
                                        <?= date('M d, Y h:i A', strtotime($appointment['created_at'])) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <?php if (in_array($user['role'], ['admin', 'receptionist']) || $user['role'] === 'doctor'): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 mt-6">
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
                        <div class="flex flex-wrap gap-3">
                            <?php if ($appointment['status'] === 'pending' && in_array($user['role'], ['admin', 'receptionist'])): ?>
                                <a href="update_status.php?id=<?= $aptId ?>&status=confirmed" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition duration-200"
                                   onclick="return confirm('Confirm this appointment?')">
                                    Confirm Appointment
                                </a>
                            <?php endif; ?>
                            
                            <?php if (in_array($appointment['status'], ['pending', 'confirmed']) && in_array($user['role'], ['admin', 'receptionist'])): ?>
                                <a href="update_status.php?id=<?= $aptId ?>&status=cancelled" 
                                   class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition duration-200"
                                   onclick="return confirm('Cancel this appointment?')">
                                    Cancel Appointment
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($appointment['status'] === 'confirmed' && $user['role'] === 'doctor'): ?>
                                <a href="update_status.php?id=<?= $aptId ?>&status=completed" 
                                   class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition duration-200"
                                   onclick="return confirm('Mark this appointment as completed?')">
                                    Mark as Completed
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
