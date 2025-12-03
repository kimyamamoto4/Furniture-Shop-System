<?php
// terms_and_condition.php
// Reusable Terms & Conditions modal. Include this file where you need the modal
// and call showTermsModal(callback) to display it. The callback will be called
// when the user accepts the terms.

if (session_status() === PHP_SESSION_NONE) session_start();
// $basePath may be set by layout.php; fall back to relative path
if (!isset($basePath)) {
		$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}

?>

<!-- Terms & Conditions Modal -->
<div id="termsModal" class="modal" tabindex="-1" role="dialog" aria-hidden="true" style="display:none;">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Terms &amp; Conditions</h5>
				<button type="button" class="close" aria-label="Close" onclick="closeTermsModal()">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body" id="termsModalBody" style="max-height:60vh; overflow:auto;">
				<p>By proceeding with your purchase, you agree to the following Terms &amp; Conditions:</p>

				<h4>1. Orders &amp; Availability</h4>
				<p>All furniture items are subject to availability.</p>
				<p>Placing an item in your cart does not guarantee availability until the order is confirmed.</p>
				<p>Custom orders may require additional processing and confirmation.</p>

				<h4>2. Pricing &amp; Payment</h4>
				<p>Prices are displayed in your selected currency and include applicable taxes unless stated otherwise.</p>
				<p>Payment must be made in full at checkout using the available payment methods.</p>
				<p>Romero Furniture Shop reserves the right to update prices at any time before purchase confirmation.</p>

				<!-- Delivery & Shipping section removed per request -->

				<h4>3. Returns &amp; Exchanges</h4>
				<p>Returns are only accepted within 3 days of delivery for unused and undamaged items.</p>
				<p>Custom or personalized furniture orders are non-refundable unless defective.</p>
				<p>Customers are responsible for return shipping costs unless the item arrived damaged or incorrect.</p>

				<h4>4. Warranty</h4>
				<p>All products come with a [X months/years] warranty against manufacturing defects.</p>
				<p>Damage caused by misuse, improper handling, or natural wear and tear is not covered.</p>

				<h4>5. Liability</h4>
				<p>Romero Furniture Shop is not responsible for damages caused by improper assembly, misuse, or failure to follow product instructions.</p>
				<p>Liability is limited to the value of the purchased product.</p>

				<h4>6. Order Cancellation</h4>
				<p>Orders cannot be cancelled after submission. Custom orders and accepted orders are non-cancellable due to the bespoke nature and materials procurement; please contact Romero Furniture Shop for assistance if there is an issue with your order.</p>

				<h4>7. Privacy &amp; Security</h4>
				<p>Customer information will only be used for order processing and communication.</p>
				<p>Payment details are handled securely and not stored by Romero Furniture Shop.</p>
			</div>
			<div class="modal-footer">
				<label style="flex:1; font-size:0.9rem;">
					<input type="checkbox" id="termsAcceptCheckbox"> I have read and agree to the Terms &amp; Conditions
				</label>
				<button type="button" class="btn btn-secondary" onclick="closeTermsModal()">Close</button>
				<button type="button" id="termsAcceptBtn" class="btn btn-primary" onclick="acceptTerms()" disabled>Accept</button>
			</div>
		</div>
	</div>
</div>

<style>
/* Minimal modal styles to work without Bootstrap; Bootstrap markup is used but these
	 styles ensure basic functionality if Bootstrap is missing. If you already include
	 Bootstrap, these rules are harmless overrides. */
#termsModal.modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%;
	background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1050; }
#termsModal .modal-dialog { max-width: 900px; margin: 1rem; }
#termsModal .modal-content { background: #fff; border-radius: 4px; overflow: hidden; }
#termsModal .modal-header, #termsModal .modal-footer { padding: 0.75rem 1rem; display:flex; align-items:center; }
#termsModal .modal-body { padding: 1rem; }
#termsModal .close { background: none; border: none; font-size: 1.25rem; }
#termsAcceptCheckbox { margin-right: 0.5rem; }
#termsModal label { margin: 0; }

/* Small responsive tweak */
@media (max-width:576px) { #termsModal .modal-dialog { max-width: 95%; } }
</style>

<script>
// Expose functions: showTermsModal(callback), closeTermsModal(), acceptTerms()
(function(){
	var modal = document.getElementById('termsModal');
	var checkbox = document.getElementById('termsAcceptCheckbox');
	var acceptBtn = document.getElementById('termsAcceptBtn');
	var acceptCallback = null;

	function showTermsModal(cb) {
		acceptCallback = typeof cb === 'function' ? cb : null;
		if (modal) {
			modal.style.display = 'flex';
			checkbox.checked = false;
			acceptBtn.disabled = true;
		}
	}

	function closeTermsModal() {
		if (modal) modal.style.display = 'none';
	}

	function acceptTerms() {
		// dispatch a custom event on document for other scripts to listen to
		var event = new CustomEvent('termsAccepted', { detail: { acceptedAt: Date.now() } });
		document.dispatchEvent(event);
		if (acceptCallback) try { acceptCallback(); } catch(e){ console.error(e); }
		closeTermsModal();
	}

	// wire up checkbox change
	if (checkbox) checkbox.addEventListener('change', function(){ acceptBtn.disabled = !this.checked; });

	// expose to global scope
	window.showTermsModal = showTermsModal;
	window.closeTermsModal = closeTermsModal;
	window.acceptTerms = acceptTerms;
})();
</script>
