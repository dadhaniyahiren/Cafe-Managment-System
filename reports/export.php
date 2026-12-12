<?php
/**
 * Export Sales Report to CSV format
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin(); // Available to both roles for CSV downloads

$db = Database::getInstance()->getConnection();
$range = $_GET['range'] ?? 'today';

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
    $stmt = $db->prepare("
        SELECT o.order_number, o.created_at, c.name as customer_name, t.table_number, p.payment_method, o.total_amount, o.discount_amount, o.gst_amount, o.grand_total, o.status
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN payments p ON p.order_id = o.id
        WHERE o.created_at BETWEEN :start AND :end
        ORDER BY o.created_at DESC
    ");
    $stmt->execute(['start' => $startDate, 'end' => $endDate]);
    $records = $stmt->fetchAll();

    // Setup headers to trigger CSV download
    $filename = "sales_report_" . $range . "_" . date('Ymd') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // Add columns titles
    fputcsv($output, [
        'Order Number', 
        'Date & Time', 
        'Customer Name', 
        'Table Number', 
        'Payment Method', 
        'Subtotal (INR)', 
        'Discount (INR)', 
        'GST (INR)', 
        'Grand Total (INR)', 
        'Order Status'
    ]);
    
    foreach ($records as $row) {
        fputcsv($output, [
            $row['order_number'],
            $row['created_at'],
            $row['customer_name'] ?: 'Walk-in',
            $row['table_number'] ?: 'Takeaway',
            ucfirst($row['payment_method'] ?? 'cash'),
            number_format($row['total_amount'], 2),
            number_format($row['discount_amount'], 2),
            number_format($row['gst_amount'], 2),
            number_format($row['grand_total'], 2),
            ucfirst($row['status'])
        ]);
    }
    
    fclose($output);
    exit();

} catch (PDOException $e) {
    die("Database Error exporting records: " . $e->getMessage());
}
