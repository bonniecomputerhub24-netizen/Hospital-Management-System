<header class="bg-white shadow-sm border-b border-gray-200">
    <div class="flex justify-between items-center px-6 py-4">
        <div class="text-gray-800 font-semibold">
            Admin Panel | <?= htmlspecialchars($user['name'] ?? current_user()['name']) ?>
        </div>
        
        <a href="/hms/modules/auth/logout.php" 
           class="text-gray-600 hover:text-gray-800 font-medium transition duration-200">
            🚪 Logout
        </a>
    </div>
</header>
