<aside class="w-64 bg-teal-600 text-white flex-shrink-0">
    <div class="p-6">
        <div class="text-2xl font-bold">🏥 HMS</div>
        <p class="text-teal-100 text-sm mt-1">Consultations</p>
    </div>
    
    <nav class="mt-6">
        <a href="/hms/modules/dashboard/index.php" 
           class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
            <span>📊 Dashboard</span>
        </a>
        
        <a href="/hms/modules/patients/index.php" 
           class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
            <span>🤒 Patients</span>
        </a>
        
        <?php if (in_array(current_user()['role'], ['admin', 'receptionist', 'doctor'])): ?>
        <a href="/hms/modules/appointments/index.php" 
           class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
            <span>📅 Appointments</span>
        </a>
        <?php endif; ?>
        
        <?php if (in_array(current_user()['role'], ['admin', 'doctor'])): ?>
        <a href="/hms/modules/consultations/index.php" 
           class="flex items-center px-6 py-3 bg-teal-700 text-white">
            <span>💊 Consultations</span>
        </a>
        <?php endif; ?>
        
        <?php if (current_user()['role'] === 'admin'): ?>
        <a href="/hms/admin/users/index.php" 
           class="flex items-center px-6 py-3 text-white hover:bg-teal-700 transition duration-200">
            <span>👥 Staff</span>
        </a>
        <?php endif; ?>
    </nav>
</aside>
