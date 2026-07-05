<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['pharmacist', 'admin']);

$user = current_user();
$errors = [];
$drugId = $_GET['id'] ?? 0;

// Fetch drug
try {
    $stmt = $pdo->prepare("SELECT * FROM drugs WHERE id = ?");
    $stmt->execute([$drugId]);
    $drug = $stmt->fetch();
    
    if (!$drug) {
        header('Location: drugs.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: drugs.php');
    exit;
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            $stmt = $pdo->prepare("UPDATE drugs SET name = ?, unit = ?, stock_qty = ?, unit_price = ? WHERE id = ?");
            $stmt->execute([$name, $unit, (int)$stockQty, (float)$unitPrice, $drugId]);
            header('Location: drugs.php?success=1');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Failed to update drug. Please try again.';
        }
    } else {
        $drug = array_merge($drug, $_POST);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Drug - HMS</title>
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
                        <h1 class="text-3xl font-bold text-gray-800">Edit Drug</h1>
                        <p class="text-gray-600 mt-2">Update drug information</p>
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
                    
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <form method="POST" action="">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Drug Name *</label>
                                    <input 
                                        type="text" 
                                        name="name" 
                                        value="<?= htmlspecialchars($drug['name']) ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Unit *</label>
                                    <input 
                                        type="text" 
                                        name="unit" 
                                        value="<?= htmlspecialchars($drug['unit']) ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        required
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Stock Quantity</label>
                                    <input 
                                        type="number" 
                                        name="stock_qty" 
                                        min="0"
                                        value="<?= htmlspecialchars($drug['stock_qty']) ?>"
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
                                        value="<?= htmlspecialchars($drug['unit_price']) ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                    >
                                </div>
                            </div>
                            
                            <div class="flex gap-4 mt-6">
                                <button 
                                    type="submit" 
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Update Drug
                                </button>
                                <a 
                                    href="drugs.php" 
                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
