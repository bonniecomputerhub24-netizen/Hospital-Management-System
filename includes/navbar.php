<?php
$user = current_user();
$hour = date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

$roleBadgeColors = [
    'admin' => 'bg-red-100 text-red-800',
    'doctor' => 'bg-blue-100 text-blue-800',
    'receptionist' => 'bg-green-100 text-green-800',
    'pharmacist' => 'bg-purple-100 text-purple-800',
    'cashier' => 'bg-yellow-100 text-yellow-800'
];
$badgeClass = $roleBadgeColors[$user['role']] ?? 'bg-gray-100 text-gray-800';
?>
<header class="bg-white shadow-sm border-b border-gray-200">
    <div class="flex justify-between items-center px-6 py-4">
        <div class="flex items-center">
            <!-- Mobile menu button -->
            <button onclick="toggleSidebar()" class="mr-4 md:hidden text-gray-600 hover:text-gray-800">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
            
            <div class="text-gray-800 font-semibold">
                <?= $greeting ?>, <?= htmlspecialchars($user['name']) ?>!
                <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full <?= $badgeClass ?>">
                    <?= ucfirst($user['role']) ?>
                </span>
            </div>
        </div>
        
        <a href="/hms/modules/auth/logout.php" 
           class="text-gray-600 hover:text-gray-800 font-medium transition duration-200">
            🚪 Logout
        </a>
    </div>
</header>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    if (sidebar.classList.contains('-translate-x-full')) {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
    } else {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    }
}
</script>
