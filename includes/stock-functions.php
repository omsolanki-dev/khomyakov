<?php
// Stock Management Functions
// Include this file in config.php or create as separate utility

/**
 * Deduct stock when order is placed
 * @param mysqli $conn Database connection
 * @param int $order_id Order ID
 * @return bool Success status
 */
function deduct_stock_for_order($conn, $order_id) {
    // Get order items
    $items_query = "SELECT oi.*, p.name 
                    FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    WHERE oi.order_id = ?";
    $items_stmt = $conn->prepare($items_query);
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    while ($item = $items_result->fetch_assoc()) {
        $product_id = $item['product_id'];
        $quantity = $item['quantity'];
        $size = $item['size'];
        
        if (!empty($size)) {
            // Deduct from size_mapping
            $update_query = "UPDATE size_mapping 
                           SET stock = stock - ? 
                           WHERE product_id = ? AND size = ? AND stock >= ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("iisi", $quantity, $product_id, $size, $quantity);
            $update_stmt->execute();
            
            if ($update_stmt->affected_rows > 0) {
                // Log stock change
                log_stock_change($conn, $product_id, $size, -$quantity, 'order', $order_id, "Order #$order_id placed");
            }
        } else {
            // Deduct from products table
            $update_query = "UPDATE products 
                           SET stock = stock - ? 
                           WHERE id = ? AND stock >= ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("iii", $quantity, $product_id, $quantity);
            $update_stmt->execute();
            
            if ($update_stmt->affected_rows > 0) {
                // Log stock change
                log_stock_change($conn, $product_id, null, -$quantity, 'order', $order_id, "Order #$order_id placed");
            }
        }
    }
    
    return true;
}

/**
 * Restore stock when order is cancelled
 * @param mysqli $conn Database connection
 * @param int $order_id Order ID
 * @return bool Success status
 */
function restore_stock_for_order($conn, $order_id) {
    // Get order items
    $items_query = "SELECT oi.* 
                    FROM order_items oi 
                    WHERE oi.order_id = ?";
    $items_stmt = $conn->prepare($items_query);
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    while ($item = $items_result->fetch_assoc()) {
        $product_id = $item['product_id'];
        $quantity = $item['quantity'];
        $size = $item['size'];
        
        if (!empty($size)) {
            // Restore to size_mapping
            $update_query = "UPDATE size_mapping 
                           SET stock = stock + ? 
                           WHERE product_id = ? AND size = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("iis", $quantity, $product_id, $size);
            $update_stmt->execute();
            
            // Log stock change
            log_stock_change($conn, $product_id, $size, $quantity, 'cancellation', $order_id, "Order #$order_id cancelled");
        } else {
            // Restore to products table
            $update_query = "UPDATE products 
                           SET stock = stock + ? 
                           WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ii", $quantity, $product_id);
            $update_stmt->execute();
            
            // Log stock change
            log_stock_change($conn, $product_id, null, $quantity, 'cancellation', $order_id, "Order #$order_id cancelled");
        }
    }
    
    return true;
}

/**
 * Restore stock when return is completed
 * @param mysqli $conn Database connection
 * @param int $return_id Return ID
 * @return bool Success status
 */
function restore_stock_for_return($conn, $return_id) {
    // Get return details
    $return_query = "SELECT r.*, oi.size 
                     FROM order_returns r 
                     JOIN order_items oi ON r.order_item_id = oi.id 
                     WHERE r.id = ?";
    $return_stmt = $conn->prepare($return_query);
    $return_stmt->bind_param("i", $return_id);
    $return_stmt->execute();
    $return_result = $return_stmt->get_result();
    
    if ($return_data = $return_result->fetch_assoc()) {
        $product_id = $return_data['product_id'];
        $quantity = $return_data['quantity'];
        $size = $return_data['size'];
        
        if (!empty($size)) {
            // Restore to size_mapping
            $update_query = "UPDATE size_mapping 
                           SET stock = stock + ? 
                           WHERE product_id = ? AND size = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("iis", $quantity, $product_id, $size);
            $update_stmt->execute();
            
            // Log stock change
            log_stock_change($conn, $product_id, $size, $quantity, 'return', $return_id, "Return #$return_id completed");
        } else {
            // Restore to products table
            $update_query = "UPDATE products 
                           SET stock = stock + ? 
                           WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ii", $quantity, $product_id);
            $update_stmt->execute();
            
            // Log stock change
            log_stock_change($conn, $product_id, null, $quantity, 'return', $return_id, "Return #$return_id completed");
        }
    }
    
    return true;
}

