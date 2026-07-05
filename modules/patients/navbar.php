<?php $current_user = current_user(); ?>
<header class="bg-white shadow-sm border-b border-gray-200">
    <div class="flex justify-between items-center px-6 py-4">
        <div class="text-gray-800 font-semibold">
            <?= htmlspecialchars($current_user['name']) ?> 
            <span class="text-gray-500 text-sm">
                (<?= ucfirst($current_user['role']) ?>)
            </span>
        </div>
        
        <a href="/hms/modules/auth/logout.php" 
           class="text-gray-600 hover:text-gray-800 font-medium transition duration-200">
            🚪 Logout
        </a>
    </div>
</header>
