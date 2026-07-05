<?php
// Flash Message System

function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function show_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        $type = $flash['type'];
        $message = $flash['message'];
        
        $colors = [
            'success' => 'bg-green-50 border-green-200 text-green-700',
            'error' => 'bg-red-50 border-red-200 text-red-700',
            'warning' => 'bg-yellow-50 border-yellow-200 text-yellow-700',
            'info' => 'bg-blue-50 border-blue-200 text-blue-700'
        ];
        
        $icons = [
            'success' => '✓',
            'error' => '✗',
            'warning' => '⚠',
            'info' => 'ℹ'
        ];
        
        $colorClass = $colors[$type] ?? $colors['info'];
        $icon = $icons[$type] ?? $icons['info'];
        
        echo '<div class="' . $colorClass . ' border px-4 py-3 rounded-lg mb-6 flex items-center" role="alert">';
        echo '<span class="mr-2 text-lg">' . $icon . '</span>';
        echo '<span>' . htmlspecialchars($message) . '</span>';
        echo '<button type="button" class="ml-auto" onclick="this.parentElement.remove()">';
        echo '<span class="text-2xl leading-none">&times;</span>';
        echo '</button>';
        echo '</div>';
        
        unset($_SESSION['flash']);
    }
}
