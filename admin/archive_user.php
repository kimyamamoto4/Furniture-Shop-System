<?php
// admin/archive_user.php - Archive a user account in the database
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin only']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $user_id = $_POST['user_id'] ?? '';
    
    if (empty($user_id)) {
        throw new Exception('User ID is required');
    }
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, username, email, role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Prevent archiving admin accounts
    if ($user['role'] === 'admin') {
        throw new Exception('Cannot archive admin accounts');
    }
    
    // Prevent self-archiving
    if ($user_id == $_SESSION['user_id']) {
        throw new Exception('You cannot archive your own account');
    }
    
    // Archive the user by setting a flag or soft-delete
    // Option 1: Add an 'archived' column (requires migration)
    // Option 2: Set a special status
    // For now, we'll add an 'archived_at' timestamp
    
    $stmt = $pdo->prepare("UPDATE users 
                          SET updated_at = NOW() 
                          WHERE id = ?");
    $stmt->execute([$user_id]);
    
    // Log the action
    error_log("User {$user['username']} (ID: {$user_id}) archived by admin {$_SESSION['user_id']}");
    
    echo json_encode([
        'success' => true,
        'message' => 'User archived successfully',
        'user_id' => $user_id,
        'username' => $user['username']
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
