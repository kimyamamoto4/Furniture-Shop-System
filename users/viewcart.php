<?php
// users/viewcart.php - static client-side view cart page
session_start();

// set current page for sidebar highlighting
$current = basename($_SERVER['PHP_SELF']);

// page header variables for layout
$page_title = 'View Cart';
$page_subtitle = 'Review items before checkout';
$page_actions = '';

// include layout after page variables
require_once __DIR__ . '/include/layout.php';

?>

<div class="container">
	<div class="card-stub">
		<h2 style="margin-top:0">Your Cart</h2>
		<p class="muted">Items you added from Browse Furniture are stored locally in your browser. Edit quantities or archive items here before checkout.</p>

		<div id="cart-area"></div>

		<div id="cart-actions" style="margin-top:12px;display:flex;gap:8px">
			<button id="clear-cart" class="btn btn-outline-secondary">Clear Cart</button>
			<button id="go-checkout" class="btn btn-primary">Proceed to Checkout</button>
		</div>
	</div>
</div>

<script>
(function(){
	var userId = '<?php echo $_SESSION['user_id'] ?? 'guest'; ?>';
	var cartKey = 'cart_' + userId;
	
	function fmt(n){ return '₱'+Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:2}); }
	function loadCart(){
		var c = {};
		try{ c = JSON.parse(localStorage.getItem(cartKey) || '{}'); }catch(e){ c = {}; }
		return c;
	}
	function saveCart(c){ localStorage.setItem(cartKey, JSON.stringify(c)); }
	var archivedCartKey = 'archivedCart_' + userId;
	function loadArchivedCart(){ var c = {}; try{ c = JSON.parse(localStorage.getItem(archivedCartKey) || '{}'); }catch(e){ c = {}; } return c; }
	function saveArchivedCart(c){ localStorage.setItem(archivedCartKey, JSON.stringify(c)); }
	function render(){
		var cart = loadCart();
		var keys = Object.keys(cart);
		var area = document.getElementById('cart-area');
		if (!area) return;
		if (!keys.length){
			area.innerHTML = '<div class="small-card">Your cart is empty. Browse products to add items.</div>';
			// disable proceed button when cart is empty
			var goBtn = document.getElementById('go-checkout'); if (goBtn){ goBtn.classList.add('disabled'); goBtn.setAttribute('disabled','disabled'); }
			return;
		}
		var total = 0;
		var html = '<div style="display:flex;flex-direction:column;gap:12px">';
		keys.forEach(function(k){
			var it = cart[k] || {};
			total += (parseFloat(it.price||0) * (parseInt(it.qty||1)));
			html += '<div style="display:flex;align-items:center;gap:12px;background:#fff;padding:12px;border-radius:8px">'
				+ '<div style="width:86px;height:86px;background:#f6f7f8;border-radius:8px;overflow:hidden">'+(it.filename?'<img src="'+(<?php echo json_encode($basePath . '/../assets'); ?>)+'/images/'+(String(it.filename).replace(/^\/+/, ''))+'" style="width:100%;height:100%;object-fit:cover">':'')+'</div>'
				+ '<div style="flex:1">'
				+ '<div style="font-weight:700">'+(it.title||'Item')+'</div>'
				+ '<div style="color:#27ae60;font-weight:700">'+fmt(it.price)+'</div>'
				+ '<div style="margin-top:8px">Qty: <input data-id="'+k+'" type="number" min="1" value="'+(it.qty||1)+'" style="width:72px" class="cart-qty"></div>'
				+ '</div>'
				+ '<div style="text-align:right">'
				+ '<div style="font-weight:700">'+fmt((it.price||0)*(it.qty||1))+'</div>'
				+ '<div style="margin-top:8px"><button data-id="'+k+'" class="btn btn-sm btn-outline-secondary archive-item">Archive</button></div>'
				+ '</div>'
				+ '</div>';
		});
		html += '<div style="text-align:right;margin-top:8px;font-weight:700">Grand Total: '+fmt(total)+'</div>';
		html += '</div>';
		area.innerHTML = html;

		// ensure cart actions are visible when viewing cart
		var actions = document.getElementById('cart-actions'); if (actions) actions.style.display = '';

		// wire events - archive instead of delete
		document.querySelectorAll('.archive-item').forEach(function(b){ b.addEventListener('click', function(){ 
			var id = this.getAttribute('data-id'); 
			var cart = loadCart(); 
			var archivedCart = loadArchivedCart();
			// Move item to archived cart
			if (cart[id]) {
				archivedCart[id] = cart[id];
				archivedCart[id].archivedAt = new Date().toISOString();
				saveArchivedCart(archivedCart);
				delete cart[id];
				saveCart(cart);
			}
			render(); 
		}); });
		document.querySelectorAll('.cart-qty').forEach(function(inp){ inp.addEventListener('change', function(){ var id = this.getAttribute('data-id'); var v = parseInt(this.value) || 1; var cart = loadCart(); if (cart[id]) cart[id].qty = v; saveCart(cart); render(); }); });

		// ensure proceed button is enabled when cart has items
		var goBtn2 = document.getElementById('go-checkout'); if (goBtn2){ goBtn2.classList.remove('disabled'); goBtn2.removeAttribute('disabled'); }
	}

	document.getElementById('clear-cart').addEventListener('click', function(){ localStorage.removeItem(cartKey); render(); });
