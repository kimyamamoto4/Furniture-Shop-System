<?php
// admin/get_order_balance.php - Get order balance from database
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/database.php';

try {
    $order_id = $_POST['order_id'] ?? '';
    
    if (empty($order_id)) {
        throw new Exception('Order ID is required');
    }
    
    // Get order details from database
    $stmt = $pdo->prepare("SELECT id, total_amount, amount_paid FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    $total_amount = floatval($order['total_amount']);
    $amount_paid = floatval($order['amount_paid']);
    $balance = max(0, $total_amount - $amount_paid);
    
    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'total_amount' => $total_amount,
        'amount_paid' => $amount_paid,
        'balance' => $balance,
        'formatted_total' => '₱' . number_format($total_amount, 2),
        'formatted_paid' => '₱' . number_format($amount_paid, 2),
        'formatted_balance' => '₱' . number_format($balance, 2)
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
