
<?php
// layout.php - prints the page header, sidebar include and provides a footer function

// Ensure session is started before any HTML output so header/session use works reliably
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// compute a sane assets URL relative to the currently executed script
$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$assets = $basePath . '/../assets';

?><!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard'; ?></title>

	<!-- Bootstrap 4 (CDN) -->
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/css/bootstrap.min.css">
	<!-- Font Awesome for icons -->
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
	<!-- Google Fonts: Poppins -->
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
	<!-- Project stylesheet (relative) -->
	<link rel="stylesheet" href="<?php echo htmlspecialchars($assets); ?>/css/style.css">

	<style>
		/* Minimal layout styles to reproduce vertical sidebar + content */
		:root { --header-height:64px; --sidebar-width:260px; /* coffee theme */ --sidebar-bg:#2f2a24; --sidebar-fore:#f3e9e0; --accent:#a97455; --muted:#7b6b61; --divider:rgba(0,0,0,0.06); }
		body { background:#f6f7f8; font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial; }
		.app { display:flex; min-height:calc(100vh - var(--header-height)); margin-top:var(--header-height); margin-left:var(--sidebar-width); }
		.sidebar { width:var(--sidebar-width); background:var(--sidebar-bg); color:var(--sidebar-fore); position:fixed; top:0; left:0; bottom:0; z-index:800; display:flex; flex-direction:column; }
		.sidebar .brand { height:var(--header-height); display:flex; align-items:center; padding:0 24px; font-weight:700; font-size:1.1rem; color:var(--sidebar-fore); gap:10px; }
		.sidebar hr { margin:0; border:0; border-top:1px solid rgba(255,255,255,0.03); }
		.nav-main { margin-top:8px; padding-top:16px; }
		.nav-main a { display:flex; align-items:center; gap:12px; color:var(--sidebar-fore); padding:10px 20px; text-decoration:none; }
		.nav-main a:hover, .nav-main a.active { background:linear-gradient(90deg, rgba(169,116,85,0.12), rgba(169,116,85,0.06)); color:var(--sidebar-fore); }
		.main { padding:24px; padding-left:32px; flex:1 1 auto; }
		.topbar { position:fixed; top:0; left:var(--sidebar-width); right:0; height:var(--header-height); display:flex; align-items:center; justify-content:space-between; background:linear-gradient(180deg,#fff,#fbf8f6); border-bottom:1px solid var(--divider); padding:12px 24px; z-index:1000; }
		.card-stub { background:#fff; border-radius:8px; padding:18px; box-shadow:0 6px 18px rgba(16,24,40,0.04); }
		.small-card { background:#fff; border-radius:8px; padding:14px; box-shadow:0 1px 2px rgba(16,24,40,0.04); margin-bottom:16px; }
		@media (max-width: 800px) {
			/* On small screens, stack topbar above the sidebar */
			.topbar { left:0; right:0; }
			.sidebar { position:relative; top:auto; left:auto; width:100%; height:auto; z-index:600; }
			.app { margin-left:0; margin-top:var(--header-height); }
			.topbar { padding:8px 12px; }
		}
	</style>
</head>
<body>
<?php
$loggedName = '';
if (!empty($_SESSION['username'])) {
	$loggedName = $_SESSION['username'];
} elseif (!empty($_SESSION['first_name'])) {
	$loggedName = $_SESSION['first_name'];
}
?>
<div class="topbar">
	<div style="display:flex;align-items:center;gap:12px">
		<div style="font-weight:600;color:#22303b">Welcome<?php echo $loggedName ? ', '.htmlspecialchars($loggedName) : ''; ?></div>
	</div>
	<div style="display:flex;align-items:center;gap:18px">
		<?php // cart dropdown: shows items from client-side cart (localStorage) - hidden for admin and staff ?>
		<?php if (empty($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff'])): ?>
		<div class="dropdown">
			<a href="#" id="cartToggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Cart" style="color:#22303b"><i class="fa fa-shopping-cart fa-lg"></i></a>
			<div class="dropdown-menu dropdown-menu-right p-3" id="cartDropdown" style="min-width:320px;max-width:380px">
				<div id="cartItemsContainer">
					<div class="text-muted">Your cart is empty.</div>
				</div>
				<div class="dropdown-divider"></div>
				<div style="display:flex;gap:8px;justify-content:flex-end;align-items:center">
					<a href="<?php echo htmlspecialchars($basePath . '/viewcart.php'); ?>" class="btn btn-sm btn-outline-secondary">View Cart</a>
				</div>
			</div>
		</div>
		<?php endif; ?>
		<div class="dropdown">
			<a href="#" id="userMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="color:#22303b;text-decoration:none;display:flex;align-items:center;gap:10px">
				<span style="width:36px;height:36px;background:#cfd8dc;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-weight:700">U</span>
				<span><?php echo $loggedName ? htmlspecialchars($loggedName) : 'Account'; ?></span>
				<i class="fa fa-caret-down"></i>
			</a>
			<div class="dropdown-menu dropdown-menu-right" aria-labelledby="userMenu" style="min-width:180px">
				<a class="dropdown-item" href="profile.php"><i class="fa fa-user mr-2"></i> Profile</a>
				<?php if (empty($_SESSION['role']) || $_SESSION['role'] === 'user'): ?>
				<a class="dropdown-item" href="orders.php"><i class="fa fa-box mr-2"></i> Orders</a>
				<?php endif; ?>
				<div class="dropdown-divider"></div>
				<a class="dropdown-item" href="<?php echo htmlspecialchars($basePath . '/../logout.php'); ?>"><i class="fa fa-sign-out-alt mr-2"></i> Logout</a>
			</div>
		</div>
	</div>
</div>

<div class="app">
	<aside class="sidebar">
		<div class="brand">
			<span style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;background:transparent;margin-right:10px;overflow:hidden">
				<img src="<?php echo htmlspecialchars($assets); ?>/images/logo.png" alt="logo" style="width:120%;height:120%;object-fit:cover;display:block;transform:translateZ(0)">
			</span>
			<span style="font-size:1.05rem">Romero Furniture</span>
		</div>
		<hr>
		<?php
		// include the sidebar navigation from the same directory
		$sidebarFile = __DIR__ . '/sidebar.php';
		if (file_exists($sidebarFile)) {
			include $sidebarFile;
		} else {
			echo '<p style="padding:0 20px;color:#97aeb8">(sidebar missing)</p>';
		}
		?>
	</aside>

	<main class="main" role="main">
		
		<!-- Page header (can be set by pages using $page_title and $page_actions) -->
		<header class="page-header" style="margin-bottom:18px;">
			<div style="display:flex;align-items:center;justify-content:space-between">
				<div>
					<h1 style="margin:0;font-size:32px;color:#222"><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard'; ?></h1>
					<?php if (!empty($page_subtitle)): ?>
						<div style="color:#65717a;margin-top:6px"><?php echo htmlspecialchars($page_subtitle); ?></div>
					<?php endif; ?>
				</div>
				<div>
					<?php if (!empty($page_actions)) { echo $page_actions; } ?>
				</div>
			</div>
		</header>
		<!-- Page content starts here. Caller should echo content then call layout_footer() -->

<?php

// footer renderer — call this at the end of your page to print closing tags and scripts
function layout_footer()
{
	// compute assets base again (function may be called from different file scope)
	$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
	$assets = $basePath . '/../assets';

	?>
		</main> <!-- /.main -->
	</div> <!-- /.app -->

	<!-- JS (placed at end for faster load) -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
	<script>
		// jQuery CDN fallback: try a local copy if CDN is blocked or unavailable
		if (typeof jQuery === 'undefined') {
			(function(){
				var s = document.createElement('script');
				s.src = '<?php echo htmlspecialchars($assets); ?>/js/jquery-3.6.4.min.js';
				s.onload = function(){ console.log('Loaded local jQuery fallback'); };
				s.onerror = function(){ console.error('Failed to load local jQuery fallback'); alert('jQuery failed to load from CDN and the local fallback. Some interactive features may not work.'); };
				document.head.appendChild(s);
			})();
		}
	</script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
	<script>
		// small interactive niceties
		$(function(){
			$('.nav-main a').on('click', function(){ $('.nav-main a').removeClass('active'); $(this).addClass('active'); });
		});

		// Populate cart dropdown from localStorage
		function renderHeaderCart(){
			var container = document.getElementById('cartItemsContainer');
			if (!container) return;
			var userId = '<?php echo $_SESSION['user_id'] ?? 'guest'; ?>';
			var cartKey = 'cart_' + userId;
			var cart = {};
			try { cart = JSON.parse(localStorage.getItem(cartKey) || '{}'); } catch(e){ cart = {}; }
			var keys = Object.keys(cart);
			if (!keys.length){
				container.innerHTML = '<div class="text-muted">Your cart is empty.</div>';
				return;
			}
			var html = '<div style="max-height:260px;overflow:auto;display:flex;flex-direction:column;gap:8px">';
			var total = 0;
			keys.forEach(function(k){
				var it = cart[k] || {};
				total += (parseFloat(it.price || 0) * (parseInt(it.qty || 1)));
				html += '<div style="display:flex;gap:8px;align-items:center">'
					+ '<div style="width:56px;height:56px;background:#f6f7f8;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;overflow:hidden">'
					+ (it.filename ? '<img src="'+ (<?php echo json_encode($assets); ?>) +'/images/'+it.filename+'" style="width:100%;height:100%;object-fit:cover">' : '')
					+ '</div>'
					+ '<div style="flex:1"><div style="font-weight:700">'+(it.title||'Item')+'</div><div style="color:#27ae60;font-weight:700">₱'+Number(it.price||0).toLocaleString('en-PH',{minimumFractionDigits:2})+'</div></div>'
					+ '<div style="text-align:right">Qty: '+(it.qty||1)+'</div>'
					+ '</div>';
			});
			html += '<div style="border-top:1px dashed #eee;padding-top:8px;display:flex;justify-content:space-between;font-weight:700">'
				+ '<div>Total</div><div>₱'+Number(total).toLocaleString('en-PH',{minimumFractionDigits:2})+'</div></div>';
			html += '</div>';
			container.innerHTML = html;
		}

	// initialize on page load and when dropdown opens (only if cartToggle exists)
	document.addEventListener('DOMContentLoaded', function(){ if (document.getElementById('cartToggle')) renderHeaderCart(); });
	if (document.getElementById('cartToggle')) { $('#cartToggle').on('click', function(){ setTimeout(renderHeaderCart, 20); }); }
	// (Checkout button removed from dropdown on user's request)
	</script>
</body>
</html>
<?php
}

?>
