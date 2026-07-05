<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['pharmacist']);

$user = current_user();
$prescriptionId = $_GET['id'] ?? 0;
$errors = [];

// Fetch prescription details
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, 
               p.name as patient_name, p.patient_no, p.dob, p.gender, p.phone,
               c.date as consultation_date, c.id as consultation_id, c.diagnosis,
               u.name as doctor_name
        FROM prescriptions pr
        JOIN patients p ON pr.patient_id = p.id
        JOIN consultations c ON pr.consultation_id = c.id
        JOIN users u ON c.doctor_id = u.id
        WHERE pr.id = ?
    ");
    $stmt->execute([$prescriptionId]);
    $prescription = $stmt->fetch();
    
    if (!$prescription) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

// Calculate patient age
$dob = new DateTime($prescription['dob']);
$today = new DateTime();
$age = $dob->diff($today)->y;

// Fetch prescription items with stock information
try {
    $stmt = $pdo->prepare("
        SELECT pi.*, 
               d.id as drug_id,
               d.stock_qty, 
               d.unit_price,
               d.unit
        FROM prescription_items pi
        LEFT JOIN drugs d ON LOWER(TRIM(pi.drug_name)) = LOWER(TRIM(d.name))
        WHERE pi.prescription_id = ?
    ");
    $stmt->execute([$prescriptionId]);
    $prescriptionItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $prescriptionItems = [];
}

// Check stock availability
$stockIssues = [];
$canDispense = true;
foreach ($prescriptionItems as $item) {
    if (!$item['drug_id']) {
        $stockIssues[] = "{$item['drug_name']} - Drug not found in inventory";
        $canDispense = false;
    } elseif ($item['stock_qty'] < $item['quantity']) {
        $stockIssues[] = "{$item['drug_name']} - Insufficient stock (Available: {$item['stock_qty']}, Required: {$item['quantity']})";
        $canDispense = false;
    }
}

// Handle dispensing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispense'])) {
    if ($prescription['status'] === 'pending') {
        // Re-check stock availability before dispensing
        $stockProblems = [];
        foreach ($prescriptionItems as $item) {
            if (!$item['drug_id']) {
                $stockProblems[] = "{$item['drug_name']} not found in inventory";
            } elseif ($item['stock_qty'] < $item['quantity']) {
                $stockProblems[] = "{$item['drug_name']} has insufficient stock";
            }
        }
        
        if (!empty($stockProblems)) {
            $errors[] = 'Cannot dispense prescription:';
            $errors = array_merge($errors, $stockProblems);
        } else {
            try {
                $pdo->beginTransaction();
                
                // 1. Update prescription status
                $stmt = $pdo->prepare("UPDATE prescriptions SET status = 'dispensed' WHERE id = ?");
                $stmt->execute([$prescriptionId]);
                
                // 2. Calculate total cost and update drug stock
                $totalCost = 0;
                $itemsDispensed = 0;
                foreach ($prescriptionItems as $item) {
                    if ($item['drug_id']) {
                        // Calculate cost
                        $itemCost = $item['quantity'] * $item['unit_price'];
                        $totalCost += $itemCost;
                        
                        // Reduce stock quantity
                        $stmt = $pdo->prepare("UPDATE drugs SET stock_qty = stock_qty - ? WHERE id = ?");
                        $stmt->execute([$item['quantity'], $item['drug_id']]);
                        
                        $itemsDispensed++;
                    }
                }
                
                // 3. Check if billing record exists, if not create it
                $stmt = $pdo->prepare("SELECT id FROM billing WHERE consultation_id = ?");
                $stmt->execute([$prescription['consultation_id']]);
                $billingExists = $stmt->fetch();
                
                if ($billingExists) {
                    // Update existing billing
                    $stmt = $pdo->prepare("UPDATE billing SET total_amount = total_amount + ? WHERE consultation_id = ?");
                    $stmt->execute([$totalCost, $prescription['consultation_id']]);
                } else {
                    // Create new billing record
                    $stmt = $pdo->prepare("INSERT INTO billing (patient_id, consultation_id, total_amount, paid, payment_mode, status, date) VALUES (?, ?, ?, 0, 'cash', 'unpaid', CURDATE())");
                    $stmt->execute([$prescription['patient_id'], $prescription['consultation_id'], $totalCost]);
                }
                
                $pdo->commit();
                
                header('Location: index.php?success=1');
                exit;
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = 'Failed to dispense prescription: ' . $e->getMessage();
            }
        }
    } else {
        $errors[] = 'This prescription has already been dispensed.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispense Prescription - HMS</title>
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
                            <h1 class="text-3xl font-bold text-gray-800">Prescription Details</h1>
                            <p class="text-gray-600 mt-1">
                                Date: <span class="font-semibold"><?= date('M d, Y', strtotime($prescription['consultation_date'])) ?></span>
                            </p>
                        </div>
                        <a href="index.php" 
                           class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                            Back to Queue
                        </a>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                            <div class="flex items-start">
                                <svg class="w-5 h-5 mr-2 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                                <div>
                                    <h3 class="font-semibold mb-1">Error</h3>
                                    <ul class="list-disc list-inside space-y-1">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($stockIssues) && $prescription['status'] === 'pending'): ?>
                        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-lg mb-6">
                            <div class="flex items-start">
                                <svg class="w-5 h-5 mr-2 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <div>
                                    <h3 class="font-semibold mb-1">⚠️ Stock Issues Detected</h3>
                                    <p class="mb-2">Cannot dispense prescription due to the following issues:</p>
                                    <ul class="list-disc list-inside space-y-1">
                                        <?php foreach ($stockIssues as $issue): ?>
                                            <li><?= htmlspecialchars($issue) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <p class="mt-2 text-sm">Please update inventory or contact the prescribing doctor to modify the prescription.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Patient Info Card -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Patient Information</h2>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Patient No</p>
                                <p class="font-medium text-teal-600"><?= htmlspecialchars($prescription['patient_no']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Full Name</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($prescription['patient_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Age / Gender</p>
                                <p class="font-medium text-gray-800"><?= $age ?> years / <?= ucfirst($prescription['gender']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Phone</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($prescription['phone'] ?: 'N/A') ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Consultation Info -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Consultation Details</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Prescribing Doctor</p>
                                <p class="font-medium text-gray-800">Dr. <?= htmlspecialchars($prescription['doctor_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Consultation Date</p>
                                <p class="font-medium text-gray-800"><?= date('l, F d, Y', strtotime($prescription['consultation_date'])) ?></p>
                            </div>
                            <div class="col-span-2">
                                <p class="text-sm text-gray-500">Diagnosis</p>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($prescription['diagnosis']) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Prescription Items -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <div class="flex justify-between items-center mb-4 border-b pb-2">
                            <h2 class="text-xl font-bold text-gray-800">Prescription Items</h2>
                            <?php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'dispensed' => 'bg-green-100 text-green-800'
                            ];
                            $statusClass = $statusColors[$prescription['status']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-4 py-1 inline-flex text-sm font-semibold rounded-full <?= $statusClass ?>">
                                <?= ucfirst($prescription['status']) ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($prescriptionItems)): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Drug Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosage</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Required Qty</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Available Stock</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php 
                                    $grandTotal = 0;
                                    foreach ($prescriptionItems as $index => $item): 
                                        $itemTotal = $item['drug_id'] ? ($item['quantity'] * $item['unit_price']) : 0;
                                        $grandTotal += $itemTotal;
                                        
                                        // Determine row status
                                        $rowClass = '';
                                        $statusBadge = '';
                                        if (!$item['drug_id']) {
                                            $rowClass = 'bg-red-50';
                                            $statusBadge = '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Not Found</span>';
                                        } elseif ($item['stock_qty'] < $item['quantity']) {
                                            $rowClass = 'bg-yellow-50';
                                            $statusBadge = '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Low Stock</span>';
                                        } else {
                                            $statusBadge = '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">✓ Available</span>';
                                        }
                                    ?>
                                    <tr class="<?= $rowClass ?>">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= $index + 1 ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($item['drug_name']) ?>
                                            <?php if ($item['unit']): ?>
                                                <span class="text-xs text-gray-500">(<?= htmlspecialchars($item['unit']) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= htmlspecialchars($item['dosage']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                            <?= htmlspecialchars($item['quantity']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php if ($item['drug_id']): ?>
                                                <span class="<?= $item['stock_qty'] < $item['quantity'] ? 'text-red-600 font-semibold' : 'text-green-600' ?>">
                                                    <?= $item['stock_qty'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-red-600">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php if ($item['drug_id']): ?>
                                                KES <?= number_format($item['unit_price'], 2) ?>
                                            <?php else: ?>
                                                <span class="text-red-600">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?php if ($item['drug_id']): ?>
                                                KES <?= number_format($itemTotal, 2) ?>
                                            <?php else: ?>
                                                <span class="text-red-600">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?= $statusBadge ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <tr class="bg-gray-100 font-bold">
                                        <td colspan="6" class="px-6 py-4 text-right text-sm text-gray-900">
                                            Grand Total:
                                        </td>
                                        <td colspan="2" class="px-6 py-4 text-sm text-gray-900">
                                            KES <?= number_format($grandTotal, 2) ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-gray-500 text-center py-4">No prescription items found.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Dispense Button -->
                    <?php if ($prescription['status'] === 'pending'): ?>
                    <form method="POST" action="">
                        <button 
                            type="submit" 
                            name="dispense"
                            <?php if (!$canDispense): ?>disabled<?php endif; ?>
                            onclick="return confirm('Are you sure you want to mark this prescription as dispensed?\n\n• Stock will be automatically reduced\n• Billing will be updated with total cost\n• This action cannot be undone');"
                            class="w-full <?= $canDispense ? 'bg-teal-600 hover:bg-teal-700' : 'bg-gray-400 cursor-not-allowed' ?> text-white px-6 py-3 rounded-lg font-semibold transition duration-200 flex items-center justify-center">
                            <?php if ($canDispense): ?>
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Dispense Prescription & Update Stock
                            <?php else: ?>
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                                Cannot Dispense - Resolve Stock Issues First
                            <?php endif; ?>
                        </button>
                        <?php if (!$canDispense): ?>
                            <p class="text-sm text-red-600 text-center mt-2">
                                Please add missing drugs to inventory or adjust stock quantities before dispensing.
                            </p>
                        <?php endif; ?>
                    </form>
                    <?php else: ?>
                    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-center flex items-center justify-center">
                        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        This prescription has already been dispensed.
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
