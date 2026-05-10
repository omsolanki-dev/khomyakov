<?php
/**
 * Analytics Functions
 * Data aggregation and analytics queries for the admin dashboard
 */

// Revenue Analytics
function get_revenue_by_period($conn, $start_date, $end_date) {
    $sql = "SELECT 
                DATE(created_at) as date,
                SUM(total_amount) as revenue,
                COUNT(*) as orders
            FROM orders 
            WHERE status = 'completed' 
            AND created_at BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_total_revenue($conn, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed' AND created_at BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
    } else {
        $sql = "SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'";
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

function get_average_order_value($conn, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT AVG(total_amount) as avg_value FROM orders WHERE status = 'completed' AND created_at BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
    } else {
        $sql = "SELECT AVG(total_amount) as avg_value FROM orders WHERE status = 'completed'";
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return round($result['avg_value'] ?? 0, 2);
}

// Product Analytics
function get_top_products($conn, $limit = 10, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT 
                    p.id,
                    p.name,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.quantity * oi.price) as revenue
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.status = 'completed'
                AND o.created_at BETWEEN ? AND ?
                GROUP BY p.id, p.name
                ORDER BY revenue DESC
                LIMIT ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $start_date, $end_date, $limit);
    } else {
        $sql = "SELECT 
                    p.id,
                    p.name,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.quantity * oi.price) as revenue
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.status = 'completed'
                GROUP BY p.id, p.name
                ORDER BY revenue DESC
                LIMIT ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $limit);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_sales_by_category($conn, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT 
                    p.category,
                    COUNT(DISTINCT oi.order_id) as orders,
                    SUM(oi.quantity) as items_sold,
                    SUM(oi.quantity * oi.price) as revenue
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.status = 'completed'
                AND o.created_at BETWEEN ? AND ?
                GROUP BY p.category
                ORDER BY revenue DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
    } else {
        $sql = "SELECT 
                    p.category,
                    COUNT(DISTINCT oi.order_id) as orders,
                    SUM(oi.quantity) as items_sold,
                    SUM(oi.quantity * oi.price) as revenue
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.status = 'completed'
                GROUP BY p.category
                ORDER BY revenue DESC";
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Customer Analytics
function get_new_customers_count($conn, $start_date, $end_date) {
    $sql = "SELECT COUNT(*) as count FROM users WHERE created_at BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'] ?? 0;
}

function get_total_customers($conn) {
    $sql = "SELECT COUNT(*) as count FROM users";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return $row['count'] ?? 0;
}

// Order Analytics
function get_orders_count($conn, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT COUNT(*) as count FROM orders WHERE created_at BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
    } else {
        $sql = "SELECT COUNT(*) as count FROM orders";
        $result = $conn->query($sql);
        $result = $result->fetch_assoc();
    }
    return $result['count'] ?? 0;
}

function get_orders_by_status($conn, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT status, COUNT(*) as count FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY status";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $sql = "SELECT status, COUNT(*) as count FROM orders GROUP BY status";
        $result = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    return $result;
}

function get_orders_by_payment_method($conn, $start_date = null, $end_date = null) {
    if ($start_date && $end_date) {
        $sql = "SELECT payment_method, COUNT(*) as count FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY payment_method";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $sql = "SELECT payment_method, COUNT(*) as count FROM orders GROUP BY payment_method";
        $result = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    return $result;
}

// Comparison Functions
function get_percentage_change($current, $previous) {
    if ($previous == 0) return $current > 0 ? 100 : 0;
    return round((($current - $previous) / $previous) * 100, 1);
}

function get_date_range($period) {
    $end_date = date('Y-m-d 23:59:59');
    
    switch($period) {
        case 'today':
            $start_date = date('Y-m-d 00:00:00');
            break;
        case '7days':
            $start_date = date('Y-m-d 00:00:00', strtotime('-7 days'));
            break;
        case '30days':
            $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
            break;
        case '90days':
            $start_date = date('Y-m-d 00:00:00', strtotime('-90 days'));
            break;
        case 'this_month':
            $start_date = date('Y-m-01 00:00:00');
            break;
        case 'last_month':
            $start_date = date('Y-m-01 00:00:00', strtotime('first day of last month'));
            $end_date = date('Y-m-t 23:59:59', strtotime('last day of last month'));
            break;
        case 'this_year':
            $start_date = date('Y-01-01 00:00:00');
            break;
        default:
            $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
    }
    
    return ['start' => $start_date, 'end' => $end_date];
}

function get_previous_period_dates($start_date, $end_date) {
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $diff = $start->diff($end)->days;
    
    $prev_end = clone $start;
    $prev_end->modify('-1 day');
    $prev_start = clone $prev_end;
    $prev_start->modify('-' . $diff . ' days');
    
    return [
        'start' => $prev_start->format('Y-m-d 00:00:00'),
        'end' => $prev_end->format('Y-m-d 23:59:59')
    ];
}
?>
