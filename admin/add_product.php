<?php
// admin/add_product.php - DEPRECATED: Use save_product.php instead
// This file is kept for backward compatibility but now uses database
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    echo json_encode(['success'=>false,'error'=>'Unauthorized']); 
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $min_stock = isset($_POST['min_stock']) ? (int)$_POST['min_stock'] : 5;
    
    // Validation
    if (empty($title)) {
        throw new Exception('Product name is required');
    }
    
    // Handle optional image upload
    $filename = '';
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadsDir = __DIR__ . '/../assets/images/';
        if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
        
        $tmp = $_FILES['image']['tmp_name'];
        $orig = basename($_FILES['image']['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($ext, $allowed)) {
            throw new Exception('Invalid image type');
        }
        
        $safe = preg_replace('/[^a-zA-Z0-9-_\.]/','_', pathinfo($orig, PATHINFO_FILENAME));
        $newName = $safe . '_' . time() . '.' . $ext;
        $dest = $uploadsDir . $newName;
        
        if (move_uploaded_file($tmp, $dest)) {
            $filename = $newName;
        }
    }
    
    // Insert into database
    $sql = "INSERT INTO products (title, category, price, description, stock, min_stock, barcode, status, filename, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$title, $category, $price, $description, $stock, $min_stock, $barcode, $filename]);
    
    $product_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'product' => [
            'id' => $product_id,
            'title' => $title,
            'category' => $category,
            'price' => $price,
            'description' => $description,
            'stock' => $stock,
            'min_stock' => $min_stock,
            'barcode' => $barcode,
            'filename' => $filename
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

?>
