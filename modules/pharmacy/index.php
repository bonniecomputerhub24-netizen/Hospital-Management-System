<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['pharmacist']);

$user = current_user();
$statusFilter = $_GET['status'] ?? 'pending';
$success = isset($_GET['success']) && $_GET['success'] == 1;

// Build query based on status filter
$sql = "SELECT pr.*, 
               p.name as patient_name, p.patient_no,
               c.date as consultation_date,
               u.name as doctor_name,
               (SELECT COUNT(*) FROM prescription_items WHERE prescription_id = pr.id) as items_count
        FROM prescriptions pr
        JOIN patients p ON pr.patient_id = p.id
        JOIN consultations c ON pr.consultation_id = c.id
        JOIN users u ON c.doctor_id = u.id
        WHERE 1=1";

$params = [];

if ($statusFilter !== 'all') {
    $sql .= " AND pr.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY pr.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll();
} catch (PDOException $e) {
    $prescriptions = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-7xl mx-auto">
                    <div class="mb-6">
                        <h1 class="text-3xl font-bold text-gray-800">Pharmacy — Prescriptions</h1>
                        <p class="text-gray-600 mt-2">Manage and dispense prescriptions</p>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                            Prescription dispensed successfully!
                        </div>
                    <?php endif; ?>
                    
                    <!-- Status Tabs -->
                    <div class="bg-white rounded-lg shadow-md mb-6">
                        <div class="border-b border-gray-200">
                            <nav class="flex -mb-px">
                                <a href="?status=pending" 
                                   class="px-6 py-4 text-sm font-medium border-b-2 <?= $statusFilter === 'pending' ? 'text-teal-600 border-teal-600' : 'text-gray-500 border-transparent hover:text-gray-700 hover:border-gray-300' ?>">
                                    Pending
                                </a>
                                <a href="?status=dispensed" 
                                   class="px-6 py-4 text-sm font-medium border-b-2 <?= $statusFilter === 'dispensed' ? 'text-teal-600 border-teal-600' : 'text-gray-500 border-transparent hover:text-gray-700 hover:border-gray-300' ?>">
                                    Dispensed
                                </a>
                                <a href="?status=all" 
                                   class="px-6 py-4 text-sm font-medium border-b-2 <?= $statusFilter === 'all' ? 'text-teal-600 border-teal-600' : 'text-gray-500 border-transparent hover:text-gray-700 hover:border-gray-300' ?>">
                                    All
                                </a>
                            </nav>
                        </div>
                    </div>
                    
                    <!-- Prescriptions Table -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Items</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($prescriptions as $pr): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($pr['patient_name']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-teal-600 font-medium">
                                            <?= htmlspecialchars($pr['patient_no']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        Dr. <?= htmlspecialchars($pr['doctor_name']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('M d, Y', strtotime($pr['consultation_date'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= $pr['items_count'] ?> item(s)
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColors = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'dispensed' => 'bg-green-100 text-green-800'
                                        ];
                                        $statusClass = $statusColors[$pr['status']] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusClass ?>">
                                            <?= ucfirst($pr['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="dispense.php?id=<?= $pr['id'] ?>" 
                                           class="text-teal-600 hover:text-teal-900">
                                            <?= $pr['status'] === 'pending' ? 'View & Dispense' : 'View Details' ?>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($prescriptions)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                        No prescriptions found.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
