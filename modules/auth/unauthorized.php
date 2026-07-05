<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Unauthorized</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-teal-50 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-lg shadow-lg p-8 text-center">
            <div class="text-6xl text-red-500 mb-4">🚫</div>
            <h1 class="text-4xl font-bold text-gray-800 mb-2">403</h1>
            <h2 class="text-xl font-semibold text-gray-700 mb-4">Access Denied</h2>
            <p class="text-gray-600 mb-8">You are not authorized to view this page.</p>
            
            <div class="space-y-3">
                <a 
                    href="/hms/modules/dashboard/index.php" 
                    class="block w-full bg-teal-600 hover:bg-teal-700 text-white font-semibold py-3 px-4 rounded-lg transition duration-200"
                >
                    Back to Dashboard
                </a>
                
                <a 
                    href="/hms/modules/auth/logout.php" 
                    class="block w-full bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 px-4 rounded-lg transition duration-200"
                >
                    Logout
                </a>
            </div>
        </div>
    </div>
</body>
</html>
