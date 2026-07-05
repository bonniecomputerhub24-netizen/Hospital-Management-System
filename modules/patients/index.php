<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin', 'receptionist', 'doctor']);

$user = current_user();
$search = $_GET['search'] ?? '';

// Fetch patients with search filter
try {
    if (!empty($search)) {
        $stmt = $pdo->prepare("SELECT * FROM patients WHERE name LIKE ? OR patient_no LIKE ? ORDER BY created_at DESC");
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->query("SELECT * FROM patients ORDER BY created_at DESC");
    }
    $patients = $stmt->fetchAll();
} catch (PDOException $e) {
    $patients = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-7xl mx-auto">
                    <!-- Header -->
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-3xl font-bold text-gray-800">Patients</h1>
                        <?php if (in_array($user['role'], ['admin', 'receptionist'])): ?>
                        <a href="register.php" 
                           class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                            + Register Patient
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Search Bar -->
                    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                        <form method="GET" action="" class="flex gap-4">
                            <input 
                                type="text" 
                                name="search" 
                                value="<?= htmlspecialchars($search) ?>"
                                placeholder="Search by name or patient number..."
                                class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                            >
                            <button 
                                type="submit" 
                                class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Search
                            </button>
                            <?php if (!empty($search)): ?>
                            <a 
                                href="index.php" 
                                class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Clear
                            </a>
                            <?php endif; ?>
                        </form>
                    </div>
                    
                    <!-- Patients Table -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Patient No
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Name
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Gender
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Phone
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date Registered
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($patients as $patient): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm font-medium text-teal-600">
                                            <?= htmlspecialchars($patient['patient_no']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($patient['name']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-gray-500">
                                            <?= ucfirst($patient['gender']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-gray-500">
                                            <?= htmlspecialchars($patient['phone'] ?: 'N/A') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-gray-500">
                                            <?= date('M d, Y', strtotime($patient['created_at'])) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="view.php?id=<?= $patient['id'] ?>" 
                                           class="text-teal-600 hover:text-teal-900 mr-4">View</a>
                                        <?php if (in_array($user['role'], ['admin', 'receptionist'])): ?>
                                        <a href="edit.php?id=<?= $patient['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-900">Edit</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($patients)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                        <?= !empty($search) ? 'No patients found matching your search.' : 'No patients registered yet.' ?>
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
