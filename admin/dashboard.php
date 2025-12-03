<?php
// admin/dashboard.php - Admin overview with REAL database data
session_start();
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    header('Location: ../users/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$page_title = 'Admin Dashboard';
$page_subtitle = 'Overview and management';
$page_actions = '';
$current = 'dashboard.php';

require_once __DIR__ . '/../users/include/layout.php';

// Initialize KPIs
$dailySales = 0;
$quantitySoldToday = 0;
$totalProducts = 0;
$pendingOrders = 0;
$totalOrders = 0;
$totalRevenue = 0;
$totalCustomers = 0;
$lowStockCount = 0;

// Chart data
$chartLabels = [];
$chartData = [];
$categoryLabels = [];
$categoryData = [];

try {
    // Daily sales (orders created OR confirmed/verified today via payment approval)
    // This counts full order amount even for downpayment approvals
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS total 
                         FROM orders 
                         WHERE DATE(created_at) = CURDATE() 
                            OR DATE(updated_at) = CURDATE() AND status IN ('processing', 'confirmed', 'shipped', 'delivered')");
    $dailySales = $stmt->fetch()['total'] ?? 0;
    
    // Quantity sold today (from order_items for orders placed today)
    $stmt = $pdo->query("SELECT COALESCE(SUM(oi.quantity), 0) AS qty 
                         FROM order_items oi 
                         JOIN orders o ON oi.order_id = o.id 
                         WHERE DATE(o.created_at) = CURDATE()");
    $quantitySoldToday = $stmt->fetch()['qty'] ?? 0;
    
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM products WHERE status = 'active'");
    $totalProducts = $stmt->fetch()['cnt'] ?? 0;
    
    // Pending orders
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM orders WHERE status = 'pending'");
    $pendingOrders = $stmt->fetch()['cnt'] ?? 0;
    
    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM orders");
    $totalOrders = $stmt->fetch()['cnt'] ?? 0;
    
    // Total revenue (all completed orders)
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS total 
                         FROM orders 
                         WHERE status IN ('delivered', 'completed')");
    $totalRevenue = $stmt->fetch()['total'] ?? 0;
    
    // Total customers
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'user'");
    $totalCustomers = $stmt->fetch()['cnt'] ?? 0;
    
    // Low stock products
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM products WHERE stock <= min_stock AND status = 'active'");
    $lowStockCount = $stmt->fetch()['cnt'] ?? 0;
    
    // Sales by product (top 6 products by quantity sold)
    $stmt = $pdo->query("SELECT p.title, SUM(oi.quantity) AS sold 
                         FROM order_items oi 
                         JOIN products p ON oi.product_id = p.id 
                         GROUP BY p.id, p.title 
                         ORDER BY sold DESC 
                         LIMIT 6");
    while ($row = $stmt->fetch()) {
        $chartLabels[] = $row['title'];
        $chartData[] = (int)$row['sold'];
    }
    
    // Sales by category
    $stmt = $pdo->query("SELECT p.category, SUM(oi.quantity) AS sold 
                         FROM order_items oi 
                         JOIN products p ON oi.product_id = p.id 
                         GROUP BY p.category 
                         ORDER BY sold DESC");
    while ($row = $stmt->fetch()) {
        $categoryLabels[] = $row['category'];
        $categoryData[] = (int)$row['sold'];
    }
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
}

// Fallback if no data
if (empty($chartLabels)) {
    $chartLabels = ['No Data'];
    $chartData = [0];
}
if (empty($categoryLabels)) {
    $categoryLabels = ['No Data'];
    $categoryData = [0];
}

?>

<div class="container-fluid">
    <style>
    .kpi-card { padding:18px; border-radius:8px; color:#fff; height:100%; display:flex; flex-direction:column; justify-content:center }
    .kpi-label { font-size:12px; letter-spacing:1px; opacity:0.92 }
    .kpi-value { font-size:24px; font-weight:700; margin-top:8px }
    .chart-container { height:320px; position:relative; }
    @media (max-width: 768px) { .chart-container { height:220px; } }
    .chart-container canvas { width:100% !important; height:100% !important; }
    .card-stub .small-card { padding:16px; }
    </style>

    <div class="card-stub">
        <!-- KPI Cards Row 1 -->
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#2ecc71;">
                    <div class="kpi-label">DAILY SALES</div>
                    <div class="kpi-value">₱<?php echo number_format($dailySales, 2); ?></div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#ff8c00;">
                    <div class="kpi-label">QUANTITY SOLD TODAY</div>
                    <div class="kpi-value"><?php echo number_format($quantitySoldToday); ?></div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#6f42c1;">
                    <div class="kpi-label">TOTAL PRODUCTS</div>
                    <div class="kpi-value"><?php echo number_format($totalProducts); ?></div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#20c997;">
                    <div class="kpi-label">PENDING ORDERS</div>
                    <div class="kpi-value"><?php echo number_format($pendingOrders); ?></div>
                </div>
            </div>
        </div>

        <!-- KPI Cards Row 2 -->
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#3498db;">
                    <div class="kpi-label">TOTAL ORDERS</div>
                    <div class="kpi-value"><?php echo number_format($totalOrders); ?></div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#e74c3c;">
                    <div class="kpi-label">TOTAL REVENUE</div>
                    <div class="kpi-value">₱<?php echo number_format($totalRevenue, 2); ?></div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#9b59b6;">
                    <div class="kpi-label">TOTAL CUSTOMERS</div>
                    <div class="kpi-value"><?php echo number_format($totalCustomers); ?></div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="kpi-card" style="background:#f39c12;">
                    <div class="kpi-label">LOW STOCK ALERTS</div>
                    <div class="kpi-value"><?php echo number_format($lowStockCount); ?></div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row mt-3">
            <div class="col-md-8 mb-3">
                <div class="small-card">
                    <h5>Top Selling Products</h5>
                    <div class="chart-container">
                        <canvas id="salesBar"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="small-card">
                    <h5>Sales by Category</h5>
                    <div class="chart-container">
                        <canvas id="categoryDoughnut"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders Table -->
        <div class="row mt-3">
            <div class="col-12">
                <div class="small-card">
                    <h5>Recent Orders</h5>
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT o.id, o.fullname, o.total_amount, o.status, o.created_at 
                                                     FROM orders o 
                                                     ORDER BY o.created_at DESC 
                                                     LIMIT 10");
                                $recentOrders = $stmt->fetchAll();
                                
                                if (empty($recentOrders)) {
                                    echo '<tr><td colspan="5" class="text-center text-muted">No orders yet</td></tr>';
                                } else {
                                    foreach ($recentOrders as $order) {
                                        $badgeClass = [
                                            'pending' => 'warning',
                                            'processing' => 'info',
                                            'confirmed' => 'primary',
                                            'shipped' => 'info',
                                            'delivered' => 'success',
                                            'cancelled' => 'danger'
                                        ][$order['status']] ?? 'secondary';
                                        
                                        echo '<tr>';
                                        echo '<td><strong>' . htmlspecialchars($order['id']) . '</strong></td>';
                                        echo '<td>' . htmlspecialchars($order['fullname']) . '</td>';
                                        echo '<td><strong>₱' . number_format($order['total_amount'], 2) . '</strong></td>';
                                        echo '<td><span class="badge badge-' . $badgeClass . '">' . strtoupper($order['status']) . '</span></td>';
                                        echo '<td>' . date('M d, Y h:i A', strtotime($order['created_at'])) . '</td>';
                                        echo '</tr>';
                                    }
                                }
                            } catch (Exception $e) {
                                echo '<tr><td colspan="5" class="text-center text-danger">Error loading orders</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Top Selling Products Bar Chart
    var ctx = document.getElementById('salesBar').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                label: 'Units Sold',
                data: <?php echo json_encode($chartData); ?>,
                backgroundColor: ['#2e86de', '#ff8c00', '#27ae60', '#e74c3c', '#9b59b6', '#20c997'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
    
    // Category Doughnut Chart
    var ctx2 = document.getElementById('categoryDoughnut').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($categoryLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($categoryData); ?>,
                backgroundColor: ['#2e86de', '#ff8c00', '#e74c3c', '#20c997', '#9b59b6', '#f39c12']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 12 }
                }
            }
        }
    });
});
</script>

<?php layout_footer(); ?>
