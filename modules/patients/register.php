<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

require_login();
require_role(['admin', 'receptionist']);

$user = current_user();
$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'dob' => $_POST['dob'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'kin_name' => trim($_POST['kin_name'] ?? ''),
        'kin_phone' => trim($_POST['kin_phone'] ?? '')
    ];
    
    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Full name is required';
    }
    
    if (empty($formData['dob'])) {
        $errors[] = 'Date of birth is required';
    }
    
    if (empty($formData['gender'])) {
        $errors[] = 'Gender is required';
    } elseif (!in_array($formData['gender'], ['male', 'female', 'other'])) {
        $errors[] = 'Invalid gender selected';
    }
    
    // Generate patient number
    if (empty($errors)) {
        try {
            // Get the last patient number
            $stmt = $pdo->query("SELECT patient_no FROM patients ORDER BY id DESC LIMIT 1");
            $lastPatient = $stmt->fetch();
            
            if ($lastPatient) {
                // Extract number from PAT-0001 format
                $lastNumber = intval(substr($lastPatient['patient_no'], 4));
                $newNumber = $lastNumber + 1;
            } else {
                $newNumber = 1;
            }
            
            $patientNo = 'PAT-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
            
            // Insert patient
            $stmt = $pdo->prepare("INSERT INTO patients (patient_no, name, dob, gender, phone, address, kin_name, kin_phone) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $patientNo,
                $formData['name'],
                $formData['dob'],
                $formData['gender'],
                $formData['phone'],
                $formData['address'],
                $formData['kin_name'],
                $formData['kin_phone']
            ]);
            
            $newId = $pdo->lastInsertId();
            header("Location: view.php?id=$newId&success=1");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Failed to register patient. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Patient - HMS</title>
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
                        <h1 class="text-3xl font-bold text-gray-800">Register New Patient</h1>
                        <p class="text-gray-600 mt-2">Enter patient information</p>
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
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                    <input type="text" name="name" 
                                           value="<?= htmlspecialchars($formData['name'] ?? '') ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                           required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Date of Birth *</label>
                                    <input type="date" name="dob" 
                                           value="<?= htmlspecialchars($formData['dob'] ?? '') ?>"
                                           max="<?= date('Y-m-d') ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                           required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Gender *</label>
                                    <select name="gender" 
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                            required>
                                        <option value="">Select Gender</option>
                                        <option value="male" <?= ($formData['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                        <option value="female" <?= ($formData['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                        <option value="other" <?= ($formData['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                    <input type="tel" name="phone" 
                                           value="<?= htmlspecialchars($formData['phone'] ?? '') ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
                                </div>
                                
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                    <textarea name="address" rows="3"
                                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                                    ><?= htmlspecialchars($formData['address'] ?? '') ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Next of Kin Name</label>
                                    <input type="text" name="kin_name" 
                                           value="<?= htmlspecialchars($formData['kin_name'] ?? '') ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Next of Kin Phone</label>
                                    <input type="tel" name="kin_phone" 
                                           value="<?= htmlspecialchars($formData['kin_phone'] ?? '') ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
                                </div>
                            </div>
                            
                            <div class="flex gap-4 mt-6">
                                <button type="submit" 
                                        class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-semibold transition duration-200">
                                    Register Patient
                                </button>
                                <a href="index.php" 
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
