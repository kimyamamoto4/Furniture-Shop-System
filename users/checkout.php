<?php
// users/checkout.php - checkout form that reads client-side cart and simulates order submission

// page header variables for layout (must be set before including layout)
$page_title = 'Checkout';
$page_subtitle = 'Review your items and proceed to payment';
$page_actions = '';
require_once __DIR__ . '/include/layout.php';
?>

<div class="container-fluid">
	<div class="card-stub">
		<h2 style="margin-top:0">Checkout</h2>
		<p>Review your items and fill in the details below to place your order.</p>

		<div id="checkout-area"></div>

	</div>
</div>

<!-- Order placed modal -->
<div class="modal fade" id="orderPlacedModal" tabindex="-1" role="dialog" aria-labelledby="orderPlacedModalTitle" aria-hidden="true">
	<div class="modal-dialog modal-sm modal-dialog-centered" role="document">
		<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="orderPlacedModalTitle">Thank you — Order Submitted</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
					<div class="modal-body" id="orderPlacedModalBody">
						<p>Your order has been submitted. Thank you!</p>
					</div>
			<div class="modal-footer">
				<a href="<?php echo htmlspecialchars($basePath . '/viewcart.php'); ?>" class="btn btn-outline-secondary">Back to Cart</a>
				<a href="<?php echo htmlspecialchars($basePath . '/browse-furniture.php'); ?>" class="btn btn-primary">Continue Shopping</a>
			</div>
		</div>
	</div>
</div>

