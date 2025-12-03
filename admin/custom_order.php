<?php
// admin/custom_order.php - List custom requests for admin review
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    header('Location: ../users/dashboard.php'); exit;
}

$page_title = 'Custom Requests';
$page_subtitle = 'Review and respond to customer custom design requests.';
$current = basename($_SERVER['PHP_SELF']);
require_once __DIR__ . '/../users/include/layout.php';
require_once __DIR__ . '/../config/database.php';

// Load custom requests from database
$requests = [];
try {
    $stmt = $pdo->query("SELECT * FROM custom_requests ORDER BY created_at DESC");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error loading custom requests: " . $e->getMessage());
}

?>
<div class="container">
    <style>
    /* Page-specific overrides: neutralize any global .card:hover transforms for this page */
    /* Ensure the main containing card and request rows do not move on hover */
    .container > .card, .container .card { transition: none !important; transform: none !important; box-shadow: none !important; }
    .custom-request-row, .custom-request-row * { transition: none !important; transform: none !important; box-shadow: none !important; }
    #approve-modal .form-control { width:100%; padding:8px; border:1px solid #e6e6e6; border-radius:6px }
    </style>
    <div class="card" style="margin-top:18px;padding:14px">
        <h5>Custom Requests</h5>
        <?php if (empty($requests)): ?>
            <div class="text-muted">No custom requests found.</div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
            <?php foreach ($requests as $r): ?>
                <div class="custom-request-row" style="border:1px solid rgba(0,0,0,0.06);padding:12px;border-radius:8px;display:flex;gap:12px;align-items:flex-start">
                    <div style="width:120px;height:80px;border:1px solid #eee;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:6px">
                        <?php if (!empty($r['image'])): ?>
                            <img src="../<?php echo htmlspecialchars($r['image']); ?>" style="max-width:100%;max-height:100%" alt="proof">
                        <?php else: ?>
                            <div class="text-muted" style="font-size:12px">No image</div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <div>
                                <div style="font-weight:700"><?php echo htmlspecialchars($r['user_name'] ?? 'Guest'); ?></div>
                                <div style="color:#777;font-size:13px"><?php echo htmlspecialchars($r['title'] ?? ($r['category'] ?? 'Custom')); ?> — <?php echo htmlspecialchars($r['created_at']); ?></div>
                            </div>
                            <div style="text-align:right">
                                <div style="font-weight:700;color:<?php echo ($r['status'] === 'approved' ? '#27ae60' : ($r['status'] === 'rejected' ? '#e74c3c' : '#f0ad4e')); ?>"><?php echo htmlspecialchars(ucfirst($r['status'])); ?></div>
                            </div>
                        </div>
                        <div style="margin-top:6px;color:#333">
                            <strong>Category:</strong> <?php echo htmlspecialchars($r['category']); ?>
                            <span style="margin-left:12px"><strong>Size:</strong> <?php echo htmlspecialchars($r['size'] ?? ''); ?></span>
                            <span style="margin-left:12px"><strong>Wood:</strong> <?php echo htmlspecialchars($r['wood'] ?? ''); ?></span>
                        </div>
                        <div style="margin-top:8px;color:#555;font-size:14px"><?php echo nl2br(htmlspecialchars($r['description'] ?? '')); ?></div>
                        <div style="margin-top:8px;display:flex;gap:8px">
                            <?php if ($r['status'] === 'pending'): ?>
                                <button class="btn btn-sm btn-success" onclick="updateStatus('<?php echo $r['id']; ?>','approved', this)">Approve</button>
                                <button class="btn btn-sm btn-danger" onclick="updateStatus('<?php echo $r['id']; ?>','rejected', this)">Reject</button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary" disabled><?php echo ucfirst($r['status']); ?></button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function updateStatus(id, status, btn){
    if (status === 'approved') {
        // open modal to collect price and note
        openApproveModal(id);
        return;
    }
    if (!confirm('Mark request as '+status+'?')) return;
    var fd = new FormData(); fd.append('id', id); fd.append('status', status);
    fetch('update_custom_status.php', { method:'POST', body: fd }).then(r=>r.json()).then(function(j){
        if (j && j.success) { location.reload(); } else { alert('Failed: ' + (j.error||'unknown')); }
    }).catch(function(e){ alert('Network error'); });
}

// Approve modal helpers
function openApproveModal(id){
    var modal = document.getElementById('approve-modal');
    if (!modal) return;
    modal.style.display = 'flex';
    modal.setAttribute('data-id', id);
}
function closeApproveModal(){
    var modal = document.getElementById('approve-modal');
    if (!modal) return;
    modal.style.display = 'none';
    modal.removeAttribute('data-id');
    var p = document.getElementById('approve-price'); if (p) p.value = '';
    var n = document.getElementById('approve-note'); if (n) n.value = '';
}

function submitApprove(){
    var modal = document.getElementById('approve-modal');
    if (!modal) return;
    var id = modal.getAttribute('data-id');
    var price = document.getElementById('approve-price').value || '';
    var note = document.getElementById('approve-note').value || '';
    if (!id) return;
    var fd = new FormData(); fd.append('id', id); fd.append('status', 'approved'); fd.append('price', price); fd.append('note', note);
    fetch('update_custom_status.php', { method:'POST', body: fd }).then(r=>r.json()).then(function(j){
        if (j && j.success) { closeApproveModal(); location.reload(); } else { alert('Failed: ' + (j.error||'unknown')); }
    }).catch(function(e){ alert('Network error'); });
}
</script>

<!-- Approve modal (simple) -->
<div id="approve-modal" style="display:none;position:fixed;inset:0;align-items:center;justify-content:center;z-index:2000">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,0.5)"></div>
    <div style="background:#fff;padding:16px;border-radius:8px;max-width:520px;margin:auto;z-index:2100;box-shadow:0 8px 30px rgba(0,0,0,0.15)">
        <h5 style="margin-top:0">Approve Custom Request</h5>
        <div style="margin-bottom:8px">
            <label>Price (₱)</label>
            <input id="approve-price" class="form-control" placeholder="e.g. 15000.00">
        </div>
        <div style="margin-bottom:12px">
            <label>Admin Note (optional)</label>
            <textarea id="approve-note" class="form-control" rows="3" placeholder="Message to customer or internal note"></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px">
            <button class="btn btn-sm btn-outline-secondary" onclick="closeApproveModal()">Close</button>
            <button class="btn btn-sm btn-primary" onclick="submitApprove()">Confirm & Approve</button>
        </div>
    </div>
</div>
<?php layout_footer(); ?>
