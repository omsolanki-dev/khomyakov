<?php
// update_cart_ajax.php - Handle AJAX quantity updates

ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

include 'config.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart_id = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

    if ($cart_id <= 0 || $quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit();
    }

    // Get item info and stock
    $item_query = "SELECT c.id, c.product_id, c.size, p.price, p.stock 
                  FROM cart c 
                  JOIN products p ON c.product_id = p.id 
                  WHERE c.id = ? AND c.user_id = ?";
    $item_stmt = $conn->prepare($item_query);
    $item_stmt->bind_param("ii", $cart_id, $user_id);
    $item_stmt->execute();
    $item = $item_stmt->get_result()->fetch_assoc();

    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Item not found']);
        exit();
    }

    $available = get_current_stock($conn, $item['product_id'], $item['size']);
    
    if ($quantity > $available) {
        echo json_encode([
            'success' => false, 
            'message' => "Only $available units available.",
            'max_available' => $available
        ]);
        exit();
    }

    // Update quantity
    $update_query = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("iii", $quantity, $cart_id, $user_id);
    
    if ($update_stmt->execute()) {
        // Calculate new totals
        $cart_query = "SELECT SUM(c.quantity * p.price) as total 
                      FROM cart c 
                      JOIN products p ON c.product_id = p.id 
                      WHERE c.user_id = ?";
        $cart_stmt = $conn->prepare($cart_query);
        $cart_stmt->bind_param("i", $user_id);
        $cart_stmt->execute();
        $totals = $cart_stmt->get_result()->fetch_assoc();
        
        $subtotal = $totals['total'];
        $shipping = 0; // Calculated at checkout
        $tax = 0;
        $grand_total = $subtotal + $tax;
        
        $item_subtotal = $quantity * $item['price'];

        echo json_encode([
            'success' => true,
            'item_subtotal' => number_format($item_subtotal, 0),
            'cart_subtotal' => number_format($subtotal, 0),
            'shipping' => 'Calculated at checkout',
            'tax' => 'Inclusive',
            'grand_total' => number_format($grand_total, 0)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
