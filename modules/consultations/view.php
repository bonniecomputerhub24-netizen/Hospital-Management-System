<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['doctor', 'pharmacist', 'admin']);

$user = current_user();
$consultationId = $_GET['id'] ?? 0;

// Fetch consultation details
try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               p.name as patient_name, p.patient_no, p.dob, p.gender, p.phone,
               u.name as doctor_name,
               pr.id as prescription_id, pr.status as prescription_status
        FROM consultations c
        JOIN patients p ON c.patient_id = p.id
        JOIN users u ON c.doctor_id = u.id
        LEFT JOIN prescriptions pr ON pr.consultation_id = c.id
        WHERE c.id = ?
    ");
    $stmt->execute([$consultationId]);
    $consultation = $stmt->fetch();
    
    if (!$consultation) {
        header('Location: index.php');
        exit;
    }
    
    // Doctors can only view their own consultations
    if ($user['role'] === 'doctor' && $consultation['doctor_id'] != $user['id']) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

// Calculate patient age
$dob = new DateTime($consultation['dob']);
$today = new DateTime();
$age = $dob->diff($today)->y;

// Fetch prescription items
try {
    $stmt = $pdo->prepare("SELECT * FROM prescription_items WHERE prescription_id = ?");
    $stmt->execute([$consultation['prescription_id']]);
    $prescriptionItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $prescriptionItems = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation Details - HMS</title>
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
                            <h1 class="text-3xl font-bold text-gray-800">Consultation Details</h1>
                            <p class="text-gray-600 mt-1">
                                Date: <span class="font-semibold"><?= date('M d, Y', strtotime($consultation['date'])) ?></span>
                            </p>
                        </div>
                        <a href="index.php" 
                           class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                            Back to Queue
                        </a>
                    </div>
                    
                    <!-- Patient Info Card -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Patient Information</h2>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Patient No</p>
                                <p class="font-medium text-teal-600"><?= htmlspecialchars($consultation['patient_no']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Full Name</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($consultation['patient_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Age / Gender</p>
                                <p class="font-medium text-gray-800"><?= $age ?> years / <?= ucfirst($consultation['gender']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Phone</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($consultation['phone'] ?: 'N/A') ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Consultation Details -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Clinical Assessment</h2>
                        <div class="space-y-4">
                            <div>
                                <p class="text-sm text-gray-500">Prescribing Doctor</p>
                                <p class="font-medium text-gray-800">Dr. <?= htmlspecialchars($consultation['doctor_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Diagnosis</p>
                                <p class="font-medium text-gray-800"><?= nl2br(htmlspecialchars($consultation['diagnosis'])) ?></p>
                            </div>
                            <?php if (!empty($consultation['notes'])): ?>
                            <div>
                                <p class="text-sm text-gray-500">Clinical Notes</p>
                                <p class="font-medium text-gray-800"><?= nl2br(htmlspecialchars($consultation['notes'])) ?></p>
                            </div>
                            <?php endif; ?>
                            <div>
                                <p class="text-sm text-gray-500">Consultation Date</p>
                                <p class="font-medium text-gray-800"><?= date('l, F d, Y', strtotime($consultation['date'])) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Prescription -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex justify-between items-center mb-4 border-b pb-2">
                            <h2 class="text-xl font-bold text-gray-800">Prescription</h2>
                            <?php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'dispensed' => 'bg-green-100 text-green-800'
                            ];
                            $statusClass = $statusColors[$consultation['prescription_status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-4 py-1 inline-flex text-sm font-semibold rounded-full <?= $statusClass ?>">
                                <?= ucfirst($consultation['prescription_status']) ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($prescriptionItems)): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Drug</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosage</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($prescriptionItems as $index => $item): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= $index + 1 ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($item['drug_name']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= htmlspecialchars($item['dosage']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= htmlspecialchars($item['quantity']) ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-gray-500 text-center py-4">No prescription items found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
