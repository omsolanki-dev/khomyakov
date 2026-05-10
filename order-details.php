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

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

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

// Fetch order items with return status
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
    // Get primary image
    $display_image = $item['image'];
    $table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
    if ($table_check && $table_check->num_rows > 0) {
        $img_query = "SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
        $img_stmt = $conn->prepare($img_query);
        $img_stmt->bind_param("i", $item['product_id']);
        $img_stmt->execute();
        $img_result = $img_stmt->get_result();
        
        if ($img_result->num_rows > 0) {
            $img_data = $img_result->fetch_assoc();
            $display_image = $img_data['image_path'];
        }
    }
    
    if (strpos($display_image, 'http') === false) {
        if (strpos($display_image, '../uploads/') === 0) {
            $display_image = 'uploads/' . basename($display_image);
        } elseif (strpos($display_image, 'uploads/') !== 0 && !empty($display_image)) {
            $display_image = 'uploads/' . $display_image;
        }
    }
    
    $item['display_image'] = $display_image;
    $order_items[] = $item;
}

// Calculate if order is eligible for returns (within 7 days of delivery/completion)
$order_date = strtotime($order['created_at']);
$days_since_order = (time() - $order_date) / (60 * 60 * 24);
$return_eligible = ($order['status'] == 'completed' && $days_since_order <= 7);

