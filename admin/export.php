<?php
/**
 * Export Endpoint for Analytics and Admin Data
 * Handles CSV export requests for various data types
 */

ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();

include '../config.php';
include '../includes/csv-export.php';
include '../includes/analytics-functions.php';

// Check admin authentication
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    http_response_code(403);
    die('Unauthorized access');
}

// Get export type and parameters
$export_type = $_GET['type'] ?? '';
$period = $_GET['period'] ?? '30days';

// Get date range
$dates = get_date_range($period);
$start_date = $dates['start'];
$end_date = $dates['end'];

switch ($export_type) {
    case 'revenue':
        export_revenue_data($conn, $start_date, $end_date);
        break;
        
    case 'products':
        export_products_data($conn, $start_date, $end_date);
        break;
        
    case 'orders':
        export_orders_data($conn, $start_date, $end_date);
        break;
        
    case 'customers':
        export_customers_data($conn, $start_date, $end_date);
        break;
        
    case 'all_orders':
        export_all_orders($conn);
        break;
        
    case 'all_products':
        export_all_products($conn);
        break;
        
    case 'all_users':
        export_all_users($conn);
        break;
        
    default:
        http_response_code(400);
        die('Invalid export type');
}

/**
 * Export revenue trend data
 */
function export_revenue_data($conn, $start_date, $end_date) {
    $data = get_revenue_by_period($conn, $start_date, $end_date);
    
    $headers = ['Date', 'Revenue (₹)', 'Orders Count'];
    $csv_data = [];
    
    foreach ($data as $row) {
        $csv_data[] = [
            $row['date'],
            number_format($row['revenue'], 2),
            $row['orders']
        ];
    }
    
    $filename = 'revenue_' . $start_date . '_to_' . $end_date;
    export_to_csv($csv_data, $headers, $filename);
}

/**
 * Export top products data
 */
function export_products_data($conn, $start_date, $end_date) {
    $data = get_top_products($conn, 100, $start_date, $end_date);
    
    $headers = ['Product Name', 'Units Sold', 'Revenue (₹)', 'Average Price (₹)'];
    $csv_data = [];
    
    foreach ($data as $row) {
        $units_sold = $row['total_sold'] ?? 0;
        $revenue = $row['revenue'] ?? 0;
        $avg_price = $units_sold > 0 ? ($revenue / $units_sold) : 0;
        
        $csv_data[] = [
            $row['name'],
            $units_sold,
            number_format($revenue, 2),
            number_format($avg_price, 2)
        ];
    }
    
    $filename = 'top_products_' . $start_date . '_to_' . $end_date;
    export_to_csv($csv_data, $headers, $filename);
}

/**
 * Export orders statistics
 */
function export_orders_data($conn, $start_date, $end_date) {
    $query = "SELECT 
                o.id,
                o.created_at,
                u.name as customer_name,
                u.email as customer_email,
                o.total_amount,
                o.status,
                o.payment_method
              FROM orders o
              LEFT JOIN users u ON o.user_id = u.id
              WHERE o.created_at BETWEEN ? AND ?
              ORDER BY o.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ss', $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $headers = ['Order ID', 'Date', 'Customer Name', 'Customer Email', 'Amount (₹)', 'Status', 'Payment Method'];
    $csv_data = [];
    
    while ($row = $result->fetch_assoc()) {
        $csv_data[] = [
            $row['id'],
            $row['created_at'],
            $row['customer_name'],
            $row['customer_email'],
            number_format($row['total_amount'], 2),
            ucfirst($row['status']),
            strtoupper($row['payment_method'])
        ];
    }
    
    $filename = 'orders_' . $start_date . '_to_' . $end_date;
    export_to_csv($csv_data, $headers, $filename);
}

/**
 * Export customers data
 */
function export_customers_data($conn, $start_date, $end_date) {
    $query = "SELECT 
                u.id,
                u.name,
                u.email,
                u.created_at,
                COUNT(o.id) as total_orders,
                COALESCE(SUM(o.total_amount), 0) as total_spent
              FROM users u
              LEFT JOIN orders o ON u.id = o.user_id AND o.status = 'completed'
              WHERE u.created_at BETWEEN ? AND ?
              GROUP BY u.id
              ORDER BY total_spent DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ss', $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $headers = ['Customer ID', 'Name', 'Email', 'Registered Date', 'Total Orders', 'Total Spent (₹)'];
    $csv_data = [];
    
    while ($row = $result->fetch_assoc()) {
        $csv_data[] = [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['created_at'],
            $row['total_orders'],
            number_format($row['total_spent'], 2)
        ];
    }
    
    $filename = 'customers_' . $start_date . '_to_' . $end_date;
    export_to_csv($csv_data, $headers, $filename);
}

/**
 * Export all orders (for orders page)
 */
function export_all_orders($conn) {
    $query = "SELECT 
                o.id,
                o.created_at,
                u.name as customer_name,
                u.email as customer_email,
                o.total_amount,
                o.status,
                o.payment_method,
                o.shipping_address
              FROM orders o
              LEFT JOIN users u ON o.user_id = u.id
              ORDER BY o.created_at DESC";
    
    $result = $conn->query($query);
    
    $headers = ['Order ID', 'Date', 'Customer Name', 'Email', 'Amount (₹)', 'Status', 'Payment', 'Shipping Address'];
    $csv_data = [];
    
    while ($row = $result->fetch_assoc()) {
        $csv_data[] = [
            $row['id'],
            $row['created_at'],
            $row['customer_name'],
            $row['customer_email'],
            number_format($row['total_amount'], 2),
            ucfirst($row['status']),
            strtoupper($row['payment_method']),
            $row['shipping_address']
        ];
    }
    
    export_to_csv($csv_data, $headers, 'all_orders_' . date('Y-m-d'));
}

/**
 * Export all products (for products page)
 */
function export_all_products($conn) {
    $query = "SELECT 
                p.id,
                p.name,
                c.name as category,
                p.price,
                p.stock,
                p.status,
                p.created_at
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              ORDER BY p.id DESC";
    
    $result = $conn->query($query);
    
    $headers = ['Product ID', 'Name', 'Category', 'Price (₹)', 'Stock', 'Status', 'Created Date'];
    $csv_data = [];
    
    while ($row = $result->fetch_assoc()) {
        $csv_data[] = [
            $row['id'],
            $row['name'],
            $row['category'],
            number_format($row['price'], 2),
            $row['stock'],
            ucfirst($row['status']),
            $row['created_at']
        ];
    }
    
    export_to_csv($csv_data, $headers, 'all_products_' . date('Y-m-d'));
}

/**
 * Export all users (for users page)
 */
function export_all_users($conn) {
    $query = "SELECT 
                u.id,
                u.name,
                u.email,
                u.phone,
                u.is_admin,
                u.created_at,
                COUNT(o.id) as total_orders
              FROM users u
              LEFT JOIN orders o ON u.id = o.user_id
              GROUP BY u.id
              ORDER BY u.created_at DESC";
    
    $result = $conn->query($query);
    
    $headers = ['User ID', 'Name', 'Email', 'Phone', 'Role', 'Registered Date', 'Total Orders'];
    $csv_data = [];
    
    while ($row = $result->fetch_assoc()) {
        $csv_data[] = [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['phone'],
            $row['is_admin'] ? 'Admin' : 'Customer',
            $row['created_at'],
            $row['total_orders']
        ];
    }
    
    export_to_csv($csv_data, $headers, 'all_users_' . date('Y-m-d'));
}

$conn->close();
?>
