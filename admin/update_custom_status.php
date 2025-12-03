<?php
// admin/update_custom_status.php - update status for custom requests
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    echo json_encode(['success'=>false,'error'=>'unauthorized']); 
    exit;
}

require_once __DIR__ . '/../config/database.php';

$id = $_POST['id'] ?? null;
$status = $_POST['status'] ?? null;
$price = isset($_POST['price']) ? trim($_POST['price']) : null;
$note = isset($_POST['note']) ? trim($_POST['note']) : null;

if (!$id || !$status) { 
    echo json_encode(['success'=>false,'error'=>'missing parameters']); 
    exit; 
}

try {
    // Build UPDATE query based on status
    if ($status === 'approved') {
        // When approving, set status, price, and admin_note
        $stmt = $pdo->prepare("
            UPDATE custom_requests 
            SET status = ?, 
                price = ?, 
                admin_note = ?, 
                updated_at = NOW() 
            WHERE id = ?
        ");
        $priceVal = ($price !== null && $price !== '') ? floatval(str_replace(',', '', $price)) : null;
        $stmt->execute([$status, $priceVal, $note, $id]);
    } else {
        // For other statuses (rejected, etc.), just update status
        $stmt = $pdo->prepare("
            UPDATE custom_requests 
            SET status = ?, 
                updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $id]);
    }

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'error'=>'not found or no changes']);
    }
} catch (Exception $e) {
    error_log("Error updating custom request: " . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'database error']);
}
?>
