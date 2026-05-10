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
    header("Location: index.php");
    exit();
}

// Fetch order
$order_query = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("ii", $order_id, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$order = $order_result->fetch_assoc();

// Fetch order items
$items_query = "SELECT oi.*, p.name, p.image FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

// Fetch images for each item
$order_items = [];
while ($item = $items_result->fetch_assoc()) {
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

// Calculate totals
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $order['shipping_price_inclusive'] ?? 0;
$tax = 0;
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Order Confirmation";
    $meta_description = "Thank you for your purchase at " . BRAND_NAME . ". Your order has been successfully placed.";
    include 'includes/head.php';
?>
    <style>
        .order-confirmation-section {
            padding-top: 40px;
            padding-bottom: 80px;
            min-height: 70vh;
        }
        
        .order-conf-container {
            max-width: 700px;
            margin: 0 auto;
            text-align: center;
        }
        
        .order-success-mark {
            width: 60px;
            height: 60px;
            border: 2px solid var(--rd-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 40px;
            color: var(--rd-primary);
        }
        
        .order-conf-title {
            font-size: 20px;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 15px;
            font-weight: 400;
        }
        
        .order-conf-subtitle {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.6;
            margin-bottom: 60px;
        }
        
        .order-details-card {
            background: #f8f7f5;
            border: 1px solid var(--rd-primary);
            padding: 50px;
            text-align: left;
            margin-bottom: 40px;
        }
        
        .order-header-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--rd-border);
        }
        
        .order-header-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--rd-text-muted);
        }
        
        .order-receipt-item {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            align-items: center;
        }
        
        .receipt-img {
            width: 60px;
            height: 80px;
            object-fit: cover;
            background: #fff;
        }
        
        .receipt-info {
            flex: 1;
        }
        
        .receipt-info h4 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
            font-weight: 400;
        }
        
        .receipt-meta-text {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--rd-text-muted);
        }
        
        .receipt-price-text {
            font-size: 13px;
            font-weight: 400;
        }
        
        .order-summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 13px;
        }
        
        .order-summary-total {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--rd-primary);
        }
        
        .order-summary-total .receipt-meta-text {
            color: var(--rd-primary);
            font-weight: 400;
        }
        
        .order-summary-total .receipt-price-text {
            font-size: 16px;
            font-weight: 400;
        }
        
        .shipping-info {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px dotted var(--rd-border);
        }
        
        .shipping-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--rd-text-muted);
            display: block;
            margin-bottom: 10px;
        }
        
        .shipping-address {
            font-size: 13px;
            line-height: 1.6;
            font-weight: 400;
        }
        
        .order-actions {
            margin-top: 50px;
        }
        
        .primary-btn {
            background: var(--rd-primary);
            color: white;
            border: none;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            font-weight: 500;
            padding: 20px 60px;
            cursor: pointer;
            transition: background 0.3s;
            font-family: var(--rd-font);
            font-size: 11px;
            text-decoration: none;
            display: inline-block;
        }
        
        .primary-btn:hover {
            background: #000;
        }
        
        .secondary-link {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            text-decoration: none;
            color: var(--rd-primary);
            margin-top: 25px;
            display: inline-block;
        }
    </style>
</head>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>

    <section class="order-confirmation-section">
        <div class="order-conf-container">
            <!-- Success Mark -->
            <div class="order-success-mark">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>

            <h1 class="order-conf-title">Order Confirmed</h1>
            <p class="order-conf-subtitle">Your selection from the collection has been reserved</p>

            <div class="order-details-card">
                <div class="order-header-row">
                    <span class="order-header-label">Reference #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    <span class="order-header-label"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                </div>

                <!-- Items Receipt -->
                <div style="margin-bottom: 40px;">
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-receipt-item">
                            <img src="<?php echo htmlspecialchars($item['display_image']); ?>" alt="" class="receipt-img">
                            <div class="receipt-info">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <span class="receipt-meta-text"><?php echo $item['size'] ? 'Size: '.$item['size'] : 'Standard'; ?> • Qty: <?php echo $item['quantity']; ?></span>
                            </div>
                            <div class="receipt-price-text">
                                ₹<?php echo number_format($item['price'] * $item['quantity'], 0); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Totals Breakdown -->
                <div style="border-top: 1px solid var(--rd-border); padding-top: 30px;">
                    <div class="order-summary-row">
                        <span class="receipt-meta-text">Subtotal</span>
                        <span class="receipt-price-text">₹<?php echo number_format($subtotal, 0); ?></span>
                    </div>
                    <div class="order-summary-row">
                        <span class="receipt-meta-text">Shipping</span>
                        <span class="receipt-price-text">₹<?php echo number_format($shipping, 0); ?></span>
                    </div>
                    <div class="order-summary-row">
                        <span class="receipt-meta-text">Tax (GST)</span>
                        <span class="receipt-price-text" style="opacity: 0.6; font-size: 10px;">Inclusive</span>
                    </div>
                    <div class="order-summary-row order-summary-total">
                        <span class="receipt-meta-text">Grand Total</span>
                        <span class="receipt-price-text">₹<?php echo number_format($order['total_amount'], 0); ?></span>
                    </div>
                </div>

                <div class="shipping-info">
                    <span class="shipping-label">Ship To:</span>
                    <p class="shipping-address">
                        <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                        <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['state']); ?> <?php echo htmlspecialchars($order['zip_code']); ?>
                    </p>
                </div>
            </div>

            <!-- CTA -->
            <div class="order-actions">
                <a href="account.php" class="rd-btn-premium" style="display: inline-block; min-width: 150px; padding: 12px 24px !important; font-size: 10px !important; text-decoration: none !important;">View Dashboard</a>
                <div>
                    <a href="shop.php" class="secondary-link">Continue Exploring</a>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>

