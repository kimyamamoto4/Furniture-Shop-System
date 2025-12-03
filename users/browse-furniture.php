<?php
// Redirect/alias page that includes the canonical browse content
session_start();
require_once __DIR__ . '/../config/database.php';

$current = basename($_SERVER['PHP_SELF']);

// page header values used by the shared layout
$page_title = 'Browse Furniture';
$page_subtitle = 'Explore our collection and add items to your cart or wishlist.';

// Fetch categories from database for the browse-content.php
$categories = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'active' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    error_log("Error fetching categories: " . $e->getMessage());
    $categories = [];
}

if (file_exists(__DIR__ . '/include/layout.php')) {
	include_once __DIR__ . '/include/layout.php';
}
if (file_exists(__DIR__ . '/include/browse-content.php')) {
	echo '<div class="container"><div class="user-dashboard"><section class="ud-content">';
	include __DIR__ . '/include/browse-content.php';
	echo '</section></div></div>';
}
// print footer scripts and closing tags from the shared layout
if (function_exists('layout_footer')) layout_footer();

