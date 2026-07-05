<?php
session_start();
require_once '../../includes/db.php';

// If already logged in, redirect based on role
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    switch ($role) {
        case 'admin':
            header('Location: /hms/admin/users/index.php');
            break;
        case 'receptionist':
            header('Location: /hms/modules/appointments/index.php');
            break;
        case 'doctor':
            header('Location: /hms/modules/consultations/index.php');
            break;
        case 'pharmacist':
            header('Location: /hms/modules/pharmacy/index.php');
            break;
        case 'cashier':
            header('Location: /hms/modules/billing/index.php');
            break;
    }
    exit;
}

$error = '';

// Fetch all active users for demo login
try {
    $stmt = $pdo->query("SELECT id, name, email, role FROM users WHERE status = 'active' ORDER BY role, name");
    $demoUsers = $stmt->fetchAll();
} catch (PDOException $e) {
    $demoUsers = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Check if account is active
                if ($user['status'] !== 'active') {
                    $error = 'Your account is disabled';
                } elseif (password_verify($password, $user['password'])) {
                    // Store user in session
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'status' => $user['status']
                    ];
                    
                    // Redirect based on role
                    switch ($user['role']) {
                        case 'admin':
                            header('Location: /hms/admin/users/index.php');
                            break;
                        case 'receptionist':
                            header('Location: /hms/modules/appointments/index.php');
                            break;
                        case 'doctor':
                            header('Location: /hms/modules/consultations/index.php');
                            break;
                        case 'pharmacist':
                            header('Location: /hms/modules/pharmacy/index.php');
                            break;
                        case 'cashier':
                            header('Location: /hms/modules/billing/index.php');
                            break;
                        default:
                            header('Location: /hms/modules/dashboard/index.php');
                    }
                    exit;
                } else {
                    $error = 'Invalid email or password';
                }
            } else {
                $error = 'Invalid email or password';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-teal-50 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <!-- Header -->
            <div class="bg-teal-600 text-white text-center py-8 px-6">
                <div class="text-5xl mb-3">🏥</div>
                <h1 class="text-2xl font-bold">HMS</h1>
                <p class="text-teal-100 mt-2">Hospital Management System</p>
            </div>
            
            <!-- Form -->
            <div class="p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 text-center">Login to Your Account</h2>
                
                <?php if (!empty($error)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-4">
                        <label for="email" class="block text-gray-700 font-medium mb-2">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                            placeholder="Enter your email"
                            required
                        >
                    </div>
                    
                    <div class="mb-6">
                        <label for="password" class="block text-gray-700 font-medium mb-2">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                            placeholder="Enter your password"
                            required
                        >
                    </div>
                    
                    <button 
                        type="submit" 
                        class="w-full bg-teal-600 hover:bg-teal-700 text-white font-semibold py-3 px-4 rounded-lg transition duration-200"
                    >
                        Login
                    </button>
                </form>
                
                <!-- Demo Accounts Section -->
                <?php if (!empty($demoUsers)): ?>
                <div class="mt-6 border-t pt-4">
                    <button 
                        type="button"
                        onclick="toggleDemoAccounts()"
                        class="w-full text-sm font-medium text-teal-600 hover:text-teal-800 flex items-center justify-center">
                        <span id="demoToggleText">🎯 Quick Login — Test Accounts (<?= count($demoUsers) ?>)</span>
                        <svg id="demoChevron" class="w-4 h-4 ml-2 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    
                    <div id="demoAccounts" class="hidden mt-4">
                        <p class="text-xs text-gray-600 mb-3 text-center font-medium">Click any account to login instantly</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <?php 
                            $roleColors = [
                                'admin' => 'border-red-500 bg-red-50',
                                'doctor' => 'border-blue-500 bg-blue-50',
                                'receptionist' => 'border-green-500 bg-green-50',
                                'pharmacist' => 'border-purple-500 bg-purple-50',
                                'cashier' => 'border-yellow-500 bg-yellow-50'
                            ];
                            
                            $roleIcons = [
                                'admin' => '👑',
                                'doctor' => '👨‍⚕️',
                                'receptionist' => '📋',
                                'pharmacist' => '💊',
                                'cashier' => '💰'
                            ];
                            
                            foreach ($demoUsers as $demoUser): 
                                $borderColor = $roleColors[$demoUser['role']] ?? 'border-gray-500 bg-gray-50';
                                $roleIcon = $roleIcons[$demoUser['role']] ?? '👤';
                                // Set password based on role
                                $password = $demoUser['role'] === 'admin' ? 'Admin@1234' : 'Staff@1234';
                            ?>
                            <div onclick="quickLogin('<?= htmlspecialchars($demoUser['email']) ?>', '<?= $password ?>')" 
                                 class="cursor-pointer border-l-4 <?= $borderColor ?> p-3 rounded-lg hover:shadow-lg transition-all transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-2xl"><?= $roleIcon ?></span>
                                        <div>
                                            <div class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($demoUser['name']) ?></div>
                                            <div class="text-xs text-gray-600"><?= ucfirst($demoUser['role']) ?></div>
                                        </div>
                                    </div>
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                            <p class="text-xs text-gray-700 text-center mb-1">
                                <span class="font-semibold">Passwords:</span> Admin = <code class="bg-white px-1">Admin@1234</code> | Others = <code class="bg-white px-1">Staff@1234</code>
                            </p>
                            <p class="text-xs text-red-600 text-center mt-2">
                                ⚠️ Demo mode only — Remove before production
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function toggleDemoAccounts() {
            const demo = document.getElementById('demoAccounts');
            const chevron = document.getElementById('demoChevron');
            const text = document.getElementById('demoToggleText');
            const userCount = <?= count($demoUsers ?? []) ?>;
            
            if (demo.classList.contains('hidden')) {
                demo.classList.remove('hidden');
                chevron.classList.add('rotate-180');
                text.textContent = '🎯 Quick Login — Hide Test Accounts';
            } else {
                demo.classList.add('hidden');
                chevron.classList.remove('rotate-180');
                text.textContent = '🎯 Quick Login — Test Accounts (' + userCount + ')';
            }
        }
        
        // Auto-login function - fills form and submits
        function quickLogin(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
            // Submit the form automatically
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>