/**
 * Log stock change to history
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param string|null $size Size (if applicable)
 * @param int $quantity_change Quantity change (positive or negative)
 * @param string $reason Reason for change
 * @param int|null $reference_id Reference ID (order_id, return_id, etc.)
 * @param string|null $notes Additional notes
 * @param int|null $created_by Admin user ID (if manual)
 * @return bool Success status
 */
function log_stock_change($conn, $product_id, $size, $quantity_change, $reason, $reference_id = null, $notes = null, $created_by = null) {
    $reference_type = null;
    if ($reason === 'order') $reference_type = 'order';
    elseif ($reason === 'cancellation') $reference_type = 'order';
    elseif ($reason === 'return') $reference_type = 'return';
    
    $insert_query = "INSERT INTO stock_history 
                    (product_id, size, quantity_change, reason, reference_id, reference_type, notes, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("isissssi", $product_id, $size, $quantity_change, $reason, $reference_id, $reference_type, $notes, $created_by);
    
    return $insert_stmt->execute();
}

/**
 * Check if product has sufficient stock
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $quantity Requested quantity
 * @param string|null $size Size (if applicable)
 * @return bool True if stock is sufficient
 */
function check_stock_availability($conn, $product_id, $quantity, $size = null) {
    if (!empty($size)) {
        // Check size_mapping
        $check_query = "SELECT stock FROM size_mapping WHERE product_id = ? AND size = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("is", $product_id, $size);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['stock'] >= $quantity;
        }
        return false;
    } else {
        // Check products table
        $check_query = "SELECT stock FROM products WHERE id = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("i", $product_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['stock'] >= $quantity;
        }
        return false;
    }
}

/**
 * Get current stock level
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param string|null $size Size (if applicable)
 * @return int Current stock level
 */
function get_current_stock($conn, $product_id, $size = null) {
    if (!empty($size)) {
        $query = "SELECT stock FROM size_mapping WHERE product_id = ? AND size = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $product_id, $size);
    } else {
        $query = "SELECT stock FROM products WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $product_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (int)$row['stock'];
    }
    
    return 0;
}

/**
 * Get low stock products
 * @param mysqli $conn Database connection
 * @param int $warning_threshold Warning threshold (default 10)
 * @param int $critical_threshold Critical threshold (default 5)
 * @return array Array of low stock products
 */
function get_low_stock_products($conn, $warning_threshold = 10, $critical_threshold = 5) {
    $low_stock = [];
    
    // 1. Get products that DON'T have sizes and are low on stock
    $query = "SELECT p.id, p.name, p.stock, p.category 
              FROM products p 
              LEFT JOIN size_mapping sm ON p.id = sm.product_id 
              WHERE sm.id IS NULL AND p.stock <= ? 
              ORDER BY p.stock ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $warning_threshold);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['level'] = $row['stock'] <= $critical_threshold ? 'critical' : 'warning';
        $row['size'] = null;
        $low_stock[] = $row;
    }
    
    // 2. Get specific size variants that are low on stock
    $query = "SELECT p.id, p.name, p.category, sm.size, sm.stock 
              FROM size_mapping sm 
              JOIN products p ON sm.product_id = p.id 
              WHERE sm.stock <= ? 
              ORDER BY sm.stock ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $warning_threshold);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['level'] = $row['stock'] <= $critical_threshold ? 'critical' : 'warning';
        $low_stock[] = $row;
    }
    
    return $low_stock;
}
?>
