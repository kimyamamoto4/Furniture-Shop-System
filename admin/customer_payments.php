<?php
// admin/customer_payments.php - Display real payments from database
session_start();
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    header('Location: ../users/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$page_title = 'Customer Payments';
$page_subtitle = 'Payments submitted by customers';
$current = 'customer_payments.php';
require_once __DIR__ . '/../users/include/layout.php';

// Load payments from database with order and user information
$payments = [];
try {
    $sql = "SELECT 
                p.*,
                o.fullname, 
                o.contact, 
                o.address,
                o.total_amount,
                o.status as order_status,
                u.username,
                u.email as user_email,
                verified_user.username as verified_by_name
            FROM payments p
            LEFT JOIN orders o ON p.order_id = o.id
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN users verified_user ON p.verified_by = verified_user.id
            ORDER BY p.created_at DESC";
    
    $stmt = $pdo->query($sql);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Error loading payments: " . $e->getMessage());
}

// Calculate totals
$totalPayments = 0;
$verifiedPayments = 0;
$pendingPayments = 0;

foreach ($payments as $payment) {
    $totalPayments += floatval($payment['amount']);
    if ($payment['status'] === 'verified') {
        $verifiedPayments += floatval($payment['amount']);
    } elseif ($payment['status'] === 'pending') {
        $pendingPayments += floatval($payment['amount']);
    }
}

?>

<div class="container-fluid">
    <div class="card-stub">
        <div id="msg" class="alert" style="display:none"></div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="small-card" style="background:#f8f9fa;border-left:4px solid #2e86de">
                    <div style="color:#6c757d;font-size:12px;text-transform:uppercase;letter-spacing:0.5px">Total Payments</div>
                    <div style="font-size:24px;font-weight:700;color:#2e86de">₱<?php echo number_format($totalPayments, 2); ?></div>
                    <small class="text-muted"><?php echo count($payments); ?> transactions</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-card" style="background:#f8f9fa;border-left:4px solid #28a745">
                    <div style="color:#6c757d;font-size:12px;text-transform:uppercase;letter-spacing:0.5px">Verified Payments</div>
                    <div style="font-size:24px;font-weight:700;color:#28a745">₱<?php echo number_format($verifiedPayments, 2); ?></div>
                    <small class="text-muted">Confirmed & received</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-card" style="background:#f8f9fa;border-left:4px solid #ffc107">
                    <div style="color:#6c757d;font-size:12px;text-transform:uppercase;letter-spacing:0.5px">Pending Verification</div>
                    <div style="font-size:24px;font-weight:700;color:#ffc107">₱<?php echo number_format($pendingPayments, 2); ?></div>
                    <small class="text-muted">Awaiting confirmation</small>
                </div>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="mb-3" style="display:flex;justify-content:space-between;align-items:center;gap:10px">
            <h5 style="margin:0">Payment Transactions</h5>
            <div style="display:flex;gap:8px">
                <select id="statusFilter" class="form-control form-control-sm" style="width:150px">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="verified">Verified</option>
                    <option value="rejected">Rejected</option>
                </select>
                <input id="paymentsSearch" class="form-control form-control-sm" placeholder="Search..." style="width:250px" />
            </div>
        </div>

        <?php if (empty($payments)): ?>
            <div class="text-center text-muted py-5">
                <i class="fa fa-money-bill-wave" style="font-size:48px;opacity:0.3"></i>
                <p class="mt-3">No payment records yet.</p>
            </div>
        <?php else: ?>
            <div style="overflow:auto">
                <table class="table table-striped table-hover table-bordered">
                    <thead class="thead-dark">
                        <tr>
                            <th>Payment ID</th>
                            <th>Order ID</th>
                            <th>Customer Info</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Proof</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="paymentsTableBody">
                        <?php foreach ($payments as $p): 
                            $statusClass = [
                                'pending' => 'warning',
                                'verified' => 'success',
                                'rejected' => 'danger'
                            ][$p['status']] ?? 'secondary';
                        ?>
                        <tr data-status="<?php echo htmlspecialchars($p['status']); ?>">
                            <td><strong><?php echo htmlspecialchars($p['id']); ?></strong></td>
                            <td>
                                <a href="pending_orders.php" class="text-primary">
                                    <?php echo htmlspecialchars($p['order_id']); ?>
                                </a>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($p['fullname'] ?? 'N/A'); ?></strong><br>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($p['contact'] ?? ''); ?><br>
                                    <?php echo htmlspecialchars($p['user_email'] ?? ''); ?>
                                </small>
                            </td>
                            <td>
                                <strong style="font-size:16px">₱<?php echo number_format($p['amount'], 2); ?></strong><br>
                                <small class="text-muted">of ₱<?php echo number_format($p['total_amount'] ?? 0, 2); ?></small>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo strtoupper($p['payment_type'] ?? 'FULL'); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($p['payment_method'] ?? 'N/A'); ?></td>
                            <td style="max-width:120px;word-break:break-all">
                                <small><?php echo htmlspecialchars($p['reference_number'] ?? 'N/A'); ?></small>
                            </td>
                            <td style="text-align:center">
                                <?php if (!empty($p['proof_image'])): ?>
                                    <a href="<?php echo htmlspecialchars('../assets/images/proofs/' . basename($p['proof_image'])); ?>" 
                                       target="_blank" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fa fa-image"></i> View
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">No proof</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $statusClass; ?>">
                                    <?php echo strtoupper($p['status']); ?>
                                </span>
                                <?php if ($p['verified_at']): ?>
                                    <br><small class="text-muted">
                                        by <?php echo htmlspecialchars($p['verified_by_name'] ?? 'Admin'); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap">
                                <small><?php echo date('M d, Y', strtotime($p['created_at'])); ?></small><br>
                                <small class="text-muted"><?php echo date('h:i A', strtotime($p['created_at'])); ?></small>
                            </td>
                            <td style="white-space:nowrap">
                                <?php if ($p['status'] === 'pending'): ?>
                                    <?php if (($p['payment_type'] ?? '') === 'downpayment'): ?>
                                        <button class="btn btn-sm btn-info js-edit-payment" 
                                                data-id="<?php echo htmlspecialchars($p['id']); ?>"
                                                data-amount="<?php echo htmlspecialchars($p['amount']); ?>"
                                                data-order-id="<?php echo htmlspecialchars($p['order_id']); ?>"
                                                title="Edit Amount">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-success js-verify-payment" 
                                            data-id="<?php echo htmlspecialchars($p['id']); ?>"
                                            title="Verify Payment">
                                        <i class="fa fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger js-reject-payment" 
                                            data-id="<?php echo htmlspecialchars($p['id']); ?>"
                                            title="Reject Payment">
                                        <i class="fa fa-times"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">No actions</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Payment Amount Modal -->
<div class="modal fade" id="editPaymentModal" tabindex="-1" role="dialog" aria-labelledby="editPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editPaymentModalLabel">
                    <i class="fa fa-edit"></i> Edit Payment Amount
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editPaymentForm">
                <div class="modal-body">
                    <input type="hidden" id="editPaymentId">
                    
                    <div class="form-group">
                        <label for="editOrderId" class="font-weight-bold">Order ID:</label>
                        <div id="editOrderId" class="text-primary" style="font-size:16px"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="editPaymentAmount">Enter New Payment Amount:</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">₱</span>
                            </div>
                            <input type="number" 
                                   class="form-control" 
                                   id="editPaymentAmount" 
                                   step="0.01" 
                                   min="0.01" 
                                   required
                                   placeholder="Enter amount">
                        </div>
                        <small class="form-text text-muted">
                            <i class="fa fa-info-circle"></i> Amount cannot exceed total order amount
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Update Amount
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php layout_footer(); ?>

<script>
// Ensure jQuery is loaded before executing
if (typeof jQuery === 'undefined') {
    console.error('jQuery is not loaded!');
    alert('jQuery library failed to load. Please refresh the page or check your internet connection.');
}

$(document).ready(function() {
    // Build a robust admin base path for AJAX calls (ensures correct target regardless of base href)
    var adminBase = window.location.pathname.replace(/\/[^/]*$/, '/'); // e.g. /project/admin/
    // Search functionality
    $('#paymentsSearch, #statusFilter').on('keyup change', function() {
        var search = $('#paymentsSearch').val().toLowerCase();
        var statusFilter = $('#statusFilter').val().toLowerCase();
        
        $('#paymentsTableBody tr').each(function() {
            var text = $(this).text().toLowerCase();
            var status = $(this).data('status');
            
            var matchSearch = !search || text.includes(search);
            var matchStatus = !statusFilter || status === statusFilter;
            
            $(this).toggle(matchSearch && matchStatus);
        });
    });
    
    // Edit payment amount (for downpayment only)
    $(document).on('click', '.js-edit-payment', function() {
        var paymentId = $(this).data('id');
        var currentAmount = $(this).data('amount');
        var orderId = $(this).data('order-id');
        
        $('#editPaymentId').val(paymentId);
        $('#editOrderId').text(orderId);
        $('#editPaymentAmount').val(currentAmount);
        $('#editPaymentModal').modal('show');
    });
    
    // Submit edit payment form
    $('#editPaymentForm').on('submit', function(e) {
        e.preventDefault();
        
        var paymentId = $('#editPaymentId').val();
        var newAmount = parseFloat($('#editPaymentAmount').val());
        
        if (isNaN(newAmount) || newAmount <= 0) {
            alert('Please enter a valid amount greater than 0');
            return;
        }
        
        $.post(adminBase + 'edit_payment_amount.php', {
            payment_id: paymentId,
            new_amount: newAmount
        }, function(res) {
            if (res.success) {
                $('#editPaymentModal').modal('hide');
                showMsg(res.message, 'success');
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                showMsg(res.message || 'Failed to update payment amount', 'danger');
            }
        }, 'json').fail(function(jqXHR, textStatus, errorThrown) {
            console.error('AJAX Error:', textStatus, errorThrown);
            console.error('Response:', jqXHR.responseText);
            showMsg('Network error: ' + textStatus + '. Check console for details.', 'danger');
        });
    });
    
    // Verify payment
    $(document).on('click', '.js-verify-payment', function() {
        if (!confirm('Verify this payment? This will mark it as received.')) return;
        
        var paymentId = $(this).data('id');
        
        $.post(adminBase + 'verify_payment.php', {
            payment_id: paymentId,
            status: 'verified'
        }, function(res) {
            if (res.success) {
                showMsg(res.message, 'success');
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                showMsg(res.message || 'Failed to verify payment', 'danger');
            }
        }, 'json').fail(function(jqXHR, textStatus, errorThrown) {
            console.error('AJAX Error:', textStatus, errorThrown);
            console.error('Response:', jqXHR.responseText);
            showMsg('Network error: ' + textStatus + '. Check console for details.', 'danger');
        });
    });
    
    // Reject payment
    $(document).on('click', '.js-reject-payment', function() {
        var reason = prompt('Reason for rejection (optional):');
        if (reason === null) return; // User cancelled
        
        var paymentId = $(this).data('id');
        
        $.post(adminBase + 'verify_payment.php', {
            payment_id: paymentId,
            status: 'rejected',
            notes: reason
        }, function(res) {
            if (res.success) {
                showMsg(res.message, 'success');
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                showMsg(res.message || 'Failed to reject payment', 'danger');
            }
        }, 'json').fail(function(jqXHR, textStatus, errorThrown) {
            console.error('AJAX Error:', textStatus, errorThrown);
            console.error('Response:', jqXHR.responseText);
            showMsg('Network error: ' + textStatus + '. Check console for details.', 'danger');
        });
    });
    
    function showMsg(msg, type) {
        $('#msg').removeClass('alert-success alert-danger alert-warning')
               .addClass('alert-' + type)
               .text(msg)
               .show();
        $('html, body').animate({ scrollTop: 0 }, 'fast');
        setTimeout(function() { $('#msg').fadeOut(); }, 4000);
    }
});
</script>
