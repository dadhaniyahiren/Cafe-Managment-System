<?php
/**
 * Reports and Analytics Dashboard
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$auth = new Auth();
$isAdmin = $auth->isAdmin();
$db = Database::getInstance()->getConnection();

$range = $_GET['range'] ?? 'today'; // options: today, weekly, monthly, yearly

// Setup Dates based on Range
$startDate = date('Y-m-d 00:00:00');
$endDate = date('Y-m-d 23:59:59');

if ($range === 'weekly') {
    $startDate = date('Y-m-d 00:00:00', strtotime('-6 days'));
} elseif ($range === 'monthly') {
    $startDate = date('Y-m-01 00:00:00');
    $endDate = date('Y-m-t 23:59:59');
} elseif ($range === 'yearly') {
    $startDate = date('Y-01-01 00:00:00');
    $endDate = date('Y-12-31 23:59:59');
}

try {
    // 1. Total Revenue in range
    $revStmt = $db->prepare("SELECT SUM(grand_total) as total, COUNT(*) as count FROM orders WHERE created_at BETWEEN :start AND :end AND status = 'completed'");
    $revStmt->execute(['start' => $startDate, 'end' => $endDate]);
    $revData = $revStmt->fetch();
    $totalRevenue = (float)($revData['total'] ?? 0.00);
    $totalOrders = (int)($revData['count'] ?? 0);
    $averageOrderValue = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0.00;

    // 2. Revenue by Payment Method
    $payStmt = $db->prepare("
        SELECT p.payment_method, SUM(p.amount) as total 
        FROM payments p 
        JOIN orders o ON p.order_id = o.id
        WHERE o.created_at BETWEEN :start AND :end AND o.status = 'completed' AND p.payment_status = 'completed'
        GROUP BY p.payment_method
    ");
    $payStmt->execute(['start' => $startDate, 'end' => $endDate]);
    $payRaw = $payStmt->fetchAll();
    
    $revenueByMethod = ['cash' => 0.00, 'card' => 0.00, 'razorpay' => 0.00, 'upi' => 0.00];
    foreach ($payRaw as $row) {
        $method = $row['payment_method'];
        if (array_key_exists($method, $revenueByMethod)) {
            $revenueByMethod[$method] = (float)$row['total'];
        }
    }

    // 3. Top Popular Items in range
    $popStmt = $db->prepare("
        SELECT m.name, m.category, SUM(oi.quantity) as total_qty, SUM(oi.quantity * oi.price) as total_revenue
        FROM order_items oi
        JOIN menu m ON oi.menu_item_id = m.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.created_at BETWEEN :start AND :end AND o.status = 'completed'
        GROUP BY m.id
        ORDER BY total_qty DESC
        LIMIT 5
    ");
    $popStmt->execute(['start' => $startDate, 'end' => $endDate]);
    $popularItems = $popStmt->fetchAll();

    // 4. Detail orders logs for reporting table
    $logsStmt = $db->prepare("
        SELECT o.*, c.name as customer_name, t.table_number, p.payment_method
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN payments p ON p.order_id = o.id
        WHERE o.created_at BETWEEN :start AND :end AND o.status = 'completed'
        ORDER BY o.created_at DESC
        LIMIT 100
    ");
    $logsStmt->execute(['start' => $startDate, 'end' => $endDate]);
    $orderLogs = $logsStmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$pageTitle = "Reports & Analytics";
include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark">Business Insights</h4>
            <p class="text-secondary small">Analyze revenue flows, popular items, and customer transaction logs.</p>
        </div>
        <!-- Select range buttons -->
        <div class="btn-group shadow-sm no-print" role="group">
            <a href="index.php?range=today" class="btn btn-sm btn-outline-primary <?php echo $range === 'today' ? 'active' : ''; ?>">Today</a>
            <a href="index.php?range=weekly" class="btn btn-sm btn-outline-primary <?php echo $range === 'weekly' ? 'active' : ''; ?>">Last 7 Days</a>
            <a href="index.php?range=monthly" class="btn btn-sm btn-outline-primary <?php echo $range === 'monthly' ? 'active' : ''; ?>">This Month</a>
            <a href="index.php?range=yearly" class="btn btn-sm btn-outline-primary <?php echo $range === 'yearly' ? 'active' : ''; ?>">This Year</a>
        </div>
    </div>

    <!-- Metrics Cards Tally -->
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card stat-card primary">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo format_price($totalRevenue); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card stat-card success">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo $totalOrders; ?></div>
                        <div class="stat-label">Orders Completed</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card stat-card info">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo format_price($averageOrderValue); ?></div>
                        <div class="stat-label">Average Ticket Size</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-calculator"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Payment breakdowns -->
        <div class="col-lg-5 mb-4">
            <div class="card shadow-sm" style="height: 380px;">
                <div class="card-header">Settle Payment Methods</div>
                <div class="card-body d-flex flex-column justify-content-between p-3" style="height: calc(380px - 49px);">
                    <div style="height: 180px; position: relative; width: 100%;">
                        <canvas id="paymentMethodsChart"></canvas>
                    </div>
                    <div class="row text-center g-2 small mt-2">
                        <div class="col-6">
                            <span class="text-muted"><i class="fas fa-circle text-primary me-1"></i> Cash:</span> 
                            <strong><?php echo format_price($revenueByMethod['cash']); ?></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted"><i class="fas fa-circle text-success me-1"></i> Card:</span> 
                            <strong><?php echo format_price($revenueByMethod['card']); ?></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted"><i class="fas fa-circle text-warning me-1"></i> Razorpay:</span> 
                            <strong><?php echo format_price($revenueByMethod['razorpay']); ?></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted"><i class="fas fa-circle text-info me-1"></i> UPI:</span> 
                            <strong><?php echo format_price($revenueByMethod['upi']); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Selling items -->
        <div class="col-lg-7 mb-4">
            <div class="card shadow-sm" style="height: 380px;">
                <div class="card-header">Popular Products Selling</div>
                <div class="card-body p-0" style="height: calc(380px - 49px); overflow-y: auto;">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Category</th>
                                    <th class="text-center">Qty Sold</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($popularItems)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-secondary">No items sold in this date range.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($popularItems as $item): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo e($item['name']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo e($item['category']); ?></span></td>
                                            <td class="text-center fw-bold"><?php echo $item['total_qty']; ?></td>
                                            <td class="text-end text-primary fw-bold"><?php echo format_price($item['total_revenue']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Orders Logs -->
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>Transaction Logs Summary</span>
            <div class="no-print">
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary me-2"><i class="fas fa-print me-1"></i>Print PDF</button>
                <a href="export.php?range=<?php echo $range; ?>" class="btn btn-sm btn-primary"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Time</th>
                            <th>Customer</th>
                            <th>Table</th>
                            <th>Method</th>
                            <th class="text-end">Net Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orderLogs)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-secondary">No sales recorded.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orderLogs as $log): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo e($log['order_number']); ?></td>
                                    <td class="small text-secondary"><?php echo $log['created_at']; ?></td>
                                    <td><?php echo e($log['customer_name'] ?? 'Walk-in'); ?></td>
                                    <td><?php echo e($log['table_number'] ?? 'Takeaway'); ?></td>
                                    <td class="text-capitalize"><?php echo e($log['payment_method'] ?? 'cash'); ?></td>
                                    <td class="text-end text-primary fw-bold"><?php echo format_price($log['grand_total']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    // Render Payment methods Pie/Doughnut Chart
    const ctx = document.getElementById("paymentMethodsChart");
    if (ctx) {
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Cash', 'Card', 'Razorpay', 'UPI'],
                datasets: [{
                    data: [
                        <?php echo $revenueByMethod['cash']; ?>,
                        <?php echo $revenueByMethod['card']; ?>,
                        <?php echo $revenueByMethod['razorpay']; ?>,
                        <?php echo $revenueByMethod['upi']; ?>
                    ],
                    backgroundColor: ['#6366f1', '#10b981', '#f59e0b', '#06b6d4'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
});
</script>

<?php include dirname(__DIR__) . '/includes/layouts/footer.php'; ?>
