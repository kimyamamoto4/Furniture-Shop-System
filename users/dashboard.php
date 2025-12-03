<?php
// users/dashboard.php - User dashboard with REAL database data
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/include/layout.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Dashboard';
$page_subtitle = 'Welcome back!';
$page_actions = '';

$firstName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'User';
$user_id = $_SESSION['user_id'] ?? 0;

// Initialize KPIs
$myOrders = 0;
$myPendingOrders = 0;
$myCompletedOrders = 0;
$myTotalSpent = 0;
$myCustomRequests = 0;
$recentOrderId = '';
$myShippedOrders = 0;

// Weekly data
$weeklyOrders = [0, 0, 0, 0, 0, 0, 0];
$weeklyLabels = [];
$categoryData = [];
$categoryLabels = [];
$recentOrders = [];

try {
    // My total orders and total spent
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total 
                          FROM orders 
                          WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    $myOrders = $row['cnt'] ?? 0;
    $myTotalSpent = $row['total'] ?? 0;
    
    // My pending orders + pending custom requests
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt 
                          FROM orders 
                          WHERE user_id = ? AND status IN ('pending', 'processing')");
    $stmt->execute([$user_id]);
    $pendingOrders = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt 
                          FROM custom_requests 
                          WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$user_id]);
    $pendingCustomRequests = $stmt->fetch()['cnt'] ?? 0;
    
    $myPendingOrders = $pendingOrders + $pendingCustomRequests;
    
    // My completed/delivered orders
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt 
                          FROM orders 
                          WHERE user_id = ? AND status IN ('delivered', 'completed')");
    $stmt->execute([$user_id]);
    $myCompletedOrders = $stmt->fetch()['cnt'] ?? 0;
    
    // My shipped orders
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt 
                          FROM orders 
                          WHERE user_id = ? AND status = 'shipped'");
    $stmt->execute([$user_id]);
    $myShippedOrders = $stmt->fetch()['cnt'] ?? 0;
    
    // My custom requests
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt 
                          FROM custom_requests 
                          WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $myCustomRequests = $stmt->fetch()['cnt'] ?? 0;
    
    // Most recent order
    $stmt = $pdo->prepare("SELECT id 
                          FROM orders 
                          WHERE user_id = ? 
                          ORDER BY created_at DESC 
                          LIMIT 1");
    $stmt->execute([$user_id]);
    $recent = $stmt->fetch();
    $recentOrderId = $recent ? $recent['id'] : '';
    
    // Weekly orders (last 7 days)
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $weeklyLabels[] = date('D', strtotime($date));
        
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt 
                              FROM orders 
                              WHERE user_id = ? AND DATE(created_at) = ?");
        $stmt->execute([$user_id, $date]);
        $weeklyOrders[6 - $i] = $stmt->fetch()['cnt'] ?? 0;
    }
    
    // Category breakdown (products I've ordered)
    $stmt = $pdo->prepare("SELECT p.category, SUM(oi.quantity) AS qty 
                          FROM order_items oi 
                          JOIN orders o ON oi.order_id = o.id 
                          JOIN products p ON oi.product_id = p.id 
                          WHERE o.user_id = ? 
                          GROUP BY p.category 
                          ORDER BY qty DESC");
    $stmt->execute([$user_id]);
    while ($row = $stmt->fetch()) {
        $categoryLabels[] = $row['category'];
        $categoryData[] = (int)$row['qty'];
    }
    
    // Recent orders
    $stmt = $pdo->prepare("SELECT o.*, 
                          (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count 
                          FROM orders o 
                          WHERE o.user_id = ? 
                          ORDER BY o.created_at DESC 
                          LIMIT 5");
    $stmt->execute([$user_id]);
    $recentOrders = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
}

// Fallback for empty data
if (empty($categoryLabels)) {
    $categoryLabels = ['No Orders Yet'];
    $categoryData = [0];
}

$weeklyJson = json_encode($weeklyOrders);
$weeklyLabelsJson = json_encode($weeklyLabels);
$categoryLabelsJson = json_encode($categoryLabels);
$categoryDataJson = json_encode($categoryData);

?>

<div class="container-fluid">
    <style>
    .stat-card { background:#fff; border-radius:8px; padding:20px; box-shadow:0 2px 8px rgba(0,0,0,0.04); display:flex; align-items:center; justify-content:space-between; height:100%; }
    .stat-label { font-size:11px; color:#7b6b61; letter-spacing:0.5px; margin-bottom:6px; text-transform:uppercase; }
    .stat-value { font-size:26px; font-weight:700; color:#3b2a20; }
    .stat-icon { font-size:36px; opacity:0.6; }
    .chart-card { background:#fff; border-radius:8px; padding:20px; box-shadow:0 2px 8px rgba(0,0,0,0.04); }
    </style>

    <!-- Welcome Message -->
    <div class="mb-4">
        <h3 style="margin:0;color:#3b2a20">Welcome back, <?php echo htmlspecialchars($firstName); ?>! 👋</h3>
        <p class="text-muted">Here's what's happening with your orders</p>
    </div>

    <!-- KPI Cards -->
    <div class="row mb-4">
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">My Orders</div>
                    <div class="stat-value"><?php echo number_format($myOrders); ?></div>
                </div>
                <div class="stat-icon" style="color:#2e86de">
                    <i class="fa fa-box"></i>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-value"><?php echo number_format($myPendingOrders); ?></div>
                </div>
                <div class="stat-icon" style="color:#ff9800">
                    <i class="fa fa-clock"></i>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Completed</div>
                    <div class="stat-value"><?php echo number_format($myCompletedOrders); ?></div>
                </div>
                <div class="stat-icon" style="color:#4caf50">
                    <i class="fa fa-check-circle"></i>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Total Spent</div>
                    <div class="stat-value" style="font-size:20px">₱<?php echo number_format($myTotalSpent, 2); ?></div>
                </div>
                <div class="stat-icon" style="color:#9c27b0">
                    <i class="fa fa-money-bill"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-12 col-lg-8 mb-3">
            <div class="chart-card">
                <h5>My Orders This Week</h5>
                <canvas id="weeklyChart" style="max-height:280px"></canvas>
            </div>
        </div>
        
        <div class="col-12 col-lg-4 mb-3">
            <div class="chart-card">
                <h5>Orders by Category</h5>
                <canvas id="categoryChart" style="max-height:280px"></canvas>
            </div>
        </div>
    </div>

    <!-- Additional Stats Row -->
    <div class="row mb-4">
        <div class="col-12 col-md-6 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Custom Requests</div>
                    <div class="stat-value"><?php echo number_format($myCustomRequests); ?></div>
                    <small class="text-muted">Personalized furniture orders</small>
                </div>
                <div class="stat-icon" style="color:#e91e63">
                    <i class="fa fa-edit"></i>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-md-6 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Shipped Orders</div>
                    <div class="stat-value"><?php echo number_format($myShippedOrders); ?></div>
                    <small class="text-muted">Orders on the way</small>
                </div>
                <div class="stat-icon" style="color:#00bcd4">
                    <i class="fa fa-truck"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders Table -->
    <div class="row">
        <div class="col-12">
            <div class="chart-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px">
                    <h5 style="margin:0">Recent Orders</h5>
                    <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                
                <?php if (empty($recentOrders)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fa fa-box-open" style="font-size:48px;opacity:0.3"></i>
                        <p class="mt-3">No orders yet. Start shopping!</p>
                        <a href="browse-furniture.php" class="btn btn-primary">Browse Furniture</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Items</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): 
                                    $badgeClass = [
                                        'pending' => 'warning',
                                        'processing' => 'info',
                                        'confirmed' => 'primary',
                                        'shipped' => 'info',
                                        'delivered' => 'success',
                                        'cancelled' => 'danger'
                                    ][$order['status']] ?? 'secondary';
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['id']); ?></strong></td>
                                    <td><?php echo $order['item_count']; ?> item(s)</td>
                                    <td><strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo $badgeClass; ?>">
                                            <?php echo strtoupper($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="orders.php?view=<?php echo htmlspecialchars($order['id']); ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fa fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Weekly Orders Line Chart
    var ctx1 = document.getElementById('weeklyChart').getContext('2d');
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: <?php echo $weeklyLabelsJson; ?>,
            datasets: [{
                label: 'Orders',
                data: <?php echo $weeklyJson; ?>,
                borderColor: '#2e7d32',
                backgroundColor: 'rgba(46, 125, 50, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });
    
    // Category Doughnut Chart
    var ctx2 = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: <?php echo $categoryLabelsJson; ?>,
            datasets: [{
                data: <?php echo $categoryDataJson; ?>,
                backgroundColor: ['#2e86de', '#ff8c00', '#e74c3c', '#20c997', '#9b59b6', '#f39c12']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 15,
                        font: { size: 11 }
                    }
                }
            }
        }
    });
});
</script>

<?php layout_footer(); ?>
