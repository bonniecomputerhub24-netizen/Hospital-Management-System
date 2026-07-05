<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['cashier', 'admin']);

$user = current_user();
$billId = $_GET['id'] ?? 0;
$success = isset($_GET['success']) && $_GET['success'] == 1;

// Fetch billing details
try {
    $stmt = $pdo->prepare("
        SELECT b.*, 
               p.name as patient_name, p.patient_no, p.phone, p.address,
               c.diagnosis, c.date as consultation_date,
               u.name as doctor_name
        FROM billing b
        JOIN patients p ON b.patient_id = p.id
        LEFT JOIN consultations c ON b.consultation_id = c.id
        LEFT JOIN users u ON c.doctor_id = u.id
        WHERE b.id = ?
    ");
    $stmt->execute([$billId]);
    $bill = $stmt->fetch();
    
    if (!$bill) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

// Fetch prescription items with pricing
$prescriptionItems = [];
if ($bill['consultation_id']) {
    try {
        $stmt = $pdo->prepare("
            SELECT pi.*, d.unit_price
            FROM prescription_items pi
            LEFT JOIN prescriptions pr ON pi.prescription_id = pr.id
            LEFT JOIN drugs d ON pi.drug_name = d.name
            WHERE pr.consultation_id = ?
        ");
        $stmt->execute([$bill['consultation_id']]);
        $prescriptionItems = $stmt->fetchAll();
    } catch (PDOException $e) {
        $prescriptionItems = [];
    }
}

$balance = $bill['total_amount'] - $bill['paid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Details - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white;
            }
            .print-container {
                max-width: 100%;
                padding: 20px;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <div class="no-print">
            <?php include 'sidebar.php'; ?>
        </div>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <div class="no-print">
                <?php include 'navbar.php'; ?>
            </div>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-5xl mx-auto print-container">
                    <!-- Header -->
                    <div class="flex justify-between items-center mb-6 no-print">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Bill / Invoice</h1>
                            <p class="text-gray-600 mt-1">Bill #<?= $billId ?></p>
                        </div>
                        <div class="flex gap-3">
                            <?php if ($bill['status'] !== 'paid'): ?>
                            <a href="record_payment.php?id=<?= $billId ?>" 
                               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Record Payment
                            </a>
                            <?php endif; ?>
                            <button 
                                onclick="window.print()"
                                class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Print Receipt
                            </button>
                            <a href="index.php" 
                               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                                Back
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 no-print">
                            Payment recorded successfully!
                        </div>
                    <?php endif; ?>
                    
                    <!-- Receipt Header (Print) -->
                    <div class="hidden print:block text-center mb-8">
                        <h1 class="text-3xl font-bold">Hospital Management System</h1>
                        <p class="text-lg mt-2">INVOICE / RECEIPT</p>
                        <p class="text-sm mt-1">Bill #<?= $billId ?></p>
                    </div>
                    
                    <!-- Patient & Bill Info -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h2 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Patient Information</h2>
                                <div class="space-y-2">
                                    <div>
                                        <p class="text-sm text-gray-500">Patient No</p>
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($bill['patient_no']) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Name</p>
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($bill['patient_name']) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Phone</p>
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($bill['phone'] ?: 'N/A') ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <h2 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Bill Details</h2>
                                <div class="space-y-2">
                                    <div>
                                        <p class="text-sm text-gray-500">Date</p>
                                        <p class="font-medium text-gray-800"><?= date('M d, Y', strtotime($bill['date'])) ?></p>
                                    </div>
                                    <?php if ($bill['doctor_name']): ?>
                                    <div>
                                        <p class="text-sm text-gray-500">Doctor</p>
                                        <p class="font-medium text-gray-800">Dr. <?= htmlspecialchars($bill['doctor_name']) ?></p>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($bill['diagnosis']): ?>
                                    <div>
                                        <p class="text-sm text-gray-500">Diagnosis</p>
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($bill['diagnosis']) ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Itemized Prescription -->
                    <?php if (!empty($prescriptionItems)): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Prescription Items</h2>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Drug Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosage</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($prescriptionItems as $index => $item): ?>
                                    <?php
                                    $unitPrice = $item['unit_price'] ?? 0;
                                    $subtotal = $item['quantity'] * $unitPrice;
                                    ?>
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
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            KES <?= number_format($unitPrice, 2) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            KES <?= number_format($subtotal, 2) ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Bill Summary -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Bill Summary</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-700">Total Amount:</span>
                                <span class="font-bold text-gray-900 text-lg">KES <?= number_format($bill['total_amount'], 2) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">Amount Paid:</span>
                                <span class="font-semibold text-green-600 text-lg">KES <?= number_format($bill['paid'], 2) ?></span>
                            </div>
                            <div class="flex justify-between border-t pt-3">
                                <span class="text-gray-700 font-semibold">Balance Due:</span>
                                <span class="font-bold text-red-600 text-xl">KES <?= number_format($balance, 2) ?></span>
                            </div>
                            <div class="flex justify-between pt-3 border-t">
                                <span class="text-gray-700">Payment Mode:</span>
                                <span class="font-medium text-gray-900"><?= ucfirst($bill['payment_mode']) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">Status:</span>
                                <?php
                                $statusColors = [
                                    'unpaid' => 'bg-red-100 text-red-800',
                                    'partial' => 'bg-yellow-100 text-yellow-800',
                                    'paid' => 'bg-green-100 text-green-800'
                                ];
                                $statusClass = $statusColors[$bill['status']] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="px-3 py-1 inline-flex text-xs font-semibold rounded-full <?= $statusClass ?>">
                                    <?= ucfirst($bill['status']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Print Footer -->
                    <div class="hidden print:block text-center mt-8 text-sm text-gray-600">
                        <p>Thank you for choosing our services!</p>
                        <p class="mt-2">Printed on: <?= date('M d, Y h:i A') ?></p>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