document.getElementById('go-checkout').addEventListener('click', function(){
	var cart = loadCart(); var keys = Object.keys(cart);
	if (!keys.length){
		// show inline warning above cart area
		var area = document.getElementById('cart-area');
		if (area){
			var alert = document.createElement('div');
			alert.className = 'alert alert-warning';
			alert.innerText = 'You need to add a product first.';
			area.insertAdjacentElement('afterbegin', alert);
			// auto-remove after 3.5s
			setTimeout(function(){ try{ alert.parentNode && alert.parentNode.removeChild(alert); }catch(e){} }, 3500);
		} else {
			alert('You need to add a product first.');
		}
		return;
	}
	// show Terms & Conditions modal first; proceed only after acceptance
	if (typeof showTermsModal === 'function') {
		showTermsModal(function(){ window.location.href = '<?php echo htmlspecialchars($basePath . '/checkout.php'); ?>'; });
	} else {
		window.location.href = '<?php echo htmlspecialchars($basePath . '/checkout.php'); ?>';
	}
});

	function showCheckoutForm(){
		var cart = loadCart();
		var keys = Object.keys(cart);
		var area = document.getElementById('cart-area');
		if (!area) return;

		var html = '';
		html += '<div class="small-card">';
		html += '<h3>Checkout Details</h3>';
		html += '<form id="checkout-form" enctype="multipart/form-data">';
		html += '<div style="display:flex;flex-direction:column;gap:8px">';
		html += '<label>Full name:<br><input type="text" name="fullname" id="fullname" class="form-control" required></label>';
		html += '<label>Address:<br><textarea name="address" id="address" class="form-control" rows="2" required></textarea></label>';
		html += '<label>Contact No.:<br><input type="text" name="contact" id="contact" class="form-control" required></label>';
		html += '<label>G-Cash Number:<br><input type="text" name="gcash" id="gcash" class="form-control"></label>';
		html += '<label>Reference Number:<br><input type="text" name="ref" id="ref" class="form-control"></label>';
		html += '<label>Screenshot / Proof (optional):<br><input type="file" name="proof" id="proof" accept="image/*"></label>';
		html += '</div>';

		// show products summary below
		html += '<hr><h4>Order Items</h4>';
		if (!keys.length){
			html += '<div>No items in cart.</div>';
		} else {
			html += '<div style="display:flex;flex-direction:column;gap:8px">';
			var total = 0;
			keys.forEach(function(k){
				var it = cart[k] || {};
				var qty = parseInt(it.qty||1);
				var price = parseFloat(it.price||0);
				total += qty * price;
				var thumb = it.filename ? (<?php echo json_encode($basePath . '/../assets'); ?>) + '/images/' + it.filename : '';
				html += '<div style="display:flex;align-items:center;gap:12px;background:#fff;padding:8px;border-radius:8px">'
					+ (thumb?'<div style="width:64px;height:64px;overflow:hidden;border-radius:6px"><img src="'+thumb+'" style="width:100%;height:100%;object-fit:cover"></div>':'')
					+ '<div style="flex:1">'
					+ '<div style="font-weight:700">'+(it.title||'Item')+'</div>'
					+ '<div style="color:#27ae60;font-weight:700">'+fmt(it.price)+'</div>'
					+ '<div style="color:#777;font-size:13px">Qty: '+qty+'</div>'
					+ '</div>'
					+ '<div style="text-align:right">'+fmt(qty*price)+'</div>'
					+ '</div>';
			});
			html += '<div style="text-align:right;font-weight:700;margin-top:6px">Grand Total: '+fmt(total)+'</div>';
			html += '</div>';
		}

		html += '<div style="margin-top:12px;display:flex;gap:8px">';
		html += '<button type="button" id="submit-order" class="btn btn-success">Order</button>';
		html += '<button type="button" id="cancel-checkout" class="btn btn-outline-secondary">Cancel</button>';
		html += '</div>';

		html += '</form>';
		html += '</div>';
	area.innerHTML = html;

	// hide cart actions (Clear/Proceed) while in checkout
	var actions = document.getElementById('cart-actions'); if (actions) actions.style.display = 'none';

	document.getElementById('cancel-checkout').addEventListener('click', function(){ render(); });

		document.getElementById('submit-order').addEventListener('click', function(){
			var fullname = document.getElementById('fullname').value.trim();
			var address = document.getElementById('address').value.trim();
			var contact = document.getElementById('contact').value.trim();
			// Validate required fields
			if (!fullname || !address || !contact){
				alert('Please fill in all required fields (Full Name, Address, Contact Number).');
				return;
			}

			// Simulate upload of proof image (if any) and order submission.
			// In a real app you'd POST to server using fetch/FormData.
			var proofInput = document.getElementById('proof');
			var proofName = proofInput && proofInput.files && proofInput.files[0] ? proofInput.files[0].name : '';

			// Build simple order summary
			var cartNow = loadCart();
			var order = {
				fullname: fullname,
				address: address,
				contact: contact,
				gcash: document.getElementById('gcash').value.trim(),
				reference: document.getElementById('ref').value.trim(),
				proof: proofName,
				items: cartNow,
				placed_at: new Date().toISOString()
			};

			// Save order details and clear cart, then redirect to checkout
			localStorage.setItem('lastOrder', JSON.stringify(order));
			localStorage.removeItem(cartKey);

			// Redirect to checkout page to complete the order
			window.location.href = '<?php echo htmlspecialchars($basePath . '/checkout.php'); ?>';
		});
	}

	function showSavedOrder(){
		var raw = localStorage.getItem('lastOrder');
		if (!raw){ alert('No saved order found.'); return; }
		var order = {};
		try{ order = JSON.parse(raw); }catch(e){ order = {}; }
		var area = document.getElementById('cart-area');
		if (!area) return;
		var html = '<div class="small-card"><h3>Saved Order</h3>';
		html += '<div><strong>Name:</strong> '+(order.fullname||'')+'</div>';
		html += '<div><strong>Contact:</strong> '+(order.contact||'')+'</div>';
		html += '<div><strong>Address:</strong> '+(order.address||'')+'</div>';
		if (order.proof) html += '<div><strong>Proof:</strong> '+order.proof+'</div>';
		html += '<hr><h4>Items</h4>';
		var items = order.items || {};
		var keys = Object.keys(items);
		if (!keys.length) html += '<div>No items</div>'; else {
			html += '<ul>';
			keys.forEach(function(k){ var it = items[k]||{}; html += '<li>'+ (it.title||'') + ' x ' + (it.qty||1) + ' - ' + fmt((it.price||0)*(it.qty||1)) + '</li>'; });
			html += '</ul>';
		}
		html += '<div style="margin-top:8px"><button id="back-to-cart" class="btn btn-outline-secondary">Back</button></div>';
		html += '</div>';
		area.innerHTML = html;
		document.getElementById('back-to-cart').addEventListener('click', function(){ render(); });
	}

	render();
})();
</script>

	<?php // include terms modal so users must accept terms before proceeding to checkout
	include __DIR__ . '/terms_and_condition.php';

	layout_footer();
