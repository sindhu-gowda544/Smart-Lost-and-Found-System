<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'lost_found_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Upload Config
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// Categories
define('CATEGORIES', [
    'all'          => '🔍 All',
    'electronics'  => '💻 Electronics',
    'jewelry'      => '💍 Jewelry',
    'clothing'     => '👕 Clothing',
    'bags'         => '👜 Bags',
    'documents'    => '📄 Documents',
    'keys'         => '🔑 Keys',
    'pets'         => '🐾 Pets',
    'wallet'       => '👛 Wallet',
    'glasses'      => '👓 Glasses',
    'sports'       => '⚽ Sports',
    'other'        => '📦 Other',
]);

// Helper: Category icon
function getCategoryIcon($cat) {
    $icons = [
        'electronics' => '💻', 'jewelry' => '💍', 'clothing' => '👕',
        'bags' => '👜', 'documents' => '📄', 'keys' => '🔑',
        'pets' => '🐾', 'wallet' => '👛', 'glasses' => '👓',
        'sports' => '⚽', 'other' => '📦'
    ];
    return $icons[$cat] ?? '📦';
}

// Helper: Time ago
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d > 7) return $ago->format('M j, Y');
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}
