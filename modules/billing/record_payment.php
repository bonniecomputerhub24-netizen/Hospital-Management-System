<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['cashier', 'admin']);

$user = current_user();
$billId = $_GET['id'] ?? 0;
$errors = [];

// Fetch billing details
try {
    $stmt = $pdo->prepare("
        SELECT b.*, p.name as patient_name, p.patient_no
        FROM billing b
        JOIN patients p ON b.patient_id = p.id
        WHERE b.id = ?
    ");
    $stmt->execute([$billId]);
    $bill = $stmt->fetch();
    
    if (!$bill) {
        header('Location: index.php');
        exit;
    }
    
    if ($bill['status'] === 'paid') {
        header('Location: view.php?id=' . $billId);
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

$balance = $bill['total_amount'] - $bill['paid'];

// Handle payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amountPaying = (float)($_POST['amount_paying'] ?? 0);
    $paymentMode = $_POST['payment_mode'] ?? 'cash';
    $mpesaRef = trim($_POST['mpesa_reference'] ?? '');
    
    // Validation
    if ($amountPaying <= 0) {
        $errors[] = 'Amount must be greater than zero';
    }
    
    if ($amountPaying > $balance) {
        $errors[] = 'Amount cannot exceed balance due';
    }
    
    if (!in_array($paymentMode, ['cash', 'mpesa', 'insurance'])) {
        $errors[] = 'Invalid payment mode';
    }
    
    if ($paymentMode === 'mpesa' && empty($mpesaRef)) {
        $errors[] = 'M-Pesa reference is required';
    }
    
    if (empty($errors)) {
        try {
            $newPaid = $bill['paid'] + $amountPaying;
            
            // Determine new status
            if ($newPaid >= $bill['total_amount']) {
                $newStatus = 'paid';
            } else {
                $newStatus = 'partial';
            }
            
            // Update billing
            $stmt = $pdo->prepare("UPDATE billing SET paid = ?, status = ?, payment_mode = ? WHERE id = ?");
            $stmt->execute([$newPaid, $newStatus, $paymentMode, $billId]);
            
            header("Location: view.php?id=$billId&success=1");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Failed to record payment. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-3xl mx-auto">
                    <div class="mb-6">
                        <h1 class="text-3xl font-bold text-gray-800">Record Payment</h1>
                        <p class="text-gray-600 mt-2">Process patient payment</p>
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
                    
                    <!-- Bill Summary (Read-only) -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Current Bill Summary</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-700">Patient:</span>
                                <span class="font-medium text-gray-900">
                                    <?= htmlspecialchars($bill['patient_name']) ?> (<?= htmlspecialchars($bill['patient_no']) ?>)
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">Total Amount:</span>
                                <span class="font-bold text-gray-900">KES <?= number_format($bill['total_amount'], 2) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">Already Paid:</span>
                                <span class="font-medium text-green-600">KES <?= number_format($bill['paid'], 2) ?></span>
                            </div>
                            <div class="flex justify-between border-t pt-3">
                                <span class="text-gray-700 font-semibold">Balance Due:</span>
                                <span class="font-bold text-red-600 text-xl">KES <?= number_format($balance, 2) ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Form -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Payment Details</h2>
                        <form method="POST" action="" id="paymentForm">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Amount Paying *</label>
                                    <input 
                                        type="number" 
                                        name="amount_paying" 
                                        min="1"
                                        max="<?= $balance ?>"
                                        step="0.01"
                                        value="<?= $balance ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    >
                                    <p class="text-sm text-gray-500 mt-1">Maximum: KES <?= number_format($balance, 2) ?></p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Mode *</label>
                                    <select 
                                        name="payment_mode" 
                                        id="payment_mode"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    >
                                        <option value="cash" <?= ($bill['payment_mode'] === 'cash') ? 'selected' : '' ?>>Cash</option>
                                        <option value="mpesa" <?= ($bill['payment_mode'] === 'mpesa') ? 'selected' : '' ?>>M-Pesa</option>
                                        <option value="insurance" <?= ($bill['payment_mode'] === 'insurance') ? 'selected' : '' ?>>Insurance</option>
                                    </select>
                                </div>
                                
                                <div id="mpesa_reference_div" class="hidden">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">M-Pesa Reference Number *</label>
                                    <input 
                                        type="text" 
                                        name="mpesa_reference" 
                                        id="mpesa_reference"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        placeholder="e.g. QBX1234ABC"
                                    >
                                </div>
                            </div>
                            
                            <div class="flex gap-4 mt-6">
                                <button 
                                    type="submit" 
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-3 rounded-lg font-semibold transition duration-200">
                                    Record Payment
                                </button>
                                <a 
                                    href="view.php?id=<?= $billId ?>" 
                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold transition duration-200">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script>
        // Show/hide M-Pesa reference based on payment mode
        const paymentModeSelect = document.getElementById('payment_mode');
        const mpesaRefDiv = document.getElementById('mpesa_reference_div');
        const mpesaRefInput = document.getElementById('mpesa_reference');
        
        function toggleMpesaRef() {
            if (paymentModeSelect.value === 'mpesa') {
                mpesaRefDiv.classList.remove('hidden');
                mpesaRefInput.required = true;
            } else {
                mpesaRefDiv.classList.add('hidden');
                mpesaRefInput.required = false;
            }
        }
        
        paymentModeSelect.addEventListener('change', toggleMpesaRef);
        
        // Initialize on page load
        toggleMpesaRef();
    </script>
</body>
</html>
