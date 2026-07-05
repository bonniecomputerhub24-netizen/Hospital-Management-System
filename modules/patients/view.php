<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin', 'receptionist', 'doctor']);

$user = current_user();
$patientId = $_GET['id'] ?? 0;
$success = isset($_GET['success']) && $_GET['success'] == 1;

// Fetch patient
try {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

// Calculate age
$dob = new DateTime($patient['dob']);
$today = new DateTime();
$age = $dob->diff($today)->y;

// Fetch appointments
try {
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as doctor_name 
        FROM appointments a 
        LEFT JOIN users u ON a.doctor_id = u.id 
        WHERE a.patient_id = ? 
        ORDER BY a.date DESC, a.time DESC
    ");
    $stmt->execute([$patientId]);
    $appointments = $stmt->fetchAll();
} catch (PDOException $e) {
    $appointments = [];
}

// Fetch billing
try {
    $stmt = $pdo->prepare("SELECT * FROM billing WHERE patient_id = ? ORDER BY date DESC");
    $stmt->execute([$patientId]);
    $billings = $stmt->fetchAll();
} catch (PDOException $e) {
    $billings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Profile - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-7xl mx-auto">
                    <?php if ($success): ?>
                        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                            Patient registered successfully!
                        </div>
                    <?php endif; ?>
                    
                    <!-- Header -->
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800"><?= htmlspecialchars($patient['name']) ?></h1>
                            <p class="text-gray-600 mt-1">
                                Patient No: <span class="font-semibold text-teal-600"><?= htmlspecialchars($patient['patient_no']) ?></span>
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <?php if (in_array($user['role'], ['admin', 'receptionist'])): ?>
                            <a href="edit.php?id=<?= $patientId ?>" 
                               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Edit Patient
                            </a>
                            <a href="/hms/modules/appointments/add.php?patient_id=<?= $patientId ?>" 
                               class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Book Appointment
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Patient Details Card -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                        <!-- Personal Info -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Personal Information</h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-500">Full Name</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($patient['name']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Date of Birth</p>
                                    <p class="font-medium text-gray-800">
                                        <?= date('M d, Y', strtotime($patient['dob'])) ?> 
                                        <span class="text-gray-500">(<?= $age ?> years)</span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Gender</p>
                                    <p class="font-medium text-gray-800"><?= ucfirst($patient['gender']) ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Contact Info -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Contact Information</h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-500">Phone Number</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($patient['phone'] ?: 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Address</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($patient['address'] ?: 'N/A') ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Next of Kin -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Next of Kin</h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-500">Name</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($patient['kin_name'] ?: 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Phone Number</p>
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($patient['kin_phone'] ?: 'N/A') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tabs -->
                    <div class="bg-white rounded-lg shadow-md">
                        <div class="border-b border-gray-200">
                            <nav class="flex -mb-px">
                                <button 
                                    onclick="showTab('appointments')" 
                                    id="appointments-tab"
                                    class="tab-button px-6 py-4 text-sm font-medium text-teal-600 border-b-2 border-teal-600">
                                    Appointment History
                                </button>
                                <button 
                                    onclick="showTab('billing')" 
                                    id="billing-tab"
                                    class="tab-button px-6 py-4 text-sm font-medium text-gray-500 border-b-2 border-transparent hover:text-gray-700 hover:border-gray-300">
                                    Billing History
                                </button>
                            </nav>
                        </div>
                        
                        <!-- Appointments Tab Content -->
                        <div id="appointments-content" class="tab-content p-6">
                            <?php if (empty($appointments)): ?>
                                <p class="text-gray-500 text-center py-8">No appointments found.</p>
                            <?php else: ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($appointments as $apt): ?>
                                            <tr>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                    <?= date('M d, Y', strtotime($apt['date'])) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <?= date('h:i A', strtotime($apt['time'])) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                    <?= htmlspecialchars($apt['doctor_name']) ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-500">
                                                    <?= htmlspecialchars(substr($apt['reason'], 0, 50)) ?><?= strlen($apt['reason']) > 50 ? '...' : '' ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <?php
                                                    $statusColors = [
                                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                                        'confirmed' => 'bg-blue-100 text-blue-800',
                                                        'completed' => 'bg-green-100 text-green-800',
                                                        'cancelled' => 'bg-red-100 text-red-800'
                                                    ];
                                                    $statusClass = $statusColors[$apt['status']] ?? 'bg-gray-100 text-gray-800';
                                                    ?>
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusClass ?>">
                                                        <?= ucfirst($apt['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Billing Tab Content -->
                        <div id="billing-content" class="tab-content p-6 hidden">
                            <?php if (empty($billings)): ?>
                                <p class="text-gray-500 text-center py-8">No billing records found.</p>
                            <?php else: ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Paid</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Mode</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($billings as $bill): ?>
                                            <tr>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                    <?= date('M d, Y', strtotime($bill['date'])) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                    KES <?= number_format($bill['total_amount'], 2) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600">
                                                    KES <?= number_format($bill['paid'], 2) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">
                                                    KES <?= number_format($bill['total_amount'] - $bill['paid'], 2) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <?= ucfirst($bill['payment_mode']) ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <?php
                                                    $statusColors = [
                                                        'unpaid' => 'bg-red-100 text-red-800',
                                                        'partial' => 'bg-yellow-100 text-yellow-800',
                                                        'paid' => 'bg-green-100 text-green-800'
                                                    ];
                                                    $statusClass = $statusColors[$bill['status']] ?? 'bg-gray-100 text-gray-800';
                                                    ?>
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusClass ?>">
                                                        <?= ucfirst($bill['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active styling from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('text-teal-600', 'border-teal-600');
                button.classList.add('text-gray-500', 'border-transparent');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-content').classList.remove('hidden');
            
            // Add active styling to selected tab
            const activeTab = document.getElementById(tabName + '-tab');
            activeTab.classList.remove('text-gray-500', 'border-transparent');
            activeTab.classList.add('text-teal-600', 'border-teal-600');
        }
    </script>
</body>
</html>
