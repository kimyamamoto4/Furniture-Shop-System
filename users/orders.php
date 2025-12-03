<?php
session_start();

// set current page before including the layout so the sidebar can highlight the active link
$current = basename($_SERVER['PHP_SELF']);

// page header values used by shared layout
$page_title = 'My Orders';
$page_subtitle = '';

require_once __DIR__ . '/include/layout.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (empty($_SESSION['user_id'])) {
    echo '<div class="container"><div class="card-stub"><h5>Please login to view your orders.</h5></div></div>';
    layout_footer();
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user orders with items from database
$orders = [];
try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               GROUP_CONCAT(
                   CONCAT(
                       oi.title, '|', 
                       oi.price, '|', 
                       oi.quantity, '|', 
                       COALESCE(
                           p.filename,
                           CASE 
                               WHEN oi.title LIKE 'Custom:%' THEN 
                                   (SELECT image FROM custom_requests WHERE CONCAT('Custom: ', category, CASE WHEN size != '' THEN CONCAT(' (', size, ')') ELSE '' END) = oi.title AND user_id = o.user_id LIMIT 1)
                               ELSE 'hero-placeholder.jpg'
                           END
                       )
                   ) 
                   SEPARATOR '###'
               ) as items_data
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE o.user_id = ? 
        GROUP BY o.id 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $orderResults = $stmt->fetchAll();
    
    foreach ($orderResults as $order) {
        $items = [];
        if (!empty($order['items_data'])) {
            $itemsArray = explode('###', $order['items_data']);
            foreach ($itemsArray as $itemData) {
                $itemParts = explode('|', $itemData);
                if (count($itemParts) >= 4) {
                    $items[] = [
                        'title' => $itemParts[0],
                        'price' => floatval($itemParts[1]),
                        'qty' => intval($itemParts[2]),
                        'img' => $itemParts[3]
                    ];
                }
            }
        }
        
        $orders[] = [
            'id' => $order['id'],
            'date' => $order['created_at'],
            'status' => ucfirst($order['status']),
            'total' => $order['total_amount'],
            'items' => $items
        ];
    }
} catch (Exception $e) {
    error_log("Error loading orders: " . $e->getMessage());
}
?>

<div class="container">
  <style>
    .ud-hero { margin-top: 6px; }
    .ud-hero .section-inner { padding-top: 6px; }
    .container > .user-dashboard { margin-top: 4px; }
  </style>
  <div class="user-dashboard">
    <section class="ud-content">
      <div class="ud-hero">
        <div class="section-inner">
          
          <div id="orders-list">
            <?php if (empty($orders)): ?>
                <div style="text-align:center;padding:40px;color:#666">
                    <h5>No Orders Yet</h5>
                    <p>You haven't placed any orders yet. <a href="browse-furniture.php">Browse our products</a> to get started!</p>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div style="border:1px solid rgba(0,0,0,0.06);margin-bottom:20px;border-radius:8px;overflow:hidden">
                        <div style="background:#f9f9f9;padding:14px;display:flex;justify-content:space-between;align-items:center">
                            <div>
                                <div style="font-weight:700;font-size:16px">Order #<?php echo htmlspecialchars($order['id']); ?></div>
                                <div style="color:#777;font-size:14px">Placed: <?php echo date('M j, Y', strtotime($order['date'])); ?></div>
                            </div>
                            <div style="text-align:right">
                                <div style="font-weight:700;font-size:16px">₱<?php echo number_format($order['total'], 2); ?></div>
                                <div style="color:#<?php echo $order['status'] === 'Delivered' ? '4caf50' : ($order['status'] === 'Processing' ? 'ff9800' : '2196f3'); ?>;font-weight:700"><?php echo htmlspecialchars($order['status']); ?></div>
                            </div>
                        </div>
                        <div style="padding:14px">
                            <div style="display:flex;gap:12px;flex-wrap:wrap">
                                <?php foreach ($order['items'] as $item): 
                                    // Handle various image path formats
                                    $imgSrc = '../assets/images/hero-placeholder.jpg'; // default
                                    if (!empty($item['img']) && $item['img'] !== 'hero-placeholder.jpg') {
                                        $img = $item['img'];
                                        // If image path starts with 'assets/', use it directly
                                        if (strpos($img, 'assets/') === 0) {
                                            $imgSrc = '../' . $img;
                                        } 
                                        // If it's just a filename, assume it's in assets/images/
                                        else if (strpos($img, '/') === false) {
                                            $imgSrc = '../assets/images/' . $img;
                                        }
                                        // Otherwise use the path as-is with ../ prefix
                                        else {
                                            $imgSrc = '../' . $img;
                                        }
                                    }
                                ?>
                                    <div style="display:flex;align-items:center;gap:10px;padding:8px;border:1px solid #eee;border-radius:6px;min-width:200px">
                                        <div style="width:50px;height:50px;overflow:hidden;border-radius:4px">
                                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" 
                                                 style="width:100%;height:100%;object-fit:cover" 
                                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                                 onerror="this.src='../assets/images/hero-placeholder.jpg'">
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:14px"><?php echo htmlspecialchars($item['title']); ?></div>
                                            <div style="color:#27ae60;font-weight:700">₱<?php echo number_format($item['price'], 2); ?></div>
                                            <div style="color:#777;font-size:12px">Qty: <?php echo $item['qty']; ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
          </div>

        </div>
      </div>
    </section>
  </div>
</div>

<?php
if (function_exists('layout_footer')) {
    layout_footer();
}
?>