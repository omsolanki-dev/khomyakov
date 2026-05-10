<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Redirect to account as returns are disabled
header("Location: account.php");
exit();

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

if ($order_id === 0) {
    header("Location: account.php");
    exit();
}

// Fetch order
$order_query = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("ii", $order_id, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: account.php");
    exit();
}

$order = $order_result->fetch_assoc();

// Check eligibility
$order_date = strtotime($order['created_at']);
$days_since_order = (time() - $order_date) / (60 * 60 * 24);
$return_eligible = ($order['status'] == 'completed' && $days_since_order <= 7);

if (!$return_eligible) {
    header("Location: order-details.php?order_id=" . $order_id);
    exit();
}

// Fetch order items
$items_query = "SELECT oi.*, p.name, p.image,
                (SELECT COUNT(*) FROM order_returns WHERE order_item_id = oi.id) as has_return
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

$order_items = [];
while ($item = $items_result->fetch_assoc()) {
    $order_items[] = $item;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
    $return_type = isset($_POST['return_type']) ? $_POST['return_type'] : '';
    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
    
    if ($item_id <= 0 || !in_array($return_type, ['return', 'exchange']) || empty($reason)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Find the item
        $item_found = false;
        $selected_item = null;
        foreach ($order_items as $item) {
            if ($item['id'] == $item_id) {
                $item_found = true;
                $selected_item = $item;
                break;
            }
        }
        
        if (!$item_found || $selected_item['has_return'] > 0) {
            $error = 'Invalid item or return already requested.';
        } else {
            // Create return request
            $insert_query = "INSERT INTO order_returns (order_id, order_item_id, user_id, product_id, quantity, type, reason, status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("iiiisss", $order_id, $item_id, $user_id, $selected_item['product_id'], $selected_item['quantity'], $return_type, $reason);
            
            if ($insert_stmt->execute()) {
                $message = 'Return request submitted successfully. We will review it shortly.';
                // Redirect after 2 seconds
                header("refresh:2;url=my-returns.php");
            } else {
                $error = 'Failed to submit return request. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Return - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>html,body{height:100%;} body{display:flex;flex-direction:column;} body > section{flex:1;}</style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="auth-section">
        <div class="auth-container" style="max-width: 600px;">
            <a href="order-details.php?order_id=<?php echo $order_id; ?>" style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--color-navy); text-decoration: none; margin-bottom: 24px; opacity: 0.8;">
                <span>←</span> Back to order
            </a>

            <h2 style="margin-bottom: 12px;">Request return or exchange</h2>
            <p style="font-size: 14px; color: #707070; margin-bottom: 32px;">
                Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
            </p>

            <?php if ($message): ?>
                <div class="auth-alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="auth-alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <div class="auth-form-group">
                    <label for="item_id">Select item to return/exchange *</label>
                    <select id="item_id" name="item_id" class="form-v2-input" required>
                        <option value="">Choose an item</option>
                        <?php foreach ($order_items as $item): ?>
                            <?php if ($item['has_return'] == 0): ?>
                                <option value="<?php echo $item['id']; ?>">
                                    <?php echo htmlspecialchars($item['name']); ?> 
                                    <?php echo $item['size'] ? '(Size: '.$item['size'].')' : ''; ?> 
                                    - Qty: <?php echo $item['quantity']; ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="auth-form-group">
                    <label for="return_type">Type *</label>
                    <select id="return_type" name="return_type" class="form-v2-input" required>
                        <option value="">Select type</option>
                        <option value="return">Return (Refund)</option>
                        <option value="exchange">Exchange (Different size/color)</option>
                    </select>
                </div>

                <div class="auth-form-group">
                    <label for="reason">Reason for return/exchange *</label>
                    <textarea id="reason" name="reason" rows="4" class="form-v2-input" placeholder="Please describe the reason..." required style="resize: vertical; font-family: inherit;"></textarea>
                </div>

                <div style="background: #F8F9FA; padding: 16px; border-radius: 4px; margin-bottom: 24px;">
                    <p style="font-size: 13px; color: #707070; line-height: 1.6;">
                        <strong>Return Policy:</strong><br>
                        • Returns accepted within 7 days of delivery<br>
                        • Items must be unused and in original packaging<br>
                        • Refunds processed within 5-7 business days<br>
                        • Exchanges subject to availability
                    </p>
                </div>

                <button type="submit" class="auth-btn">Submit return request</button>
            </form>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>

