<?php
// users/custom_request.php - show a user's custom requests and allow adding approved items to cart
if (session_status() === PHP_SESSION_NONE) session_start();

// require layout and ensure user is logged in
$page_title = 'My Custom Requests';
$page_subtitle = 'Requests you submitted and their current status';
$current = basename($_SERVER['PHP_SELF']);
require_once __DIR__ . '/include/layout.php';
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['user_id'])) {
    echo '<div class="container"><div class="card-stub"><h5>Please login to view your custom requests.</h5></div></div>';
    layout_footer();
    exit;
}

$user_id = $_SESSION['user_id'];

// Get custom requests from database with order payment status
$mine = [];
try {
    $stmt = $pdo->prepare("SELECT 
        cr.*,
        o.id as order_id,
        o.total_amount,
        o.amount_paid,
        o.status as order_status
    FROM custom_requests cr
    LEFT JOIN orders o ON CONCAT('Custom: ', cr.category, 
        CASE WHEN cr.size != '' THEN CONCAT(' (', cr.size, ')') ELSE '' END) = 
        (SELECT title FROM order_items WHERE order_id = o.id LIMIT 1)
        AND o.user_id = cr.user_id
    WHERE cr.user_id = ? 
    ORDER BY cr.created_at DESC");
    $stmt->execute([$user_id]);
    $mine = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Error loading custom requests: " . $e->getMessage());
}

?>
<div class="container">
    <div class="card-stub" style="margin-top:18px">
        <h5 style="margin-top:0">My Custom Requests</h5>
        <?php if (empty($mine)): ?>
            <div class="text-muted">You haven't submitted any custom requests yet.</div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
                <?php foreach ($mine as $r): ?>
                    <div style="border:1px solid rgba(0,0,0,0.06);padding:12px;border-radius:8px;display:flex;gap:12px;align-items:flex-start">
                        <div style="width:120px;height:80px;border:1px solid #eee;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:6px">
                            <?php if (!empty($r['image'])): ?>
                                <img src="<?php echo htmlspecialchars('../' . $r['image']); ?>" style="max-width:100%;max-height:100%" alt="proof">
                            <?php else: ?>
                                <div class="text-muted" style="font-size:12px">No image</div>
                            <?php endif; ?>
                        </div>
                        <div style="flex:1">
                            <div style="display:flex;align-items:center;justify-content:space-between">
                                <div>
                                    <div style="font-weight:700"><?php echo htmlspecialchars($r['user_name'] ?? 'You'); ?></div>
                                    <div style="color:#777;font-size:13px"><?php echo htmlspecialchars('Custom: ' . ($r['category'] ?? 'Custom') . ($r['size'] ? ' (' . $r['size'] . ')' : '')); ?> — <?php echo htmlspecialchars($r['created_at']); ?></div>
                                </div>
                                <div style="text-align:right">
                                    <div style="font-weight:700;color:<?php echo ($r['status'] === 'approved' ? '#27ae60' : ($r['status'] === 'rejected' ? '#e74c3c' : '#f0ad4e')); ?>"><?php echo htmlspecialchars(ucfirst($r['status'])); ?></div>
                                </div>
                            </div>
                            <div style="margin-top:6px;color:#333">
                                <strong>Category:</strong> <?php echo htmlspecialchars($r['category']); ?>
                                <span style="margin-left:12px"><strong>Size:</strong> <?php echo htmlspecialchars($r['size']); ?></span>
                                <span style="margin-left:12px"><strong>Wood:</strong> <?php echo htmlspecialchars($r['wood']); ?></span>
                            </div>
                            <div style="margin-top:8px;color:#555;font-size:14px"><?php echo nl2br(htmlspecialchars($r['description'] ?? '')); ?></div>
                            
                            <?php
                            // Check if fully paid
                            $isFullyPaid = false;
                            if (!empty($r['order_id'])) {
                                $totalAmount = floatval($r['total_amount'] ?? 0);
                                $amountPaid = floatval($r['amount_paid'] ?? 0);
                                $isFullyPaid = ($amountPaid >= $totalAmount - 0.01); // 1 cent tolerance
                            }
                            ?>
                            
                            <div style="margin-top:8px;display:flex;gap:8px;align-items:center">
                                <button class="btn btn-sm btn-outline-secondary" type="button" onclick="viewRequest('<?php echo $r['id']; ?>')">View</button>
                                
                                <?php if (($r['status'] ?? '') === 'approved'): ?>
                                    <?php if ($isFullyPaid): ?>
                                        <button class="btn btn-sm btn-success" disabled title="Fully Paid">
                                            <i class="fa fa-check-circle"></i> Fully Paid
                                        </button>
                                    <?php elseif (!empty($r['order_id'])): ?>
                                        <button class="btn btn-sm btn-warning" disabled title="Payment in Progress">
                                            <i class="fa fa-clock"></i> Payment in Progress
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-primary" type="button" onclick="proceedToPayment('<?php echo $r['id']; ?>')">Add to Cart</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-secondary" disabled>Add to Cart</button>
                                <?php endif; ?>
                                
                                <?php if (!empty($r['order_id'])): ?>
                                    <small class="text-muted">
                                        Order #<?php echo htmlspecialchars($r['order_id']); ?> 
                                        - Paid: ₱<?php echo number_format($r['amount_paid'] ?? 0, 2); ?> 
                                        of ₱<?php echo number_format($r['total_amount'] ?? 0, 2); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- View modal -->
<div class="modal fade" id="crViewModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Custom Request</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="cr-view-body"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button id="cr-proceed-btn" type="button" class="btn btn-primary">Add to Cart</button>
      </div>
    </div>
  </div>
</div>

<script>
// embed user's requests for client interactions
var myRequests = <?php echo json_encode(array_values($mine)); ?> || [];

function findRequest(id){ return myRequests.find(function(r){ return r.id === id; }); }

function viewRequest(id){
    var r = findRequest(id);
    if (!r) return alert('Request not found');
    
    // Check payment status
    var totalAmount = parseFloat(r.total_amount || 0);
    var amountPaid = parseFloat(r.amount_paid || 0);
    var isFullyPaid = (amountPaid >= totalAmount - 0.01);
    var hasOrder = r.order_id ? true : false;
    
    var html = '';
    html += '<div class="row">';
    html += '<div class="col-md-5">';
    if (r.image){ html += '<img src="' + encodeURI('../' + r.image) + '" style="width:100%;border-radius:6px;">'; }
    html += '</div>';
    html += '<div class="col-md-7">';
    html += '<p><strong>Category:</strong> ' + (r.category || '') + '</p>';
    html += '<p><strong>Size:</strong> ' + (r.size || '') + '</p>';
    html += '<p><strong>Wood:</strong> ' + (r.wood || '') + '</p>';
    html += '<p><strong>Description:</strong><br>' + (r.description ? r.description.replace(/\n/g,'<br>') : '') + '</p>';
    if (r.status === 'approved'){
        html += '<hr>';
        html += '<p><strong>Price:</strong> ₱' + (r.price ? Number(r.price).toLocaleString('en-PH', {minimumFractionDigits:2}) : '0.00') + '</p>';
        html += '<p><strong>Admin Note:</strong><br>' + (r.admin_note ? r.admin_note.replace(/\n/g,'<br>') : '-') + '</p>';
        
        // Show payment status if order exists
        if (hasOrder) {
            html += '<hr>';
            html += '<p><strong>Order ID:</strong> ' + (r.order_id || '-') + '</p>';
            html += '<p><strong>Payment Status:</strong><br>';
            html += 'Paid: ₱' + amountPaid.toLocaleString('en-PH', {minimumFractionDigits:2}) + ' / ₱' + totalAmount.toLocaleString('en-PH', {minimumFractionDigits:2});
            if (isFullyPaid) {
                html += '<br><span class="badge badge-success">Fully Paid</span>';
            } else {
                html += '<br><span class="badge badge-warning">Partial Payment</span>';
            }
            html += '</p>';
        }
    }
    html += '</div>';
    html += '</div>';
    document.getElementById('cr-view-body').innerHTML = html;
    
    // set proceed button state
    var btn = document.getElementById('cr-proceed-btn');
    if (r.status === 'approved' && !hasOrder && !isFullyPaid) { 
        btn.style.display = ''; 
        btn.onclick = function(){ proceedToPayment(r.id); }; 
    } else { 
        btn.style.display = 'none'; 
    }

    // show bootstrap modal if available
    if (window.jQuery && typeof jQuery('#crViewModal').modal === 'function') {
        jQuery('#crViewModal').modal('show');
    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        var m = new bootstrap.Modal(document.getElementById('crViewModal'));
        m.show();
    } else {
        alert('Request details:\n' + (r.description || ''));
    }
}

function proceedToPayment(id){
    var r = findRequest(id);
    if (!r) return alert('Request not found');
    if (r.status !== 'approved') return alert('This request is not approved yet.');
    
    // Check if already has an order (already added to cart and ordered)
    if (r.order_id) return alert('You have already created an order for this request. Please check "My Orders" to make additional payments.');

    // Add to cart without terms modal, allow user to continue shopping
    addToCart();

    function addToCart(){
        // Get existing cart or create new one
        var userId = '<?php echo $_SESSION['user_id'] ?? 'guest'; ?>';
        var cartKey = 'cart_' + userId;
        var cart = {};
        try { 
            var existing = localStorage.getItem(cartKey);
            if (existing) cart = JSON.parse(existing);
        } catch(e) { 
            console.error(e); 
        }
        
        // Build custom request item
        var key = r.id;
        var title = 'Custom: ' + (r.category || 'Custom') + (r.size ? ' (' + r.size + ')' : '');
        var price = parseFloat(r.price || 0) || 0;

        // Normalize filename so checkout/viewcart can find it under assets/images/
        var filename = '';
        if (r.image) {
            // r.image might be stored as 'assets/images/proofs/name.jpg' or '../assets/images/proofs/name.jpg' or '/assets/images/proofs/name.jpg'
            filename = String(r.image).replace(/^\.\.[\\\/]*/, '').replace(/^\//, '');
            // strip leading 'assets/images/' if present so we end up with 'proofs/name.jpg' or 'name.jpg'
            filename = filename.replace(/^assets[\\\/]images[\\\/]/i, '');
        }

        // Add custom request to cart
        cart[key] = {
            id: key,
            title: title,
            price: price,
            qty: 1,
            filename: filename,
            custom: true,
            custom_meta: { size: r.size || '', wood: r.wood || '', description: r.description || '', admin_note: r.admin_note || '' }
        };
        
        try { localStorage.setItem(cartKey, JSON.stringify(cart)); } catch(e) { console.error(e); }

        // Show success message and redirect to browse furniture page
        alert('Custom request added to cart! You can now add more products or proceed to checkout.');
        window.location = '<?php echo htmlspecialchars($basePath . '/browse-furniture.php'); ?>';
    }
}
</script>

<?php layout_footer(); ?>

<?php // include terms modal so users must accept before proceeding to payment
include __DIR__ . '/terms_and_condition.php'; ?>