<script>
(function(){
	var userId = '<?php echo $_SESSION['user_id'] ?? 'guest'; ?>';
	var cartKey = 'cart_' + userId;
	
	function fmt(n){ return '₱'+Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:2}); }
	function loadCart(){ var c = {}; try{ c = JSON.parse(localStorage.getItem(cartKey) || '{}'); }catch(e){ c = {}; } return c; }

	var area = document.getElementById('checkout-area');
	if (!area) return;

	function calculateCartTotal(){
		var c = loadCart(); var s = 0;
		Object.keys(c).forEach(function(k){ var it = c[k]||{}; s += (parseFloat(it.price||0) * (parseInt(it.qty||1))); });
		return s;
	}

	function renderForm(){
		var cart = loadCart();
		var keys = Object.keys(cart);
		var html = '';
		html += '<form id="checkout-form" enctype="multipart/form-data" action="process_order.php" method="POST">';
		html += '<input type="hidden" name="cart_data" id="cart_data" value="">';
		html += '<div class="row">';
		html += '<div class="col-md-7">';
		html += '<div class="form-group"><label>Full name</label><input type="text" name="fullname" id="fullname" class="form-control" placeholder="Juan Dela Cruz" required></div>';
		html += '<div class="form-group"><label>Address</label><textarea name="address" id="address" class="form-control" rows="3" placeholder="House no., Street, Barangay, City" required></textarea></div>';
		html += '<div class="form-row">';
		html += '<div class="form-group col-md-6"><label>Contact No.</label><input type="tel" name="contact" id="contact" class="form-control" placeholder="0917XXXXXXX" required></div>';
		html += '<div class="form-group col-md-6"><label>G-Cash Number</label><input type="text" name="gcash" id="gcash" class="form-control" placeholder="09XXXXXXXXX"></div>';
		html += '</div>';
		html += '<div class="form-group"><label>Reference Number</label><input type="text" name="ref" id="ref" class="form-control" placeholder="GCash Reference / Transaction ID"></div>';
		html += '<div class="form-group"><label>Screenshot / Proof (optional)</label><input type="file" name="proof" id="proof" accept="image/*" class="form-control-file"></div>';
		html += '</div>';

		html += '<div class="col-md-5">';
		html += '<h4>Order Items</h4>';
		if (!keys.length){
			html += '<div class="small-card">No items in cart. Add products from Browse Furniture.</div>';
		} else {
			var total = calculateCartTotal();
			html += '<ul class="list-group">';
			keys.forEach(function(k){
				var it = cart[k] || {};
				var qty = parseInt(it.qty||1);
				var price = parseFloat(it.price||0);
				var thumb = '';
				if (it.filename) {
					var fn = it.filename.replace(/^\/+/, '');
					thumb = (<?php echo json_encode($basePath . '/../assets'); ?>) + '/images/' + fn;
				}
				html += '<li class="list-group-item d-flex align-items-center">'
					+ (thumb?'<div class="mr-3" style="width:56px;height:56px;overflow:hidden;border-radius:6px"><img src="'+thumb+'" style="width:100%;height:100%;object-fit:cover"></div>':'')
					+ '<div class="flex-grow-1">'
					+ '<div class="font-weight-bold">'+(it.title||'Item')+'</div>'
					+ '<div class="text-success">'+fmt(it.price)+'</div>'
					+ '<div class="text-muted small">Qty: '+qty+'</div>'
					+ '</div>'
					+ '<div class="font-weight-bold">'+fmt(qty*price)+'</div>'
					+ '</li>';
			});
			html += '</ul>';
			html += '<div class="mt-3 text-right font-weight-bold">Grand Total: '+fmt(total)+'</div>';

			// Payment options
			html += '<div style="margin-top:12px">';
			html += '<label><strong>Payment Type</strong><br>';
			html += '<select id="payment-type" class="form-control form-control-sm" style="width:240px">';
			html += '<option value="downpayment">50% Downpayment</option>';
			html += '<option value="full">Full Payment</option>';
			html += '</select>';
			html += '</label>';
			html += '<div style="margin-top:8px"><strong>Amount to pay:</strong> <span id="payment-amount">'+fmt(total*0.5)+'</span></div>';
			html += '<input type="hidden" id="cart-grand-total" value="'+(total)+'">';
			html += '</div>';
		}
		html += '<div class="mt-3 d-flex justify-content-between">';
		html += '<div></div>';
		html += '<div><button type="button" id="place-order" class="btn btn-success">Place Order</button> <a href="<?php echo htmlspecialchars($basePath . '/viewcart.php'); ?>" class="btn btn-outline-secondary">Back to Cart</a></div>';
		html += '</div>';
		html += '</div>'; // right column
		html += '</div>'; // row
		html += '</form>';

		area.innerHTML = html;

		// attach handlers after DOM is inserted
		var paymentTypeEl = document.getElementById('payment-type');
		function recalcPaymentDisplay(){
			var totalEl = document.getElementById('cart-grand-total');
			var total = totalEl ? parseFloat(totalEl.value) || 0 : calculateCartTotal();
			var pt = paymentTypeEl ? paymentTypeEl.value : 'full';
			var amount = pt === 'downpayment' ? total * 0.5 : total;
			var el = document.getElementById('payment-amount'); if (el) el.textContent = fmt(amount);
		}
		if (paymentTypeEl) paymentTypeEl.addEventListener('change', recalcPaymentDisplay);
		// ensure correct initial display
		recalcPaymentDisplay();

		document.getElementById('place-order').addEventListener('click', function(e){
			e.preventDefault();
			
			var fullname = document.getElementById('fullname').value.trim();
			var address = document.getElementById('address').value.trim();
			var contact = document.getElementById('contact').value.trim();
			if (!fullname || !address || !contact){
				alert('Please fill in all required fields.');
				return;
			}

			// Set cart data in hidden field
			document.getElementById('cart_data').value = JSON.stringify(loadCart());
			
			var form = document.getElementById('checkout-form');
			var fd = new FormData(form);
			
			// Add payment type from the selector
			var paymentType = document.getElementById('payment-type') ? document.getElementById('payment-type').value : 'full';
			fd.append('payment_type', paymentType);

			// Disable submit button to prevent double submission
			var submitBtn = document.getElementById('place-order');
			submitBtn.disabled = true;
			submitBtn.textContent = 'Processing...';

			fetch('process_order.php', {
				method: 'POST',
				body: fd
			}).then(function(res){ return res.json(); }).then(function(data){
				if (data && data.success){
					// Clear cart on successful order
					localStorage.removeItem(cartKey);
					
					// Show success message
					document.getElementById('orderPlacedModalBody').innerHTML = 
						'<p>' + data.message + '</p>';
					
					// Show modal or fallback display
					if (window.jQuery && typeof jQuery('#orderPlacedModal').modal === 'function'){
						jQuery('#orderPlacedModal').modal('show');
					} else if (typeof bootstrap !== 'undefined' && bootstrap.Modal){
						var m = new bootstrap.Modal(document.getElementById('orderPlacedModal'));
						m.show();
					} else {
						area.innerHTML = '<div class="small-card"><h3>Thank you — Order Submitted</h3><p>' + data.message + '</p><div style="margin-top:12px"><a href="<?php echo htmlspecialchars($basePath . '/viewcart.php'); ?>" class="btn btn-outline-secondary">Back to Cart</a> <a href="<?php echo htmlspecialchars($basePath . '/browse-furniture.php'); ?>" class="btn btn-primary">Continue Shopping</a></div></div>';
					}
				} else {
					alert('Failed to place order: ' + (data.message || 'Unknown error'));
					submitBtn.disabled = false;
					submitBtn.textContent = 'Place Order';
				}
			}).catch(function(err){
				alert('Network or server error placing order.');
				submitBtn.disabled = false;
				submitBtn.textContent = 'Place Order';
			});
		});
	}

	renderForm();
})();
</script>

<?php
layout_footer();
?>
