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

$user_id = $_SESSION['user_id'];
$message = '';

// Handle remove from cart
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);
    $delete_query = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("ii", $cart_id, $user_id);
    $delete_stmt->execute();
    $message = 'Item removed from cart';
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    $errors = [];
    foreach ($_POST['quantity'] as $cart_id => $quantity) {
        $quantity = intval($quantity);
        if ($quantity > 0) {
            $item_query = "SELECT product_id, size FROM cart WHERE id = ? AND user_id = ?";
            $item_stmt = $conn->prepare($item_query);
            $item_stmt->bind_param("ii", $cart_id, $user_id);
            $item_stmt->execute();
            $item_info = $item_stmt->get_result()->fetch_assoc();
            
            if ($item_info) {
                $available = get_current_stock($conn, $item_info['product_id'], $item_info['size']);
                if ($quantity > $available) {
                    $errors[] = "Only $available units available for some items.";
                    $quantity = $available;
                }
                
                $update_query = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("iii", $quantity, $cart_id, $user_id);
                $update_stmt->execute();
            }
        }
    }
    if (!empty($errors)) {
        $message = implode(" ", $errors);
    } else {
        $message = 'Cart updated';
    }
}

// Fetch cart items
$query = "SELECT c.id, c.quantity, c.size, p.id as product_id, p.name, p.price, p.image, p.stock 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
$cart_items = [];
while ($item = $result->fetch_assoc()) {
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
    $item['available_stock'] = get_current_stock($conn, $item['product_id'], $item['size']);
    
    // Check if product requires size
    $size_check_query = "SELECT COUNT(*) as count FROM size_mapping WHERE product_id = ?";
    $size_check_stmt = $conn->prepare($size_check_query);
    $size_check_stmt->bind_param("i", $item['product_id']);
    $size_check_stmt->execute();
    $has_sizes = $size_check_stmt->get_result()->fetch_assoc()['count'] > 0;
    $item['requires_size'] = $has_sizes;
    $item['size_missing'] = ($has_sizes && empty($item['size']));

    if ($item['quantity'] > $item['available_stock']) {
        if ($item['available_stock'] > 0) {
            $update_cart = "UPDATE cart SET quantity = ? WHERE id = ?";
            $up_stmt = $conn->prepare($update_cart);
            $up_stmt->bind_param("ii", $item['available_stock'], $item['id']);
            $up_stmt->execute();
            $item['quantity'] = $item['available_stock'];
        }
    }

    $item_total = $item['price'] * $item['quantity'];
    $total += $item_total;
    $cart_items[] = $item;
}

$shipping = 0; // Calculated at checkout
$tax = 0; // Prices are inclusive of all taxes
$grand_total = $total + $tax;

