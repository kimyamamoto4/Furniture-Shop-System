<?php
// admin/verify_payment.php - Verify or reject payment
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
    $status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    // Validate parameters
    if (empty($payment_id)) {
        throw new Exception('Payment ID is required');
    }
    
    if (empty($status)) {
        throw new Exception('Status is required');
    }
    
    // Validate status
    if (!in_array($status, ['verified', 'rejected'])) {
        throw new Exception('Invalid status. Must be "verified" or "rejected"');
    }
    
    // Check if payment exists
    $stmt = $pdo->prepare("SELECT id, order_id, amount, status FROM payments WHERE id = ?");
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$payment) {
        throw new Exception('Payment not found');
    }
    
    if ($payment['status'] !== 'pending') {
        throw new Exception('Payment has already been processed');
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Update payment status
        $stmt = $pdo->prepare("UPDATE payments 
                              SET status = ?, 
                                  verified_at = NOW(), 
                                  verified_by = ?,
                                  notes = ?
                              WHERE id = ?");
        $stmt->execute([$status, $_SESSION['user_id'], $notes, $payment_id]);
        
        // If verified, update order's amount_paid
        if ($status === 'verified') {
            // Get payment details to check if it's first payment
            $stmt = $pdo->prepare("SELECT payment_type FROM payments WHERE id = ?");
            $stmt->execute([$payment_id]);
            $paymentDetails = $stmt->fetch(PDO::FETCH_ASSOC);
            $isDownpayment = ($paymentDetails['payment_type'] ?? '') === 'downpayment';
            
            $stmt = $pdo->prepare("UPDATE orders 
                                  SET amount_paid = amount_paid + ?,
                                      updated_at = NOW()
                                  WHERE id = ?");
            $stmt->execute([$payment['amount'], $payment['order_id']]);
            
            // Check if order is now fully paid or has downpayment
            $stmt = $pdo->prepare("SELECT total_amount, amount_paid, status FROM orders WHERE id = ?");
            $stmt->execute([$payment['order_id']]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                if ($order['amount_paid'] >= $order['total_amount'] - 0.01) {
                    // Mark as confirmed if fully paid
                    $stmt = $pdo->prepare("UPDATE orders 
                                          SET status = 'confirmed' 
                                          WHERE id = ? AND status = 'pending'");
                    $stmt->execute([$payment['order_id']]);
                } elseif ($isDownpayment && $order['status'] === 'pending') {
                    // Mark as processing if downpayment is verified (shows full amount in sales)
                    $stmt = $pdo->prepare("UPDATE orders 
                                          SET status = 'processing' 
                                          WHERE id = ?");
                    $stmt->execute([$payment['order_id']]);
                }
            }
        }
        
        $pdo->commit();
        
        $message = $status === 'verified' 
            ? 'Payment verified successfully' 
            : 'Payment rejected';
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'payment_id' => $payment_id,
            'status' => $status
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