// Get cart count
$cart_count = 0;
$cart_q = "SELECT SUM(quantity) as count FROM cart WHERE user_id = ?";
$cart_stmt = $conn->prepare($cart_q);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_res = $cart_stmt->get_result();
$cart_data = $cart_res->fetch_assoc();
$cart_count = $cart_data['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?> - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css"></head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="order-confirmation-section" style="padding-top: 140px;">
        <div class="container" style="max-width: 800px;">
            <!-- Back Navigation -->
            <a href="account.php" class="receipt-meta" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; margin-bottom: var(--space-xl); color: var(--color-near-black);">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Account
            </a>

            <!-- Header -->
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: var(--space-2xl); border-bottom: 1px solid var(--color-near-black); padding-bottom: var(--space-md);">
                <div>
                    <h1 class="account-block-title" style="margin-bottom: 4px; font-size: var(--font-size-2xl);">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h1>
                    <span class="receipt-meta">Placed on <?php echo date('F d, Y', strtotime($order['created_at'])); ?></span>
                </div>
                <div style="text-align: right;">
                    <span class="status-tag status-<?php echo $order['status']; ?>" style="font-size: 10px; padding: 6px 14px;">
                        <?php echo str_replace('_', ' ', $order['status']); ?>
                    </span>
                </div>
            </div>

            <!-- Tracking Stepper -->
            <?php
            $statuses = ['pending', 'processing', 'shipped', 'completed'];
            $current_status_index = array_search($order['status'], $statuses);
            if ($current_status_index === false && $order['status'] !== 'cancelled') $current_status_index = 0;
            
            // Override with live status if available
            if ($order['tracking_status'] === 'OUT FOR DELIVERY') {
                $current_status_index = 2.5; // Visual trick for intermediate state
            }
            ?>
            
            <?php if ($order['status'] !== 'cancelled'): ?>
                <div class="tracking-stepper" style="margin-bottom: var(--space-2xl); padding: var(--space-xl) 0; border-bottom: 1px solid var(--color-border);">
                    <div style="display: flex; justify-content: space-between; position: relative; width: 100%;">
                        <!-- Track Line -->
                        <div style="position: absolute; top: 12px; left: 0; width: 100%; height: 1px; background: var(--color-border); z-index: 1;"></div>
                        <div style="position: absolute; top: 12px; left: 0; width: <?php echo ($current_status_index / 3) * 100; ?>%; height: 1px; background: var(--rd-primary); z-index: 2; transition: width 1s ease;"></div>
                        
                        <?php 
                        $labels = ['Ordered', 'Processing', 'Shipped', 'Delivered'];
                        foreach ($labels as $index => $label): 
                            $is_active = $index <= $current_status_index;
                        ?>
                            <div style="text-align: center; z-index: 3; position: relative; width: 80px;">
                                <div style="width: 24px; height: 24px; border-radius: 50%; background: <?php echo $is_active ? 'var(--rd-primary)' : 'var(--color-off-white)'; ?>; border: 1px solid <?php echo $is_active ? 'var(--rd-primary)' : 'var(--color-border)'; ?>; margin: 0 auto 12px; display: flex; align-items: center; justify-content: center; transition: all 0.3s;">
                                    <?php if ($index < $current_status_index): ?>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3">
                                            <path d="M20 6L9 17l-5-5"/>
                                        </svg>
                                    <?php endif; ?>
                                </div>
                                <span class="receipt-meta" style="font-size: 10px; color: <?php echo $is_active ? 'var(--rd-primary)' : 'var(--color-gray)'; ?>; font-weight: <?php echo $is_active ? '500' : '400'; ?>;">
                                    <?php echo $label; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div style="background: rgba(217, 48, 37, 0.05); padding: var(--space-md); border: 1px solid rgba(217, 48, 37, 0.2); margin-bottom: var(--space-xl); text-align: center;">
                    <p class="receipt-meta" style="color: #d93025; margin-bottom: 0;">This order has been cancelled.</p>
                </div>
            <?php endif; ?>


            <!-- Desktop Grid Layout -->
            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: var(--space-2xl); align-items: start;">
                <!-- Main Items List -->
                <div>
                    <h3 class="receipt-meta" style="margin-bottom: var(--space-md); color: var(--color-near-black);">Items in Delivery</h3>
                    <div style="border-top: 1px solid var(--color-border);">
                        <?php foreach ($order_items as $item): ?>
                            <div class="order-receipt-item" style="padding: var(--space-lg) 0;">
                                <img src="<?php echo htmlspecialchars($item['display_image']); ?>" alt="" class="receipt-img" style="width: 70px; height: 90px;">
                                <div class="receipt-info" style="display: flex; flex-direction: column; justify-content: center;">
                                    <h4 style="font-size: 14px;"><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <span class="receipt-meta"><?php echo $item['size'] ? 'Size: '.$item['size'] : 'Standard'; ?> • Qty: <?php echo $item['quantity']; ?></span>
                                    
                                    <?php /* if ($item['has_return'] > 0): ?>
                                        <span class="receipt-meta" style="color: var(--color-error); margin-top: 4px; display: flex; align-items: center; gap: 4px;">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 4v14a2 2 0 002 2h14M23 20V6a2 2 0 00-2-2H9"/></svg>
                                            Return Requested
                                        </span>
                                    <?php endif; */ ?>
                                </div>
                                <div class="receipt-price" style="display: flex; align-items: center;">
                                    ₹<?php echo number_format($item['price'] * $item['quantity'], 0); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Receipt Sidebar -->
                <aside>
                    <div style="background: var(--color-off-white); padding: var(--space-lg); border: 1px solid var(--color-border);">
                        <h3 class="receipt-meta" style="margin-bottom: var(--space-lg); color: var(--color-near-black); padding-bottom: 8px; border-bottom: 1px solid var(--color-border);">Summary</h3>
                        
                        <div style="margin-bottom: var(--space-lg);">
                            <span class="receipt-meta" style="display: block; margin-bottom: 4px;">Shipping Destination</span>
                            <p class="receipt-price" style="font-size: 12px; line-height: 1.5; color: var(--color-gray);">
                                <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                                <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['state']); ?> <?php echo htmlspecialchars($order['zip_code']); ?>
                            </p>
                        </div>

                        <div style="margin-bottom: var(--space-lg);">
                            <span class="receipt-meta" style="display: block; margin-bottom: 4px;">Payment Method</span>
                            <p class="receipt-price" style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">
                                <?php echo str_replace('_', ' ', htmlspecialchars($order['payment_method'])); ?>
                            </p>
                        </div>

                        <?php if (!empty($order['awb_number'])): ?>
                            <div style="margin-bottom: var(--space-lg); padding-top: var(--space-md); border-top: 1px dotted var(--color-border);">
                                <span class="receipt-meta" style="display: block; margin-bottom: 4px;">Shipment Tracking</span>
                                <p class="receipt-price" style="font-size: 11px; margin-bottom: 8px;">
                                    <?php echo htmlspecialchars($order['courier_name'] ?? 'Courier'); ?>: <?php echo htmlspecialchars($order['awb_number']); ?>
                                </p>
                                <a href="https://shiprocket.co/tracking/<?php echo $order['awb_number']; ?>" target="_blank" class="address-action-btn" style="font-size: 9px;">Track Order →</a>
                            </div>
                        <?php endif; ?>

                        <div style="padding-top: var(--space-md); border-top: 1px solid var(--color-border);">
                            <div class="cart-summary-row" style="margin-bottom: 6px;">
                                <span class="receipt-meta">Subtotal</span>
                                <span class="receipt-price">₹<?php echo number_format($order['total_amount'] - ($order['shipping_price_inclusive'] ?? 0), 0); ?></span>
                            </div>
                            <div class="cart-summary-row" style="margin-bottom: 6px;">
                                <span class="receipt-meta">Shipping</span>
                                <span class="receipt-price">₹<?php echo number_format($order['shipping_price_inclusive'] ?? 0, 0); ?></span>
                            </div>
                            <div class="cart-summary-row" style="margin-bottom: 6px; padding-top: 10px; border-top: 1px dotted var(--color-border);">
                                <span class="receipt-meta">Grand Total</span>
                                <span class="receipt-price" style="font-weight: 600;">₹<?php echo number_format($order['total_amount'], 0); ?></span>
                            </div>
                            <span class="receipt-meta" style="font-size: 8px; display: block; text-align: right; opacity: 0.6;">Inclusive of all taxes</span>
                        </div>
                    </div>

                    <div style="margin-top: var(--space-lg); display: flex; flex-direction: column; gap: 10px;">
                        <?php if ($order['status'] !== 'pending_payment'): ?>
                            <a href="generate-invoice.php?order_id=<?php echo $order['id']; ?>" target="_blank" class="rd-btn-premium" style="width: 100%; text-align: center; text-decoration: none; padding: 12px; font-size: 12px;">Download Tax Invoice</a>
                        <?php endif; ?>
                        <div style="text-align: center;">
                            <a href="contact.php" class="receipt-meta" style="text-decoration: underline;">Need Assistance?</a>
                        </div>
                    </div>

                    <!-- Tracking Timeline -->
                    <?php 
                    $history = json_decode($order['status_history'] ?? '[]', true);
                    if (!empty($history)): 
                        usort($history, function($a, $b) { return strtotime($b['time']) - strtotime($a['time']); });
                    ?>
                        <div class="tracking-details-block" style="margin-top: var(--space-xl); background: #fff; padding: var(--space-lg); border: 1px solid var(--color-border);">
                            <h3 class="receipt-meta" style="margin-bottom: var(--space-lg); color: var(--color-near-black); font-size: 11px; text-transform: uppercase; letter-spacing: 1px;">Tracking Activity</h3>
                            <div style="position: relative; padding-left: 15px;">
                                <div style="position: absolute; left: 0; top: 5px; bottom: 5px; width: 1px; background: var(--color-border);"></div>
                                <?php foreach ($history as $index => $event): ?>
                                    <div style="position: relative; padding-bottom: 15px;">
                                        <div style="position: absolute; left: -19px; top: 4px; width: 7px; height: 7px; border-radius: 50%; background: <?php echo $index === 0 ? 'var(--rd-primary)' : 'var(--color-border)'; ?>; border: 1.5px solid white;"></div>
                                        <div style="font-size: 9px; color: var(--color-gray);"><?php echo date('d M, h:i A', strtotime($event['time'])); ?></div>
                                        <div style="font-size: 12px; font-weight: <?php echo $index === 0 ? '500' : '400'; ?>; color: <?php echo $index === 0 ? 'var(--color-near-black)' : 'var(--color-gray)'; ?>;">
                                            <?php echo htmlspecialchars($event['status']); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </aside>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>

