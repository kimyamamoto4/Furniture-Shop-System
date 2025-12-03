<?php
// admin/update_order_status.php - Update order status in database
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/database.php';

try {
    // Get parameters (support both 'id' and 'order_id' for compatibility)
    $order_id = $_POST['order_id'] ?? $_POST['id'] ?? '';
    $status = $_POST['status'] ?? '';
    
    // Validate parameters
    if (empty($order_id)) {
        throw new Exception('Order ID is required');
    }
    
    if (empty($status)) {
        throw new Exception('Status is required');
    }
    
    // Validate status value
    $validStatuses = ['pending', 'processing', 'confirmed', 'shipped', 'delivered', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        throw new Exception('Invalid status value');
    }
    
    // Check if order exists
    $stmt = $pdo->prepare("SELECT id, status, total_amount, amount_paid FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    // Update order status
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    
    // Log the update
    error_log("Order {$order_id} status updated from {$order['status']} to {$status} by admin {$_SESSION['user_id']}");
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Order status updated successfully',
        'order_id' => $order_id,
        'status' => $status,
        'old_status' => $order['status']
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
