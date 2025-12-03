<?php
// users/process_order.php - Handle order submission and save to database
session_start();

// Check if user is logged in
if (empty($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please log in to place an order']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        // Get form data
        $fullname = trim($_POST['fullname'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $gcash = trim($_POST['gcash'] ?? '');
        $reference = trim($_POST['ref'] ?? '');
        $cart_data = $_POST['cart_data'] ?? '';
        $payment_type = trim($_POST['payment_type'] ?? 'full'); // downpayment or full
        
        // Validate required fields
        if (empty($fullname) || empty($address) || empty($contact)) {
            throw new Exception('Please fill in all required fields');
        }
        
        // Parse cart data
        $cart_items = json_decode($cart_data, true);
        if (empty($cart_items)) {
            throw new Exception('No items in cart');
        }
        
        // Handle file upload for proof
        $proof_filename = null;
        if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../assets/images/proofs/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $timestamp = time();
                $proof_filename = 'proof-' . $timestamp . '.' . $file_extension;
                $upload_path = $upload_dir . $proof_filename;
                
                if (move_uploaded_file($_FILES['proof']['tmp_name'], $upload_path)) {
                    $proof_filename = 'assets/images/proofs/' . $proof_filename;
                } else {
                    $proof_filename = null;
                }
            }
        }
        
        // Calculate total
        $total_amount = 0;
        foreach ($cart_items as $item) {
            $total_amount += floatval($item['price']) * intval($item['qty']);
        }
        
        // Calculate actual payment amount based on payment type
        $amount_paid = ($payment_type === 'downpayment') ? ($total_amount * 0.5) : $total_amount;
        
        // Generate order ID
        $order_id = 'ord-' . time() . '-' . rand(100, 999);
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Insert order
        $stmt = $pdo->prepare("
            INSERT INTO orders (id, user_id, user_email, fullname, contact, address, gcash_number, reference_number, proof_image, total_amount, payment_type, amount_paid, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $stmt->execute([
            $order_id,
            $_SESSION['user_id'],
            $_SESSION['email'],
            $fullname,
            $contact,
            $address,
            $gcash,
            $reference,
            $proof_filename,
            $total_amount,
            $payment_type,
            $amount_paid
        ]);
        
        // Insert order items
        foreach ($cart_items as $item_id => $item) {
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, title, price, quantity, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $product_id = is_numeric($item['id']) ? intval($item['id']) : null;
            $quantity = intval($item['qty']);
            $price = floatval($item['price']);
            $subtotal = $price * $quantity;
            
            $stmt->execute([
                $order_id,
                $product_id,
                $item['title'],
                $price,
                $quantity,
                $subtotal
            ]);
            
            // Update product stock if it's a real product
            if ($product_id) {
                $stmt = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");
                $stmt->execute([$quantity, $product_id]);
            }
        }
        
        // Create payment record if payment info provided
        if (!empty($reference) && !empty($gcash)) {
            $payment_id = 'pay-' . time() . '-' . rand(100, 999);
            $stmt = $pdo->prepare("
                INSERT INTO payments (id, order_id, user_id, amount, payment_type, payment_method, reference_number, proof_image, status) 
                VALUES (?, ?, ?, ?, ?, 'gcash', ?, ?, 'pending')
            ");
            
            $stmt->execute([
                $payment_id,
                $order_id,
                $_SESSION['user_id'],
                $amount_paid,
                $payment_type,
                $reference,
                $proof_filename
            ]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        $response['success'] = true;
        $response['message'] = 'Order placed successfully! Order ID: ' . $order_id;
        $response['order_id'] = $order_id;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// If not POST request, redirect to checkout
header('Location: checkout.php');
exit;
?>