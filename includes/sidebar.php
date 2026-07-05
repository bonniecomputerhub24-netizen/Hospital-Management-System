<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$user = current_user();
$role = $user['role'];

function is_active($page_name, $dir_name = '') {
    global $current_page, $current_dir;
    if ($dir_name && $current_dir === $dir_name) {
        return true;
    }
    return $current_page === $page_name;
}
?>
<aside id="sidebar" class="w-64 bg-teal-600 text-white flex-shrink-0 fixed md:static h-full z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300">
    <div class="p-6">
        <div class="text-2xl font-bold">🏥 HMS</div>
        <p class="text-teal-100 text-sm mt-1"><?= ucfirst($role) ?> Portal</p>
    </div>
    
    <nav class="mt-6">
        <a href="/hms/modules/dashboard/index.php" 
           class="flex items-center px-6 py-3 <?= is_active('index.php', 'dashboard') ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>📊 Dashboard</span>
        </a>
        
        <?php if (in_array($role, ['admin', 'receptionist', 'doctor'])): ?>
        <a href="/hms/modules/patients/index.php" 
           class="flex items-center px-6 py-3 <?= is_active('index.php', 'patients') || is_active('view.php', 'patients') || is_active('edit.php', 'patients') || is_active('register.php', 'patients') ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>🤒 Patients</span>
        </a>
        <?php endif; ?>
        
        <?php if (in_array($role, ['admin', 'receptionist', 'doctor'])): ?>
        <a href="/hms/modules/appointments/index.php" 
           class="flex items-center px-6 py-3 <?= $current_dir === 'appointments' ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>📅 Appointments</span>
        </a>
        <?php endif; ?>
        
        <?php if (in_array($role, ['admin', 'doctor'])): ?>
        <a href="/hms/modules/consultations/index.php" 
           class="flex items-center px-6 py-3 <?= $current_dir === 'consultations' ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>💊 Consultations</span>
        </a>
        <?php endif; ?>
        
        <?php if (in_array($role, ['admin', 'pharmacist'])): ?>
        <a href="/hms/modules/pharmacy/index.php" 
           class="flex items-center px-6 py-3 <?= $current_dir === 'pharmacy' ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>💊 Pharmacy</span>
        </a>
        <?php endif; ?>
        
        <?php if (in_array($role, ['admin', 'cashier'])): ?>
        <a href="/hms/modules/billing/index.php" 
           class="flex items-center px-6 py-3 <?= $current_dir === 'billing' ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>💰 Billing</span>
        </a>
        <?php endif; ?>
        
        <?php if ($role === 'admin'): ?>
        <a href="/hms/admin/users/index.php" 
           class="flex items-center px-6 py-3 <?= $current_dir === 'users' ? 'bg-teal-800' : 'hover:bg-teal-700' ?> transition duration-200">
            <span>👥 Staff</span>
        </a>
        <?php endif; ?>
    </nav>
</aside>

<!-- Mobile overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden md:hidden" onclick="toggleSidebar()"></div>
