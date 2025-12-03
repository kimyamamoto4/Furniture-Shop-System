<?php
// admin/add_payment.php - Record payment in database
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/database.php';

try {
    // Get and validate parameters
    $order_id = $_POST['order_id'] ?? '';
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $method = $_POST['method'] ?? 'Cash';
    $reference = $_POST['reference'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($order_id)) {
        throw new Exception('Order ID is required');
    }
    
    if ($amount <= 0) {
        throw new Exception('Amount must be greater than 0');
    }
    
    // Check if order exists
    $stmt = $pdo->prepare("SELECT id, total_amount, amount_paid, status FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    $total_amount = floatval($order['total_amount']);
    $current_paid = floatval($order['amount_paid']);
    $balance = $total_amount - $current_paid;
    
    // Validate payment amount
    if ($amount > $balance + 0.01) { // Allow 1 cent tolerance
        throw new Exception('Payment amount exceeds remaining balance');
    }
    
    // Handle proof of payment upload
    $proof_filename = null;
    if (!empty($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['proof'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($ext, $allowed)) {
            throw new Exception('Invalid image type for proof');
        }
        
        $proof_filename = 'payment_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $upload_dir = __DIR__ . '/../assets/images/proofs/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $dest_path = $upload_dir . $proof_filename;
        
        if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
            throw new Exception('Failed to upload proof image');
        }
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Update order's amount_paid
        $new_paid = $current_paid + $amount;
        $stmt = $pdo->prepare("UPDATE orders SET amount_paid = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_paid, $order_id]);
        
        // Check if we have a payments table to log individual payments
        $hasPaymentsTable = $pdo->query("SHOW TABLES LIKE 'payments'")->fetch();
        
        if ($hasPaymentsTable) {
            // Insert payment record
            $payment_id = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            
            $stmt = $pdo->prepare("INSERT INTO payments 
                (id, order_id, amount, method, reference_number, proof_image, notes, recorded_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $stmt->execute([
                $payment_id,
                $order_id,
                $amount,
                $method,
                $reference,
                $proof_filename,
                $notes,
                $_SESSION['user_id']
            ]);
        }
        
        // If fully paid, update order status
        if ($new_paid >= $total_amount - 0.01) { // Allow 1 cent tolerance
            $stmt = $pdo->prepare("UPDATE orders SET status = 'confirmed' WHERE id = ? AND status = 'pending'");
            $stmt->execute([$order_id]);
        }
        
        $pdo->commit();
        
        // Calculate new balance
        $new_balance = max(0, $total_amount - $new_paid);
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment recorded successfully',
            'order_id' => $order_id,
            'amount_recorded' => $amount,
            'total_paid' => $new_paid,
            'remaining_balance' => $new_balance
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        
        // Delete uploaded proof if transaction failed
        if ($proof_filename && file_exists($upload_dir . $proof_filename)) {
            unlink($upload_dir . $proof_filename);
        }
        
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