$incomplete_selection = false;
foreach ($cart_items as $item) {
    if ($item['size_missing']) {
        $incomplete_selection = true;
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Shopping Bag";
    $meta_description = "Review your selections and prepare for a secure checkout at " . BRAND_NAME . ".";
    include 'includes/head.php';
?>
    <style>
        body {
            background: #F8F7F5;
            color: var(--rd-primary);
        }
        
        .cart-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 120px 20px 60px;
        }
        
        .cart-title {
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 4px;
            margin-bottom: 60px;
            text-align: center;
            font-weight: 500;
        }
        
        .cart-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 60px;
            align-items: flex-start;
        }
        
        .cart-items-list {
            display: flex;
            flex-direction: column;
        }
        
        .cart-item-card {
            background: #f8f7f5;
            padding: 25px;
            display: flex;
            gap: 30px;
            border: 1px solid var(--rd-primary);
            margin-bottom: 20px;
            transition: none;
        }
        
        .item-img {
            width: 140px;
            height: 190px;
            object-fit: cover;
            background: #f8f7f5;
        }
        
        .item-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .item-name {
            font-size: 14px;
            color: var(--rd-primary);
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 500;
        }
        
        .item-meta {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--rd-text-muted);
        }
        
        .item-price {
            font-size: 14px;
            color: var(--rd-primary);
            letter-spacing: 0.5px;
        }
        
        .item-stock-low {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #d93025;
        }
        
        .item-actions {
            display: flex;
            gap: 30px;
            margin-top: auto;
            align-items: center;
        }
        
        .qty-input {
            width: 50px;
            padding: 8px 0;
            border: none;
            border-bottom: 1px solid var(--rd-border);
            text-align: center;
            background: transparent;
            font-family: var(--rd-font);
            font-size: 13px;
            transition: border-color 0.3s;
        }
        
        .qty-input:focus {
            outline: none;
            border-bottom-color: var(--rd-primary);
        }
        
        .remove-link {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--rd-text-muted);
            text-decoration: none;
            border-bottom: 1px solid transparent;
            padding-bottom: 2px;
            transition: all 0.2s;
        }
        
        .remove-link:hover {
            color: var(--rd-primary);
            border-bottom-color: var(--rd-primary);
        }
        
        .item-total-price {
            font-size: 14px;
            letter-spacing: 0.5px;
            text-align: right;
            min-width: 100px;
        }
        
        .cart-summary-box {
            background: #f8f7f5;
            padding: 40px;
            position: sticky;
            top: 100px;
            border: 1px solid var(--rd-primary);
        }
        
        .summary-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 40px;
            font-weight: 600;
            padding-bottom: 15px;
            border-bottom: 1px solid #000;
        }
        
        .summary-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        
        .summary-total {
            margin-top: 40px;
            padding-top: 40px;
            border-top: 1px solid var(--rd-border);
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        .checkout-btn {
            width: 100%;
            padding: 16px;
            background: transparent;
            color: var(--rd-primary);
            border: 1px solid var(--rd-primary);
            font-family: var(--rd-font);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            margin-top: 50px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .checkout-btn:hover {
            background: var(--rd-primary);
            color: white;
        }
        
        .trust-text {
            margin-top: 60px;
            text-align: center;
            font-size: 9px;
            color: var(--rd-text-muted);
            line-height: 2;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.6;
        }
        
        .empty-cart {
            text-align: center;
            padding: 100px 20px;
        }
        
        .empty-cart h2 {
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 20px;
            font-weight: 400;
        }
        
        .empty-cart p {
            font-size: 13px;
            color: var(--rd-text-muted);
            margin-bottom: 40px;
            letter-spacing: 0.5px;
        }
        
        @media (max-width: 968px) {
            .cart-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            
            .cart-summary-box {
                position: static;
                padding: 30px 20px;
            }
            
            .cart-item-card {
                flex-direction: row;
                gap: 20px;
                padding: 20px;
            }
            
            .item-img {
                width: 100px;
                height: 135px;
            }

            .item-info {
                gap: 10px;
            }

            .item-name {
                font-size: 12px;
                letter-spacing: 1px;
            }

            .item-actions {
                flex-wrap: wrap;
                gap: 15px;
            }
            
            .item-total-price {
                text-align: right;
                min-width: auto;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .cart-item-card {
                gap: 15px;
            }
            .item-img {
                width: 80px;
                height: 110px;
            }
            .item-actions {
                gap: 10px;
            }
            .remove-link {
                font-size: 9px;
            }
        }

        .size-missing-warning {
            border-color: #d93025 !important;
            background: #fffafa !important;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="cart-wrapper">
        <h1 class="cart-title">Shopping Cart (<?php echo count($cart_items); ?>)</h1>
        
        <?php if ($message): ?>
            <div class="rd-alert rd-alert-success" style="margin-bottom: 32px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (count($cart_items) > 0): ?>
            <div class="cart-grid">
                <div class="cart-items-list">
                    <form method="POST" id="cart-form">
                        <input type="hidden" name="update_cart" value="1">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item-card <?php echo $item['size_missing'] ? 'size-missing-warning' : ''; ?>">
                                <a href="product.php?id=<?php echo $item['product_id']; ?>">
                                    <img src="<?php echo htmlspecialchars($item['display_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="item-img">
                                </a>
                                
                                <div class="item-info">
                                    <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                        <a href="product.php?id=<?php echo $item['product_id']; ?>" class="item-name">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </a>
                                        <div class="item-total-price" id="item-total-<?php echo $item['id']; ?>">
                                            ₹<?php echo number_format($item['price'] * $item['quantity'], 0); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="item-meta">
                                        <?php if ($item['size_missing']): ?>
                                            <span style="color: #d93025; font-weight: 600;">Size selection required</span>
                                        <?php else: ?>
                                            <?php echo $item['size'] ? 'Size: ' . $item['size'] : 'Standard'; ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($item['quantity'] > 1): ?>
                                        <div class="item-price" style="color: var(--rd-text-muted); font-size: 11px;">
                                            ₹<?php echo number_format($item['price'], 0); ?> per unit
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($item['available_stock'] <= 5): ?>
                                        <div class="item-stock-low">
                                            <?php echo ($item['available_stock'] <= 0) ? 'Out of Stock' : 'Only ' . $item['available_stock'] . ' left'; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="item-actions">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <span style="font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: var(--rd-text-muted);">Qty</span>
                                            <input type="number" 
                                                   class="qty-input"
                                                   data-cart-id="<?php echo $item['id']; ?>"
                                                   name="quantity[<?php echo $item['id']; ?>]" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" 
                                                   max="<?php echo max(1, $item['available_stock']); ?>"
                                                   onchange="updateCartQuantity(this);">
                                        </div>
                                        
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                           class="remove-link" 
                                           onclick="return confirm('Remove this item?');">
                                            Remove
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </form>
                </div>
                
                <div class="cart-summary-box">
                    <div class="summary-title">Order Summary</div>
                    
                    <div class="summary-line">
                        <span>Subtotal</span>
                        <span id="cart-subtotal">₹<?php echo number_format($total, 0); ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Shipping</span>
                        <span id="cart-shipping" style="font-size: 11px; opacity: 0.8;">Calculated at checkout</span>
                    </div>
                    <div class="summary-line" style="opacity: 0.6; font-size: 11px;">
                        <span>GST</span>
                        <span id="cart-tax">Inclusive</span>
                    </div>
                    
                    <div class="summary-total">
                        <span>Total</span>
                        <span id="cart-grand-total">₹<?php echo number_format($grand_total, 0); ?></span>
                    </div>
                    
                    <?php if ($incomplete_selection): ?>
                        <div class="size-alert-box" style="margin-top: 30px; padding: 15px; border: 1px solid #d93025; color: #d93025; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; text-align: center;">
                            Please select a size for all items before proceeding
                        </div>
                        <button disabled class="checkout-btn" style="opacity: 0.5; cursor: not-allowed;">Proceed to Checkout</button>
                    <?php else: ?>
                        <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>
                    <?php endif; ?>
                    
                    <div class="trust-text">
                        Secure Transaction<br>
                        Carbon Neutral Shipping
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <h2>Your bag is empty</h2>
                <p>Add items to get started</p>
                <a href="shop.php" class="checkout-btn" style="max-width: 200px; margin: 0 auto;">Browse Collection</a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script>
    function updateCartQuantity(input) {
        const cartId = input.getAttribute('data-cart-id');
        const quantity = input.value;
        const itemTotalElement = document.getElementById(`item-total-${cartId}`);
        const subtotalElement = document.getElementById('cart-subtotal');
        const shippingElement = document.getElementById('cart-shipping');
        const taxElement = document.getElementById('cart-tax');
        const grandTotalElement = document.getElementById('cart-grand-total');

        // Optional: Show loading state
        input.style.opacity = '0.5';
        if (itemTotalElement) itemTotalElement.style.opacity = '0.5';

        const formData = new FormData();
        formData.append('cart_id', cartId);
        formData.append('quantity', quantity);

        fetch('update_cart_ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            input.style.opacity = '1';
            if (itemTotalElement) itemTotalElement.style.opacity = '1';

            if (data.success) {
                if (itemTotalElement) itemTotalElement.innerText = `₹${data.item_subtotal}`;
                if (subtotalElement) subtotalElement.innerText = `₹${data.cart_subtotal}`;
                if (shippingElement) shippingElement.innerText = data.shipping;
                if (taxElement) taxElement.innerText = `₹${data.tax}`;
                if (grandTotalElement) grandTotalElement.innerText = `₹${data.grand_total}`;
            } else {
                showToast(data.message || 'Error updating cart');
                if (data.max_available) {
                    input.value = data.max_available;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            input.style.opacity = '1';
            if (itemTotalElement) itemTotalElement.style.opacity = '1';
            showToast('Something went wrong. Please try again.');
        });
    }
    </script>
</body>
</html>
