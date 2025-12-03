<?php
// users/scripts/save_custom_request.php
// Accepts multipart/form-data from browse-content custom form and saves to database
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';

$resp = ['success' => false, 'message' => ''];

try {
    // Check if user is logged in
    if (empty($_SESSION['user_id'])) {
        throw new Exception('Please log in to submit a custom request');
    }
    
    // Basic validation
    $size = trim($_POST['size'] ?? '');
    $wood = trim($_POST['wood'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $desc = trim($_POST['desc'] ?? '');

    if (empty($category)) {
        throw new Exception('Category is required');
    }

    $user_id = $_SESSION['user_id'];
    $user_name = $_SESSION['username'] ?? $_SESSION['email'] ?? 'User';

    // Handle uploaded image (optional)
    $imagePath = '';
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $up = $_FILES['image'];
        $ext = strtolower(pathinfo($up['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($ext, $allowed)) {
            $safe = preg_replace('/[^a-z0-9_.-]/i', '_', pathinfo($up['name'], PATHINFO_FILENAME));
            $timestamp = time();
            $targetDir = realpath(__DIR__ . '/../../assets/images') . '/proofs';
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
            $target = $targetDir . '/' . $safe . '-' . $timestamp . '.' . $ext;
            
            if (move_uploaded_file($up['tmp_name'], $target)) {
                // store relative path for display
                $imagePath = 'assets/images/proofs/' . basename($target);
            }
        }
    }

    // Generate request ID
    $id = 'cr-' . time() . '-' . rand(1000,9999);

    // Insert into database
    $stmt = $pdo->prepare("
        INSERT INTO custom_requests (id, user_id, user_name, category, size, wood, description, image, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $id,
        $user_id,
        $user_name,
        $category,
        $size,
        $wood,
        $desc,
        $imagePath
    ]);

    $resp['success'] = true;
    $resp['message'] = 'Custom request submitted successfully! Request ID: ' . $id;
    $resp['id'] = $id;

} catch (Exception $e) {
    $resp['message'] = $e->getMessage();
}

echo json_encode($resp);
?>
