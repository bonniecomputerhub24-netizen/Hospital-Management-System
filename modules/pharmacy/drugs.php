<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['pharmacist', 'admin']);

$user = current_user();
$errors = [];
$success = isset($_GET['success']) && $_GET['success'] == 1;

// Handle Add Drug
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_drug'])) {
    $name = trim($_POST['name'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $stockQty = $_POST['stock_qty'] ?? 0;
    $unitPrice = $_POST['unit_price'] ?? 0;
    
    if (empty($name)) {
        $errors[] = 'Drug name is required';
    }
    
    if (empty($unit)) {
        $errors[] = 'Unit is required';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO drugs (name, unit, stock_qty, unit_price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $unit, (int)$stockQty, (float)$unitPrice]);
            header('Location: drugs.php?success=1');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Failed to add drug. Please try again.';
        }
    }
}

// Fetch all drugs
try {
    $stmt = $pdo->query("SELECT * FROM drugs ORDER BY name");
    $drugs = $stmt->fetchAll();
} catch (PDOException $e) {
    $drugs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drug Inventory - HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <?php include 'navbar.php'; ?>
            
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-7xl mx-auto">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Drug Inventory</h1>
                            <p class="text-gray-600 mt-2">Manage drug stock and pricing</p>
                        </div>
                        <button 
                            onclick="toggleAddForm()"
                            class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                            + Add Drug
                        </button>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                            Operation completed successfully!
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                            <ul class="list-disc list-inside">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Add Drug Form (Hidden by default) -->
                    <div id="addDrugForm" class="hidden bg-white rounded-lg shadow-md p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Add New Drug</h2>
                        <form method="POST" action="">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Drug Name *</label>
                                    <input 
                                        type="text" 
                                        name="name" 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        placeholder="e.g. Paracetamol"
                                        required
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Unit *</label>
                                    <input 
                                        type="text" 
                                        name="unit" 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        placeholder="e.g. Tablets, ml, mg"
                                        required
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Stock Quantity</label>
                                    <input 
                                        type="number" 
                                        name="stock_qty" 
                                        min="0"
                                        value="0"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Unit Price (KES)</label>
                                    <input 
                                        type="number" 
                                        name="unit_price" 
                                        min="0"
                                        step="0.01"
                                        value="0"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                    >
                                </div>
                            </div>
                            
                            <div class="flex gap-4 mt-6">
                                <button 
                                    type="submit" 
                                    name="add_drug"
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Add Drug
                                </button>
                                <button 
                                    type="button" 
                                    onclick="toggleAddForm()"
                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Drugs Table -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <?php 
                        // Count low stock items
                        $lowStockCount = 0;
                        $outOfStockCount = 0;
                        foreach ($drugs as $drug) {
                            if ($drug['stock_qty'] == 0) $outOfStockCount++;
                            elseif ($drug['stock_qty'] < 10) $lowStockCount++;
                        }
                        ?>
                        
                        <?php if ($outOfStockCount > 0 || $lowStockCount > 0): ?>
                        <div class="bg-yellow-50 border-b border-yellow-200 px-6 py-4">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 text-yellow-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <div class="text-sm text-yellow-800">
                                    <span class="font-semibold">Stock Alert:</span>
                                    <?php if ($outOfStockCount > 0): ?>
                                        <span class="text-red-600 font-semibold"><?= $outOfStockCount ?> drug(s) out of stock</span>
                                        <?php if ($lowStockCount > 0): ?> • <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($lowStockCount > 0): ?>
                                        <span><?= $lowStockCount ?> drug(s) running low</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Drug Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stock Quantity</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($drugs as $drug): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($drug['name']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= htmlspecialchars($drug['unit']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $stockQty = $drug['stock_qty'];
                                        if ($stockQty == 0) {
                                            $stockClass = 'text-red-600 font-bold';
                                            $badge = '<span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Out of Stock</span>';
                                        } elseif ($stockQty < 10) {
                                            $stockClass = 'text-orange-600 font-semibold';
                                            $badge = '<span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">Low Stock</span>';
                                        } elseif ($stockQty < 50) {
                                            $stockClass = 'text-yellow-600 font-medium';
                                            $badge = '<span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Running Low</span>';
                                        } else {
                                            $stockClass = 'text-green-600 font-medium';
                                            $badge = '';
                                        }
                                        ?>
                                        <div class="flex items-center">
                                            <span class="text-sm <?= $stockClass ?>">
                                                <?= htmlspecialchars($drug['stock_qty']) ?>
                                            </span>
                                            <?= $badge ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        KES <?= number_format($drug['unit_price'], 2) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="edit_drug.php?id=<?= $drug['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-900">
                                            Edit
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($drugs)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                        No drugs in inventory. Click "Add Drug" to get started.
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
    
    <script>
        function toggleAddForm() {
            const form = document.getElementById('addDrugForm');
            form.classList.toggle('hidden');
        }
    </script>
</body>
</html>
