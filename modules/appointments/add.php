<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin', 'receptionist']);

$user = current_user();
$errors = [];
$formData = [];
$preSelectedPatient = null;

// Check if patient_id is passed
if (isset($_GET['patient_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$_GET['patient_id']]);
        $preSelectedPatient = $stmt->fetch();
    } catch (PDOException $e) {
        // Ignore error
    }
}

// Get all doctors
try {
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'doctor' AND status = 'active' ORDER BY name");
    $doctors = $stmt->fetchAll();
} catch (PDOException $e) {
    $doctors = [];
}

// Get all patients
try {
    $stmt = $pdo->query("SELECT id, patient_no, name FROM patients ORDER BY name");
    $patients = $stmt->fetchAll();
} catch (PDOException $e) {
    $patients = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'patient_id' => $_POST['patient_id'] ?? '',
        'doctor_id' => $_POST['doctor_id'] ?? '',
        'date' => $_POST['date'] ?? '',
        'time' => $_POST['time'] ?? '',
        'reason' => trim($_POST['reason'] ?? '')
    ];
    
    // Validation
    if (empty($formData['patient_id'])) {
        $errors[] = 'Patient is required';
    }
    
    if (empty($formData['doctor_id'])) {
        $errors[] = 'Doctor is required';
    }
    
    if (empty($formData['date'])) {
        $errors[] = 'Date is required';
    }
    
    if (empty($formData['time'])) {
        $errors[] = 'Time is required';
    }
    
    if (empty($formData['reason'])) {
        $errors[] = 'Reason is required';
    }
    
    // Insert if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, date, time, reason, status) 
                                   VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([
                $formData['patient_id'],
                $formData['doctor_id'],
                $formData['date'],
                $formData['time'],
                $formData['reason']
            ]);
            
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Failed to book appointment. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-3xl mx-auto">
                    <div class="mb-6">
                        <h1 class="text-3xl font-bold text-gray-800">Book Appointment</h1>
                        <p class="text-gray-600 mt-2">Schedule a new appointment</p>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                            <ul class="list-disc list-inside">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <form method="POST" action="">
                            <div class="grid grid-cols-1 gap-6">
                                <!-- Patient Selection -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Patient *</label>
                                    <select 
                                        name="patient_id" 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                        <?= $preSelectedPatient ? 'disabled' : '' ?>
                                    >
                                        <option value="">Select Patient</option>
                                        <?php foreach ($patients as $patient): ?>
                                            <option value="<?= $patient['id'] ?>" 
                                                <?= ($preSelectedPatient && $preSelectedPatient['id'] == $patient['id']) || 
                                                    ($formData['patient_id'] ?? '') == $patient['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($patient['patient_no']) ?> - <?= htmlspecialchars($patient['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($preSelectedPatient): ?>
                                        <input type="hidden" name="patient_id" value="<?= $preSelectedPatient['id'] ?>">
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Doctor Selection -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Doctor *</label>
                                    <select 
                                        name="doctor_id" 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    >
                                        <option value="">Select Doctor</option>
                                        <?php foreach ($doctors as $doctor): ?>
                                            <option value="<?= $doctor['id'] ?>" 
                                                <?= ($formData['doctor_id'] ?? '') == $doctor['id'] ? 'selected' : '' ?>>
                                                Dr. <?= htmlspecialchars($doctor['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Date -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Date *</label>
                                    <input 
                                        type="text" 
                                        name="date" 
                                        id="datepicker"
                                        value="<?= htmlspecialchars($formData['date'] ?? '') ?>"
                                        placeholder="Select date"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                        readonly
                                    >
                                </div>
                                
                                <!-- Time -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Time *</label>
                                    <input 
                                        type="time" 
                                        name="time" 
                                        value="<?= htmlspecialchars($formData['time'] ?? '') ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    >
                                </div>
                                
                                <!-- Reason -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Visit *</label>
                                    <textarea 
                                        name="reason" 
                                        rows="4"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    ><?= htmlspecialchars($formData['reason'] ?? '') ?></textarea>
                                </div>
                            </div>
                            
                            <div class="flex gap-4 mt-6">
                                <button 
                                    type="submit" 
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Book Appointment
                                </button>
                                <a 
                                    href="index.php" 
                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        flatpickr("#datepicker", {
            dateFormat: "Y-m-d",
            minDate: "today",
            allowInput: false
        });
    </script>
</body>
</html>
