<?php
// admin/edit_payment_amount.php - Edit payment amount for downpayment orders
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/database.php';

try {
    $payment_id = $_POST['payment_id'] ?? '';
    $new_amount = isset($_POST['new_amount']) ? floatval($_POST['new_amount']) : 0;
    
    // Validate parameters
    if (empty($payment_id)) {
        throw new Exception('Payment ID is required');
    }
    
    if ($new_amount <= 0) {
        throw new Exception('Amount must be greater than 0');
    }
    
    // Check if payment exists and is pending
    $stmt = $pdo->prepare("SELECT p.id, p.order_id, p.amount, p.status, p.payment_type, o.total_amount 
                           FROM payments p
                           JOIN orders o ON p.order_id = o.id
                           WHERE p.id = ?");
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$payment) {
        throw new Exception('Payment not found');
    }
    
    if ($payment['status'] !== 'pending') {
        throw new Exception('Can only edit pending payments');
    }
    
    if ($payment['payment_type'] !== 'downpayment') {
        throw new Exception('Can only edit downpayment amounts');
    }
    
    $total_amount = floatval($payment['total_amount']);
    
    // Validate new amount doesn't exceed total
    if ($new_amount > $total_amount) {
        throw new Exception('Payment amount cannot exceed total order amount of ₱' . number_format($total_amount, 2));
    }
    
    // Update payment amount
    $stmt = $pdo->prepare("UPDATE payments 
                          SET amount = ?, 
                              updated_at = NOW() 
                          WHERE id = ?");
    $stmt->execute([$new_amount, $payment_id]);
    
    // Log the update
    error_log("Payment {$payment_id} amount updated from {$payment['amount']} to {$new_amount} by admin {$_SESSION['user_id']}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment amount updated successfully to ₱' . number_format($new_amount, 2),
        'payment_id' => $payment_id,
        'old_amount' => floatval($payment['amount']),
        'new_amount' => $new_amount
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
