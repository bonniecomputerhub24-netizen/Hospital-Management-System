<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['doctor']);

$user = current_user();
$errors = [];
$appointmentId = $_GET['appointment_id'] ?? 0;

// Fetch appointment and patient details
try {
    $stmt = $pdo->prepare("
        SELECT a.*, p.name as patient_name, p.patient_no, p.dob, p.gender, p.phone
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        WHERE a.id = ? AND a.doctor_id = ? AND a.status = 'confirmed'
    ");
    $stmt->execute([$appointmentId, $user['id']]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        header('Location: index.php');
        exit;
    }
    
    // Check if consultation already exists
    $stmt = $pdo->prepare("SELECT id FROM consultations WHERE appointment_id = ?");
    $stmt->execute([$appointmentId]);
    if ($stmt->fetch()) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $consultDate = date('Y-m-d');
    
    // Get prescription items
    $drugNames = $_POST['drug_name'] ?? [];
    $dosages = $_POST['dosage'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    
    // Validation
    if (empty($diagnosis)) {
        $errors[] = 'Diagnosis is required';
    }
    
    if (empty($drugNames) || count($drugNames) === 0) {
        $errors[] = 'At least one drug must be prescribed';
    } else {
        foreach ($drugNames as $index => $drugName) {
            if (empty(trim($drugName))) {
                $errors[] = 'Drug name is required for all prescription items';
                break;
            }
            if (empty(trim($dosages[$index] ?? ''))) {
                $errors[] = 'Dosage is required for all prescription items';
                break;
            }
            if (empty($quantities[$index]) || $quantities[$index] < 1) {
                $errors[] = 'Valid quantity is required for all prescription items';
                break;
            }
        }
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // 1. Insert consultation
            $stmt = $pdo->prepare("INSERT INTO consultations (appointment_id, patient_id, doctor_id, diagnosis, notes, date) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $appointmentId,
                $appointment['patient_id'],
                $user['id'],
                $diagnosis,
                $notes,
                $consultDate
            ]);
            $consultationId = $pdo->lastInsertId();
            
            // 2. Insert prescription
            $stmt = $pdo->prepare("INSERT INTO prescriptions (consultation_id, patient_id, status) 
                                   VALUES (?, ?, 'pending')");
            $stmt->execute([$consultationId, $appointment['patient_id']]);
            $prescriptionId = $pdo->lastInsertId();
            
            // 3. Insert prescription items
            $stmt = $pdo->prepare("INSERT INTO prescription_items (prescription_id, drug_name, dosage, quantity) 
                                   VALUES (?, ?, ?, ?)");
            foreach ($drugNames as $index => $drugName) {
                $stmt->execute([
                    $prescriptionId,
                    trim($drugName),
                    trim($dosages[$index]),
                    (int)$quantities[$index]
                ]);
            }
            
            // 4. Update appointment status
            $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
            $stmt->execute([$appointmentId]);
            
            // 5. Create billing record
            $stmt = $pdo->prepare("INSERT INTO billing (patient_id, consultation_id, total_amount, paid, status, date) 
                                   VALUES (?, ?, 0, 0, 'unpaid', ?)");
            $stmt->execute([$appointment['patient_id'], $consultationId, $consultDate]);
            
            $pdo->commit();
            
            header("Location: view.php?id=$consultationId");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to save consultation. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write Consultation - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-5xl mx-auto">
                    <div class="mb-6">
                        <h1 class="text-3xl font-bold text-gray-800">Write Consultation</h1>
                        <p class="text-gray-600 mt-2">Document diagnosis and prescription</p>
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
                    
                    <!-- Patient Info Card -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Patient Information</h2>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Patient No</p>
                                <p class="font-medium text-teal-600"><?= htmlspecialchars($appointment['patient_no']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Full Name</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['patient_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Age / Gender</p>
                                <p class="font-medium text-gray-800"><?= $age ?> years / <?= ucfirst($appointment['gender']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Phone</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['phone'] ?: 'N/A') ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="text-sm text-gray-500">Reason for Visit</p>
                            <p class="font-medium text-gray-800"><?= htmlspecialchars($appointment['reason']) ?></p>
                        </div>
                    </div>
                    
                    <!-- Consultation Form -->
                    <form method="POST" action="" id="consultationForm">
                        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Clinical Assessment</h2>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Diagnosis *</label>
                                    <textarea 
                                        name="diagnosis" 
                                        rows="3"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        placeholder="Enter diagnosis..."
                                        required
                                    ><?= htmlspecialchars($_POST['diagnosis'] ?? '') ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Clinical Notes</label>
                                    <textarea 
                                        name="notes" 
                                        rows="4"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        placeholder="Additional notes, observations, recommendations..."
                                    ><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                                    <input 
                                        type="text" 
                                        value="<?= date('F d, Y') ?>"
                                        class="w-full px-4 py-2 bg-gray-100 border border-gray-300 rounded-lg text-gray-700"
                                        readonly
                                    >
                                </div>
                            </div>
                        </div>
                        
                        <!-- Prescription Section -->
                        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                            <div class="flex justify-between items-center mb-4 border-b pb-2">
                                <h2 class="text-xl font-bold text-gray-800">Prescription</h2>
                                <button 
                                    type="button" 
                                    onclick="addDrugRow()"
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition duration-200">
                                    + Add Drug
                                </button>
                            </div>
                            
                            <div id="prescriptionRows">
                                <!-- Drug rows will be added here by JavaScript -->
                            </div>
                        </div>
                        
                        <div class="flex gap-4">
                            <button 
                                type="submit" 
                                class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                Save Consultation & Prescription
                            </button>
                            <a 
                                href="index.php" 
                                class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold transition duration-200">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>
    
    <script>
        let drugRowCount = 0;
        
        function addDrugRow() {
            drugRowCount++;
            const container = document.getElementById('prescriptionRows');
            
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 md:grid-cols-12 gap-4 mb-4 p-4 bg-gray-50 rounded-lg';
            row.id = 'drugRow' + drugRowCount;
            
            row.innerHTML = `
                <div class="md:col-span-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Drug Name *</label>
                    <input 
                        type="text" 
                        name="drug_name[]" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                        placeholder="e.g. Paracetamol"
                        required
                    >
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Dosage *</label>
                    <input 
                        type="text" 
                        name="dosage[]" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                        placeholder="e.g. 500mg"
                        required
                    >
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Quantity *</label>
                    <input 
                        type="number" 
                        name="quantity[]" 
                        min="1"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                        placeholder="10"
                        required
                    >
                </div>
                <div class="md:col-span-3 flex items-end">
                    <button 
                        type="button" 
                        onclick="removeDrugRow(${drugRowCount})"
                        class="w-full bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition duration-200">
                        Remove
                    </button>
                </div>
            `;
            
            container.appendChild(row);
        }
        
        function removeDrugRow(rowId) {
            const row = document.getElementById('drugRow' + rowId);
            if (row) {
                row.remove();
            }
        }
        
        // Add first row on page load
        document.addEventListener('DOMContentLoaded', function() {
            addDrugRow();
        });
        
        // Validate at least one drug row exists
        document.getElementById('consultationForm').addEventListener('submit', function(e) {
            const rows = document.getElementById('prescriptionRows').children.length;
            if (rows === 0) {
                e.preventDefault();
                alert('Please add at least one drug to the prescription.');
                addDrugRow();
            }
        });
    </script>
</body>
</html>
