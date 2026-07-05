<aside class="w-64 bg-teal-600 text-white flex-shrink-0">
    <div class="p-6">
        <div class="text-2xl font-bold">🏥 HMS</div>
        <p class="text-teal-100 text-sm mt-1">Pharmacy</p>
    </div>
    
    <nav class="mt-6">
        <a href="/hms/modules/dashboard/index.php" 
           class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
            <span>📊 Dashboard</span>
        </a>
        
        <a href="/hms/modules/pharmacy/index.php" 
           class="flex items-center px-6 py-3 <?= basename($_SERVER['PHP_SELF']) === 'index.php' || basename($_SERVER['PHP_SELF']) === 'dispense.php' ? 'bg-teal-700' : '' ?> text-white hover:bg-teal-700 transition duration-200">
            <span>💊 Prescriptions</span>
        </a>
        
        <a href="/hms/modules/pharmacy/drugs.php" 
           class="flex items-center px-6 py-3 <?= basename($_SERVER['PHP_SELF']) === 'drugs.php' || basename($_SERVER['PHP_SELF']) === 'edit_drug.php' ? 'bg-teal-700' : '' ?> text-white hover:bg-teal-700 transition duration-200">
            <span>📦 Drug Inventory</span>
        </a>
        
        <?php if (current_user()['role'] === 'admin'): ?>
        <a href="/hms/admin/users/index.php" 
           class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
            <span>👥 Staff</span>
        </a>
        <?php endif; ?>
    </nav>
</aside>
