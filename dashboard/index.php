<?php
/**
 * Dashboard Analytical Panel
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$pageTitle = "Dashboard";
$db = Database::getInstance()->getConnection();

// --- FETCH METRICS ---
// 1. Total Sales (Lifetime completed orders)
$salesQuery = $db->query("SELECT SUM(grand_total) as total FROM orders WHERE status = 'completed'");
$totalSales = (float)($salesQuery->fetch()['total'] ?? 0.00);

// 2. Today's Revenue
$todayRevQuery = $db->query("SELECT SUM(grand_total) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'cancelled'");
$todayRevenue = (float)($todayRevQuery->fetch()['total'] ?? 0.00);

// 3. Today's Orders count
$todayOrdersQuery = $db->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()");
$todayOrders = (int)($todayOrdersQuery->fetch()['count'] ?? 0);

// 4. Pending orders count
$pendingOrdersQuery = $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
$pendingOrders = (int)($pendingOrdersQuery->fetch()['count'] ?? 0);

// 5. Total Customers
$custQuery = $db->query("SELECT COUNT(*) as count FROM customers");
$totalCustomers = (int)($custQuery->fetch()['count'] ?? 0);

// 6. Active/Occupied Tables
$activeTabQuery = $db->query("SELECT COUNT(*) as count FROM tables WHERE status = 'occupied'");
$activeTables = (int)($activeTabQuery->fetch()['count'] ?? 0);

// 7. Reserved Tables
$resTabQuery = $db->query("SELECT COUNT(*) as count FROM tables WHERE status = 'reserved'");
$reservedTables = (int)($resTabQuery->fetch()['count'] ?? 0);

// 8. Menu items count
$menuQuery = $db->query("SELECT COUNT(*) as count FROM menu WHERE is_available = TRUE");
$menuCount = (int)($menuQuery->fetch()['count'] ?? 0);

// 9. Employee Count
$empQuery = $db->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'");
$employeeCount = (int)($empQuery->fetch()['count'] ?? 0);

// --- FETCH RECENT ORDERS ---
$recentOrdersQuery = $db->query("
    SELECT o.*, c.name as customer_name, t.table_number 
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN tables t ON o.table_id = t.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders = $recentOrdersQuery->fetchAll();

// --- FETCH POPULAR MENU ITEMS ---
$popularItemsQuery = $db->query("
    SELECT m.name, m.category, m.price, SUM(oi.quantity) as total_qty
    FROM order_items oi
    JOIN menu m ON oi.menu_item_id = m.id
    GROUP BY m.id
    ORDER BY total_qty DESC
    LIMIT 5
");
$popularItems = $popularItemsQuery->fetchAll();

// --- FETCH CHART DATA (JSON ENCODED FOR JS) ---
// Daily sales last 7 days
$dailySalesQuery = $db->query("
    SELECT DATE_FORMAT(created_at, '%b %d') as label, SUM(grand_total) as value
    FROM orders 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status = 'completed'
    GROUP BY DATE(created_at) 
    ORDER BY created_at ASC
");
$dailySalesRaw = $dailySalesQuery->fetchAll();
$dailyLabels = [];
$dailyValues = [];
foreach ($dailySalesRaw as $row) {
    $dailyLabels[] = $row['label'];
    $dailyValues[] = (float)$row['value'];
}

// Monthly sales last 6 months
$monthlySalesQuery = $db->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as label, SUM(grand_total) as value
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) AND status = 'completed'
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY created_at ASC
");
$monthlySalesRaw = $monthlySalesQuery->fetchAll();
$monthlyLabels = [];
$monthlyValues = [];
foreach ($monthlySalesRaw as $row) {
    $monthlyLabels[] = $row['label'];
    $monthlyValues[] = (float)$row['value'];
}

// Popular Categories
$popularCategoriesQuery = $db->query("
    SELECT m.category as label, SUM(oi.quantity) as value
    FROM order_items oi
    JOIN menu m ON oi.menu_item_id = m.id
    GROUP BY m.category
    ORDER BY value DESC
    LIMIT 5
");
$popCatRaw = $popularCategoriesQuery->fetchAll();
$catLabels = [];
$catValues = [];
foreach ($popCatRaw as $row) {
    $catLabels[] = $row['label'];
    $catValues[] = (int)$row['value'];
}

// Pass data to JS using globals
$extraJs = ['dashboard.js'];
include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<!-- Embed analytical data for ChartJS -->
<script>
    window.dashboardData = {
        daily: {
            labels: <?php echo json_encode($dailyLabels); ?>,
            values: <?php echo json_encode($dailyValues); ?>
        },
        monthly: {
            labels: <?php echo json_encode($monthlyLabels); ?>,
            values: <?php echo json_encode($monthlyValues); ?>
        },
        categories: {
            labels: <?php echo json_encode($catLabels); ?>,
            values: <?php echo json_encode($catValues); ?>
        }
    };
</script>

<div class="container-fluid px-0">
    <!-- Stat Cards Matrix -->
    <div class="row">
        <!-- Today's Revenue -->
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card primary">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo format_price($todayRevenue); ?></div>
                        <div class="stat-label">Today's Revenue</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Today's Orders -->
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card success">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo $todayOrders; ?></div>
                        <div class="stat-label">Today's Orders</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Pending Orders -->
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card warning">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo $pendingOrders; ?></div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Active Tables -->
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card danger">
                <div class="card-body">
                    <div>
                        <div class="stat-value"><?php echo $activeTables; ?> / <?php echo $reservedTables; ?></div>
                        <div class="stat-label">Tables (Active/Res)</div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-chair"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Count Stats -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3 mb-md-0">
            <div class="bg-secondary p-3 rounded d-flex align-items-center justify-content-between" style="background-color: var(--card-bg); border: 1px solid var(--border-color);">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase small font-weight-bold">Lifetime Sales</h6>
                    <span class="fs-5 fw-bold"><?php echo format_price($totalSales); ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3 mb-md-0">
            <div class="bg-secondary p-3 rounded d-flex align-items-center justify-content-between" style="background-color: var(--card-bg); border: 1px solid var(--border-color);">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase small font-weight-bold">Customers</h6>
                    <span class="fs-5 fw-bold"><?php echo $totalCustomers; ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="bg-secondary p-3 rounded d-flex align-items-center justify-content-between" style="background-color: var(--card-bg); border: 1px solid var(--border-color);">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase small font-weight-bold">Active Menu</h6>
                    <span class="fs-5 fw-bold"><?php echo $menuCount; ?> items</span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="bg-secondary p-3 rounded d-flex align-items-center justify-content-between" style="background-color: var(--card-bg); border: 1px solid var(--border-color);">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase small font-weight-bold">Employees</h6>
                    <span class="fs-5 fw-bold"><?php echo $employeeCount; ?> active</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row">
        <!-- Daily Revenue Area Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Revenue Trend (Last 7 Days)</span>
                </div>
                <div class="card-body">
                    <canvas id="dailyRevenueChart" height="280"></canvas>
                </div>
            </div>
        </div>
        <!-- Popular Categories Doughnut Chart -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header">Popular Categories</div>
                <div class="card-body">
                    <canvas id="popularCategoriesChart" height="280"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Orders -->
        <div class="col-xl-6 col-lg-12">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Recent Orders</span>
                    <a href="<?php echo BASE_URL; ?>/orders/index.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Table</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentOrders)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-secondary">No recent orders found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo BASE_URL; ?>/billing/invoice.php?id=<?php echo $order['id']; ?>" class="fw-bold text-decoration-none">
                                                    <?php echo e($order['order_number']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo e($order['customer_name'] ?? 'Walk-in'); ?></td>
                                            <td><?php echo e($order['table_number'] ?? 'Takeaway'); ?></td>
                                            <td><?php echo format_price($order['grand_total']); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = 'bg-secondary';
                                                if ($order['status'] === 'completed') $statusClass = 'bg-success';
                                                elseif ($order['status'] === 'pending') $statusClass = 'bg-warning text-dark';
                                                elseif ($order['status'] === 'preparing') $statusClass = 'bg-info text-dark';
                                                elseif ($order['status'] === 'served') $statusClass = 'bg-primary';
                                                elseif ($order['status'] === 'cancelled') $statusClass = 'bg-danger';
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Menu Items -->
        <div class="col-xl-6 col-lg-12">
            <div class="card shadow-sm">
                <div class="card-header">Popular Menu Items</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Times Ordered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($popularItems)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-secondary">No data available.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($popularItems as $item): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo e($item['name']); ?></td>
                                            <td><?php echo e($item['category']); ?></td>
                                            <td><?php echo format_price($item['price']); ?></td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $item['total_qty']; ?> items</span>
                                            </td>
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
</div>

<?php include dirname(__DIR__) . '/includes/layouts/footer.php'; ?>
