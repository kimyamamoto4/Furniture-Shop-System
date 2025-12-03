
<?php
// sidebar.php - vertical navigation for user area
// expects $current to be set to the current filename (e.g. 'browse.php')
if (session_status() === PHP_SESSION_NONE) session_start();
// $basePath is provided by the including layout.php; fall back to computed path if absent
if (!isset($basePath)) {
	$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}

// Admin and Staff get a different set of menu items
if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'staff'])):
?>
<nav class="nav-main" aria-label="Admin navigation">
	<a href="<?php echo htmlspecialchars($basePath . '/dashboard.php'); ?>" class="<?php echo isset($current) && $current === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
	<a href="<?php echo htmlspecialchars($basePath . '/inventory.php'); ?>" class="<?php echo isset($current) && $current === 'inventory.php' ? 'active' : ''; ?>"><i class="fa fa-boxes"></i> Inventory</a>
    <a href="<?php echo htmlspecialchars($basePath . '/customer_payments.php'); ?>" class="<?php echo isset($current) && $current === 'customer_payments.php' ? 'active' : ''; ?>"><i class="fa fa-credit-card"></i> Customer Payments</a>
    <a href="<?php echo htmlspecialchars($basePath . '/custom_order.php'); ?>" class="<?php echo isset($current) && $current === 'custom_order.php' ? 'active' : ''; ?>"><i class="fa fa-pencil-ruler"></i> Custom Requests</a>
	<?php if ($_SESSION['role'] === 'admin'): ?>
	<a href="<?php echo htmlspecialchars($basePath . '/accounts.php'); ?>" class="<?php echo isset($current) && $current === 'accounts.php' ? 'active' : ''; ?>"><i class="fa fa-users-cog"></i> Accounts</a>
	<?php endif; ?>
	<a href="<?php echo htmlspecialchars($basePath . '/profile.php'); ?>" class="<?php echo isset($current) && $current === 'profile.php' ? 'active' : ''; ?>"><i class="fa fa-user"></i> Profile Settings</a>
	<hr>
	<a href="<?php echo htmlspecialchars($basePath . '/../logout.php'); ?>"><i class="fa fa-sign-out-alt"></i> Logout</a>
</nav>
<?php else: ?>
<nav class="nav-main" aria-label="Main navigation">
	<a href="<?php echo htmlspecialchars($basePath . '/dashboard.php'); ?>" class="<?php echo isset($current) && $current === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
	<a href="<?php echo htmlspecialchars($basePath . '/browse-furniture.php'); ?>" class="<?php echo isset($current) && in_array($current, ['browse.php','browse-furniture.php']) ? 'active' : ''; ?>"><i class="fa fa-shopping-bag"></i> Browse Furniture</a>
	<a href="<?php echo htmlspecialchars($basePath . '/orders.php'); ?>" class="<?php echo isset($current) && $current === 'orders.php' ? 'active' : ''; ?>"><i class="fa fa-receipt"></i> My Orders</a>
	<a href="<?php echo htmlspecialchars($basePath . '/profile.php'); ?>" class="<?php echo isset($current) && $current === 'profile.php' ? 'active' : ''; ?>"><i class="fa fa-cog"></i> Profile Settings</a>
	<a href="<?php echo htmlspecialchars($basePath . '/custom_request.php'); ?>" class="<?php echo isset($current) && $current === 'custom_request.php' ? 'active' : ''; ?>"><i class="fa fa-pencil-ruler"></i> My Custom Requests</a>
	<hr>
	<a href="<?php echo htmlspecialchars($basePath . '/../logout.php'); ?>"><i class="fa fa-sign-out-alt"></i> Logout</a>
</nav>
<?php endif; ?>
