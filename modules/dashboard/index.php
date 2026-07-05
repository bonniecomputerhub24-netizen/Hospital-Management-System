<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
$user = current_user();
$role = $user['role'];

// Determine greeting based on time
$hour = date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

// ==================== ADMIN STATISTICS ====================
if ($role === 'admin') {
    // Total Patients
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM patients");
    $totalPatients = $stmt->fetch()['count'];
    
    // Total Staff
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $totalStaff = $stmt->fetch()['count'];
    
    // Today's Appointments
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments WHERE date = CURDATE()");
    $todayAppointments = $stmt->fetch()['count'];
    
    // Total Revenue this month
    $stmt = $pdo->query("SELECT SUM(paid) as total FROM billing WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())");
    $monthRevenue = $stmt->fetch()['total'] ?? 0;
    
    // Recent Appointments
    $stmt = $pdo->query("
        SELECT a.*, p.name as patient_name, u.name as doctor_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON a.doctor_id = u.id
        ORDER BY a.date DESC, a.time DESC
        LIMIT 10
    ");
    $recentAppointments = $stmt->fetchAll();
}

// ==================== RECEPTIONIST STATISTICS ====================
if ($role === 'receptionist') {
    // Today's Appointments count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments WHERE date = CURDATE()");
    $todayAppointments = $stmt->fetch()['count'];
    
    // Pending Appointments
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'");
    $pendingAppointments = $stmt->fetch()['count'];
    
    // Total Patients
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM patients");
    $totalPatients = $stmt->fetch()['count'];
    
    // Today's Appointments List
    $stmt = $pdo->query("
        SELECT a.*, p.name as patient_name, u.name as doctor_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON a.doctor_id = u.id
        WHERE a.date = CURDATE()
        ORDER BY a.time ASC
    ");
    $todayAppointmentsList = $stmt->fetchAll();
}

// ==================== DOCTOR STATISTICS ====================
if ($role === 'doctor') {
    // My Appointments Today
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = ? AND date = CURDATE()");
    $stmt->execute([$user['id']]);
    $myAppointmentsToday = $stmt->fetch()['count'];
    
    // Completed Today
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = ? AND date = CURDATE() AND status = 'completed'");
    $stmt->execute([$user['id']]);
    $completedToday = $stmt->fetch()['count'];
    
    // Pending Consultations
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = ? AND status = 'confirmed'");
    $stmt->execute([$user['id']]);
    $pendingConsultations = $stmt->fetch()['count'];
    
    // My Queue
    $stmt = $pdo->prepare("
        SELECT a.*, p.name as patient_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        WHERE a.doctor_id = ? AND a.date = CURDATE() AND a.status IN ('confirmed', 'completed')
        ORDER BY a.time ASC
    ");
    $stmt->execute([$user['id']]);
    $myQueue = $stmt->fetchAll();
}

// ==================== PHARMACIST STATISTICS ====================
if ($role === 'pharmacist') {
    // Pending Prescriptions
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'pending'");
    $pendingPrescriptions = $stmt->fetch()['count'];
    
    // Dispensed Today
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'dispensed' AND DATE(created_at) = CURDATE()");
    $dispensedToday = $stmt->fetch()['count'];
    
    // Low Stock Drugs
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM drugs WHERE stock_qty < 10");
    $lowStockDrugs = $stmt->fetch()['count'];
    
    // Pending Prescriptions List
    $stmt = $pdo->query("
        SELECT pr.*, 
               p.name as patient_name,
               u.name as doctor_name,
               c.date as consultation_date,
               (SELECT COUNT(*) FROM prescription_items WHERE prescription_id = pr.id) as items_count
        FROM prescriptions pr
        JOIN patients p ON pr.patient_id = p.id
        JOIN consultations c ON pr.consultation_id = c.id
        JOIN users u ON c.doctor_id = u.id
        WHERE pr.status = 'pending'
        ORDER BY pr.created_at DESC
        LIMIT 10
    ");
    $pendingPrescriptionsList = $stmt->fetchAll();
}

// ==================== CASHIER STATISTICS ====================
if ($role === 'cashier') {
    // Unpaid Bills
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM billing WHERE status IN ('unpaid', 'partial')");
    $unpaidBills = $stmt->fetch()['count'];
    
    // Total Collected Today
    $stmt = $pdo->query("SELECT SUM(paid) as total FROM billing WHERE DATE(date) = CURDATE()");
    $collectedToday = $stmt->fetch()['total'] ?? 0;
    
    // Partial Payments
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM billing WHERE status = 'partial'");
    $partialPayments = $stmt->fetch()['count'];
    
    // Unpaid Bills List
    $stmt = $pdo->query("
        SELECT b.*, p.name as patient_name, p.patient_no
        FROM billing b
        JOIN patients p ON b.patient_id = p.id
        WHERE b.status IN ('unpaid', 'partial')
        ORDER BY b.date DESC
        LIMIT 10
    ");
    $unpaidBillsList = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-teal-600 text-white flex-shrink-0">
            <div class="p-6">
                <div class="text-2xl font-bold">🏥 HMS</div>
                <p class="text-teal-100 text-sm mt-1"><?= ucfirst($role) ?> Portal</p>
            </div>
            
            <nav class="mt-6">
                <a href="/hms/modules/dashboard/index.php" 
                   class="flex items-center px-6 py-3 bg-teal-700 text-white">
                    <span>📊 Dashboard</span>
                </a>
                
                <?php if (in_array($role, ['admin', 'receptionist', 'doctor'])): ?>
                <a href="/hms/modules/patients/index.php" 
                   class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
                    <span>🤒 Patients</span>
                </a>
                <?php endif; ?>
                
                <?php if (in_array($role, ['admin', 'receptionist', 'doctor'])): ?>
                <a href="/hms/modules/appointments/index.php" 
                   class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
                    <span>📅 Appointments</span>
                </a>
                <?php endif; ?>
                
                <?php if (in_array($role, ['admin', 'doctor'])): ?>
                <a href="/hms/modules/consultations/index.php" 
                   class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
                    <span>💊 Consultations</span>
                </a>
                <?php endif; ?>
                
                <?php if (in_array($role, ['admin', 'pharmacist'])): ?>
                <a href="/hms/modules/pharmacy/index.php" 
                   class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
                    <span>💊 Pharmacy</span>
                </a>
                <?php endif; ?>
                
                <?php if (in_array($role, ['admin', 'cashier'])): ?>
                <a href="/hms/modules/billing/index.php" 
                   class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
                    <span>💰 Billing</span>
                </a>
                <?php endif; ?>
                
                <?php if ($role === 'admin'): ?>
                <a href="/hms/admin/users/index.php" 
                   class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
                    <span>👥 Staff</span>
                </a>
                <?php endif; ?>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Top Navbar -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="flex justify-between items-center px-6 py-4">
                    <div class="text-gray-800 font-semibold">
                        <?= $greeting ?>, <?= htmlspecialchars($user['name']) ?>! 
                        <span class="text-gray-500 text-sm">(<?= ucfirst($role) ?>)</span>
                    </div>
                    
                    <a href="/hms/modules/auth/logout.php" 
                       class="text-gray-600 hover:text-gray-800 font-medium transition duration-200">
                        🚪 Logout
                    </a>
                </div>
            </header>
            
            <!-- Dashboard Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-7xl mx-auto">
                    
                    <?php if ($role === 'admin'): ?>
                    <!-- ADMIN DASHBOARD -->
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">Admin Dashboard</h1>
                    
                    <!-- Stat Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">👥</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $totalPatients ?></div>
                                    <div class="text-sm text-gray-600">Total Patients</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">👨‍⚕️</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $totalStaff ?></div>
                                    <div class="text-sm text-gray-600">Total Staff</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">📅</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $todayAppointments ?></div>
                                    <div class="text-sm text-gray-600">Today's Appointments</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">💰</div>
                                <div>
                                    <div class="text-2xl font-bold text-gray-800">KES <?= number_format($monthRevenue, 0) ?></div>
                                    <div class="text-sm text-gray-600">Revenue This Month</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Appointments -->
                    <div class="bg-white rounded-lg shadow-md mb-6">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-xl font-bold text-gray-800">Recent Appointments</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($recentAppointments as $apt): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($apt['patient_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($apt['doctor_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('M d, Y', strtotime($apt['date'])) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('h:i A', strtotime($apt['time'])) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            $colors = ['pending'=>'yellow','confirmed'=>'blue','completed'=>'green','cancelled'=>'red'];
                                            $color = $colors[$apt['status']] ?? 'gray';
                                            ?>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-<?= $color ?>-100 text-<?= $color ?>-800">
                                                <?= ucfirst($apt['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Quick Links</h2>
                        <div class="flex flex-wrap gap-4">
                            <a href="/hms/admin/users/add.php" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                + Add Staff
                            </a>
                            <a href="/hms/modules/patients/register.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                + Register Patient
                            </a>
                            <a href="/hms/modules/billing/index.php" class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                View Billing
                            </a>
                        </div>
                    </div>
                    
                    <?php elseif ($role === 'receptionist'): ?>
                    <!-- RECEPTIONIST DASHBOARD -->
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">Receptionist Dashboard</h1>
                    
                    <!-- Stat Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">📅</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $todayAppointments ?></div>
                                    <div class="text-sm text-gray-600">Today's Appointments</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">⏳</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $pendingAppointments ?></div>
                                    <div class="text-sm text-gray-600">Pending Appointments</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">👥</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $totalPatients ?></div>
                                    <div class="text-sm text-gray-600">Total Patients</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Today's Appointments -->
                    <div class="bg-white rounded-lg shadow-md mb-6">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-xl font-bold text-gray-800">Today's Appointments</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($todayAppointmentsList as $apt): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= date('h:i A', strtotime($apt['time'])) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($apt['patient_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($apt['doctor_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            $colors = ['pending'=>'yellow','confirmed'=>'blue','completed'=>'green','cancelled'=>'red'];
                                            $color = $colors[$apt['status']] ?? 'gray';
                                            ?>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-<?= $color ?>-100 text-<?= $color ?>-800">
                                                <?= ucfirst($apt['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php if ($apt['status'] === 'pending'): ?>
                                            <a href="/hms/modules/appointments/update_status.php?id=<?= $apt['id'] ?>&status=confirmed" 
                                               class="text-blue-600 hover:text-blue-900 mr-2">Confirm</a>
                                            <a href="/hms/modules/appointments/update_status.php?id=<?= $apt['id'] ?>&status=cancelled" 
                                               class="text-red-600 hover:text-red-900">Cancel</a>
                                            <?php else: ?>
                                            <a href="/hms/modules/appointments/view.php?id=<?= $apt['id'] ?>" 
                                               class="text-teal-600 hover:text-teal-900">View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($todayAppointmentsList)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">No appointments today</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Quick Links</h2>
                        <div class="flex flex-wrap gap-4">
                            <a href="/hms/modules/appointments/add.php" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                + Book Appointment
                            </a>
                            <a href="/hms/modules/patients/register.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                + Register Patient
                            </a>
                        </div>
                    </div>
                    
                    <?php elseif ($role === 'doctor'): ?>
                    <!-- DOCTOR DASHBOARD -->
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">Doctor Dashboard</h1>
                    
                    <!-- Stat Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">📅</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $myAppointmentsToday ?></div>
                                    <div class="text-sm text-gray-600">My Appointments Today</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">✅</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $completedToday ?></div>
                                    <div class="text-sm text-gray-600">Completed Today</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">⏳</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $pendingConsultations ?></div>
                                    <div class="text-sm text-gray-600">Pending Consultations</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- My Queue -->
                    <div class="bg-white rounded-lg shadow-md mb-6">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-xl font-bold text-gray-800">My Queue - Today</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($myQueue as $apt): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= date('h:i A', strtotime($apt['time'])) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($apt['patient_name']) ?></td>
                                        <td class="px-6 py-4 text-sm text-gray-500"><?= htmlspecialchars(substr($apt['reason'], 0, 50)) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            $colors = ['confirmed'=>'blue','completed'=>'green'];
                                            $color = $colors[$apt['status']] ?? 'gray';
                                            ?>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-<?= $color ?>-100 text-<?= $color ?>-800">
                                                <?= ucfirst($apt['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php if ($apt['status'] === 'confirmed'): ?>
                                            <a href="/hms/modules/consultations/add.php?appointment_id=<?= $apt['id'] ?>" 
                                               class="bg-teal-600 hover:bg-teal-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                                Start Consultation
                                            </a>
                                            <?php else: ?>
                                            <a href="/hms/modules/appointments/view.php?id=<?= $apt['id'] ?>" 
                                               class="text-teal-600 hover:text-teal-900">View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($myQueue)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">No appointments in your queue</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Quick Links</h2>
                        <div class="flex flex-wrap gap-4">
                            <a href="/hms/modules/appointments/index.php" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                View All My Appointments
                            </a>
                        </div>
                    </div>
                    
                    <?php elseif ($role === 'pharmacist'): ?>
                    <!-- PHARMACIST DASHBOARD -->
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">Pharmacist Dashboard</h1>
                    
                    <!-- Stat Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">💊</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $pendingPrescriptions ?></div>
                                    <div class="text-sm text-gray-600">Pending Prescriptions</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">✅</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $dispensedToday ?></div>
                                    <div class="text-sm text-gray-600">Dispensed Today</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">⚠️</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $lowStockDrugs ?></div>
                                    <div class="text-sm text-gray-600">Low Stock Drugs</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pending Prescriptions -->
                    <div class="bg-white rounded-lg shadow-md mb-6">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-xl font-bold text-gray-800">Pending Prescriptions</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Items</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($pendingPrescriptionsList as $pr): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($pr['patient_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">Dr. <?= htmlspecialchars($pr['doctor_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $pr['items_count'] ?> item(s)</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('M d, Y', strtotime($pr['consultation_date'])) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <a href="/hms/modules/pharmacy/dispense.php?id=<?= $pr['id'] ?>" 
                                               class="bg-teal-600 hover:bg-teal-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                                Dispense
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($pendingPrescriptionsList)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">No pending prescriptions</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Quick Links</h2>
                        <div class="flex flex-wrap gap-4">
                            <a href="/hms/modules/pharmacy/drugs.php" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                Drug Inventory
                            </a>
                        </div>
                    </div>
                    
                    <?php elseif ($role === 'cashier'): ?>
                    <!-- CASHIER DASHBOARD -->
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">Cashier Dashboard</h1>
                    
                    <!-- Stat Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">💰</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $unpaidBills ?></div>
                                    <div class="text-sm text-gray-600">Unpaid Bills</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">💵</div>
                                <div>
                                    <div class="text-2xl font-bold text-gray-800">KES <?= number_format($collectedToday, 0) ?></div>
                                    <div class="text-sm text-gray-600">Collected Today</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                            <div class="flex items-center">
                                <div class="text-4xl mr-4">⚠️</div>
                                <div>
                                    <div class="text-3xl font-bold text-gray-800"><?= $partialPayments ?></div>
                                    <div class="text-sm text-gray-600">Partial Payments</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Unpaid Bills -->
                    <div class="bg-white rounded-lg shadow-md mb-6">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-xl font-bold text-gray-800">Unpaid Bills</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient No</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($unpaidBillsList as $bill): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($bill['patient_name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-teal-600 font-medium"><?= htmlspecialchars($bill['patient_no']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">KES <?= number_format($bill['total_amount'], 2) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-medium">KES <?= number_format($bill['total_amount'] - $bill['paid'], 2) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('M d, Y', strtotime($bill['date'])) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <a href="/hms/modules/billing/record_payment.php?id=<?= $bill['id'] ?>" 
                                               class="bg-teal-600 hover:bg-teal-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                                Record Payment
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($unpaidBillsList)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">No unpaid bills</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Quick Links</h2>
                        <div class="flex flex-wrap gap-4">
                            <a href="/hms/modules/billing/index.php" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                View All Billing
                            </a>
                        </div>
                    </div>
                    
                    <?php endif; ?>
                    
                </div>
            </main>
        </div>
    </div>
</body>
</html>
