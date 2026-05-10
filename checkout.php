<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
include_once 'email-config.php';
include_once 'includes/gst-helpers.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user info
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get cart items
$cart_query = "SELECT c.id, c.quantity, c.size, p.id as product_id, p.name, p.price, p.image 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_query);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$total = 0;
$cart_items = [];
while ($item = $cart_result->fetch_assoc()) {
    // Determine the image to display
    $display_image = $item['image']; // Initial fallback

    // Try to get primary image from product_images table if it exists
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
    
    // Normalize path
    if (strpos($display_image, 'http') === false) {
        if (strpos($display_image, '../uploads/') === 0) {
            $display_image = 'uploads/' . basename($display_image);
        } elseif (strpos($display_image, 'uploads/') !== 0 && !empty($display_image)) {
            $display_image = 'uploads/' . $display_image;
        }
    }
    
    $item['display_image'] = $display_image;
    
    // Check if product requires size
    $size_check_query = "SELECT COUNT(*) as count FROM size_mapping WHERE product_id = ?";
    $size_check_stmt = $conn->prepare($size_check_query);
    $size_check_stmt->bind_param("i", $item['product_id']);
    $size_check_stmt->execute();
    $has_sizes = $size_check_stmt->get_result()->fetch_assoc()['count'] > 0;
    
    if ($has_sizes && empty($item['size'])) {
        header("Location: cart.php");
        exit();
    }
    
    $item_total = $item['price'] * $item['quantity'];
    $total += $item_total;
    $cart_items[] = $item;
}

if (count($cart_items) === 0) {
    header("Location: cart.php");
    exit();
}

$shipping = 0;
$shipping_display = "Select address to calculate";
$tax_data = calculateGST($total, 5); // Assuming average 5% for display
$tax = $tax_data['gst']; 
$grand_total = $total + $shipping;



// Addresses: load saved addresses
$create_addresses_table = "CREATE TABLE IF NOT EXISTS user_addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'India',
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (is_default)
)";
$conn->query($create_addresses_table);

$addresses = [];
$addr_query = "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC";
$addr_stmt = $conn->prepare($addr_query);
$addr_stmt->bind_param("i", $user_id);
$addr_stmt->execute();
$addr_result = $addr_stmt->get_result();
while ($row = $addr_result->fetch_assoc()) {
    $addresses[] = $row;
}

$store_state_code_query = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = 'store_state_code'");
$store_state_code = $store_state_code_query->fetch_assoc()['setting_value'] ?? '24';

// Automatically calculate fallback shipping for the default address on initial load
if (count($addresses) > 0) {
    $default_addr = $addresses[0]; // Ordered by is_default DESC
    
    // We will let JavaScript fetch the exact rate from Shiprocket on page load.
    // Set initial display to Calculating...
    $shipping = ($default_addr['state_code'] === $store_state_code) ? 80 : 149; // Temporary until JS loads
    $shipping_display = "Calculating...";
    $grand_total = $total + $shipping;
}

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $selected_address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
    $payment_method = $_POST['payment_method'];

    if ($payment_method === 'cod') {
        $error = 'Cash on Delivery is no longer available. Please use an online payment method.';
    }

    $phone = '';

    if ($selected_address_id > 0) {
        $address_query = "SELECT address_line1, address_line2, city, state, state_code, zip, phone FROM user_addresses WHERE id = ? AND user_id = ?";
        $address_stmt = $conn->prepare($address_query);
        $address_stmt->bind_param("ii", $selected_address_id, $user_id);
        $address_stmt->execute();
        $address_result = $address_stmt->get_result();
        if ($address_result->num_rows > 0) {
            $addr = $address_result->fetch_assoc();
            $address = $addr['address_line1'];
            if (!empty($addr['address_line2'])) {
                $address .= ', ' . $addr['address_line2'];
            }
            $city = $addr['city'];
            $state = $addr['state'];
            $state_code = $addr['state_code'] ?? '';
            $zip = $addr['zip'];
            $phone = $addr['phone'] ?? '';
        } else {
            $error = 'Selected address not found. Please enter your address again.';
        }
    } else {
        $address1 = trim($_POST['address']);
        $address2 = trim($_POST['address2'] ?? '');
        $city = trim($_POST['city']);
        $state_info = trim($_POST['state_info'] ?? '');
        if (!empty($state_info)) {
            $parts = explode('|', $state_info);
            $state = $parts[0];
            $state_code = $parts[1] ?? '';
        }
        $zip = trim($_POST['zip']);
        $phone = trim($_POST['phone'] ?? '');
        $address = $address1;
        if (!empty($address2)) {
            $address .= ', ' . $address2;
        }
        
        // Save address if checkbox is checked
        if (isset($_POST['save_address']) && $_POST['save_address'] == '1') {
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $full_name = trim($first_name . ' ' . $last_name);
            $phone = trim($_POST['phone'] ?? '');
            
            if (!empty($full_name) && !empty($phone)) {
                // Check if this is the first address for this user
                $check_query = "SELECT COUNT(*) as count FROM user_addresses WHERE user_id = ?";
                $check_stmt = $conn->prepare($check_query);
                $check_stmt->bind_param("i", $user_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                $count_data = $check_result->fetch_assoc();
                $is_first = ($count_data['count'] == 0) ? 1 : 0;
                
                // Insert the new address
                $save_addr_query = "INSERT INTO user_addresses (user_id, full_name, phone, address_line1, address_line2, city, state, state_code, zip, country, is_default) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'India', ?)";
                $save_addr_stmt = $conn->prepare($save_addr_query);
                $save_addr_stmt->bind_param("issssssssi", $user_id, $full_name, $phone, $address1, $address2, $city, $state, $state_code, $zip, $is_first);
                $save_addr_stmt->execute();
            }
        }
    }

    if (empty($error)) {
        if (empty($address)) { $error = 'Shipping address is required.'; }
        else if (empty($city)) { $error = 'City is required.'; }
        else if (empty($state)) { $error = 'State is required.'; }
        else if (empty($zip)) { $error = 'Pincode is required.'; }
        else if (empty($phone)) { $error = 'Mobile number is required.'; }
    }

    if (empty($error)) {
        // Validate stock availability before placing order
        foreach ($cart_items as $item) {
            $size = isset($item['size']) ? $item['size'] : null;
            if (!check_stock_availability($conn, $item['product_id'], $item['quantity'], $size)) {
                $error = 'Sorry, ' . htmlspecialchars($item['name']) . ($size ? " (Size: $size)" : '') . ' is out of stock or insufficient quantity available.';
                break;
            }
        }
    }
    
    if (empty($error)) {
        // Initial status is pending_payment (default for online payments)
        $initial_status = 'pending_payment';
        
        // Get Store State Code
        $store_state_code_query = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = 'store_state_code'");
        $store_state_code = $store_state_code_query->fetch_assoc()['setting_value'] ?? '24';

        // Get shipping from POST or recalculate securely
        $shipping_charge = isset($_POST['shipping_charge']) ? (float)$_POST['shipping_charge'] : null;
        
        // Validation & Fallback: If no charge was provided from JS or it's unusually low, fallback to formula
        if ($shipping_charge === null || $shipping_charge < 50) {
            $shipping_charge = ($state_code === $store_state_code) ? 80 : 149;
        }
        
        // Shipping GST (18%)
        $ship_gst_data = calculateGST($shipping_charge, 18);
        $shipping_taxable = $ship_gst_data['taxable'];
        $shipping_gst = $ship_gst_data['gst'];

        $grand_total = $total + $shipping_charge;

        // Generate Invoice Number (KH-XXXX)
        $inv_query = "SELECT MAX(id) as max_id FROM orders";
        $max_id = $conn->query($inv_query)->fetch_assoc()['max_id'] ?? 0;
        $invoice_number = "KH-" . str_pad($max_id + 1, 4, '0', STR_PAD_LEFT);

        $order_query = "INSERT INTO orders (user_id, phone, total_amount, shipping_address, city, state, customer_state_code, zip_code, payment_method, status, shipping_taxable, shipping_gst, shipping_price_inclusive, invoice_number, created_at) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $order_stmt = $conn->prepare($order_query);
        $order_stmt->bind_param("isdsssssssddds", $user_id, $phone, $grand_total, $address, $city, $state, $state_code, $zip, $payment_method, $initial_status, $shipping_taxable, $shipping_gst, $shipping_charge, $invoice_number);

        if ($order_stmt->execute()) {
            $order_id = $conn->insert_id;

            // Add order items with GST Snapshot
            foreach ($cart_items as $item) {
                // Get product details for snapshot
                $prod_query = "SELECT hsn_code, gst_rate, weight_grams FROM products WHERE id = ?";
                $prod_stmt = $conn->prepare($prod_query);
                $prod_stmt->bind_param("i", $item['product_id']);
                $prod_stmt->execute();
                $prod = $prod_stmt->get_result()->fetch_assoc();
                
                $hsn = $prod['hsn_code'] ?? '';
                $rate = $prod['gst_rate'] ?? 5;
                $weight = $prod['weight_grams'] ?? 500;
                
                $gst_data = calculateGST($item['price'], $rate);
                $taxable = $gst_data['taxable'];
                $gst_total = $gst_data['gst'];
                
                $split = getTaxSplit($gst_total, $state_code, $store_state_code);
                
                $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price, size, hsn_code, gst_rate, taxable_value, gst_amount, cgst, sgst, igst, price_inclusive, weight_grams) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $item_stmt = $conn->prepare($item_query);
                $size = isset($item['size']) ? $item['size'] : NULL;
                $item_stmt->bind_param("iidisssddddddi", 
                    $order_id, $item['product_id'], $item['quantity'], $item['price'], $size,
                    $hsn, $rate, $taxable, $gst_total, $split['cgst'], $split['sgst'], $split['igst'], $item['price'],
                    $weight
                );
                $item_stmt->execute();
            }
            
            // Deduct stock for the order
            deduct_stock_for_order($conn, $order_id);

            $user_query = "SELECT name, email FROM users WHERE id = ?";
            $user_stmt = $conn->prepare($user_query);
            $user_stmt->bind_param("i", $user_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            $user_data = $user_result->fetch_assoc();

            // Emails will be sent via webhook upon successful payment.

            // Clear cart after order placement
            $clear_cart_query = "DELETE FROM cart WHERE user_id = ?";
            $clear_cart_stmt = $conn->prepare($clear_cart_query);
            $clear_cart_stmt->bind_param("i", $user_id);
            $clear_cart_stmt->execute();

            // Store order info in session for payment processing
            $_SESSION['pending_order'] = array(
                'order_id' => $order_id,
                'total_amount' => $grand_total,
                'name' => $user_data['name'],
                'email' => $user_data['email'],
                'payment_method' => $payment_method
            );

            // Redirect based on payment method
            if ($payment_method === 'razorpay') {
                header("Location: process-payment.php");
            } else {
                // Fallback
                header("Location: process-payment.php");
            }
            exit();
        } else {
            $error = 'Failed to place order. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Checkout";
    $meta_description = "Secure checkout at " . BRAND_NAME . ". Finalize your order and select your payment method.";
    include 'includes/head.php';
?>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>

    <section class="checkout-v2-section" style="border: none;">
        <div class="checkout-v2-container">
            <!-- Left: Transaction Flow -->
            <main class="checkout-v2-left">
                <form method="POST" id="checkout-form-v2">
                    
                    <!-- Address Section -->
                    <div class="checkout-v2-section">
                        <h2 class="checkout-title-v2">Delivery Address</h2>
                        
                        <?php if ($error): ?>
                            <div class="auth-alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <?php if (count($addresses) > 0): ?>
                            <div style="margin-bottom: var(--space-xl);">
                                <?php foreach ($addresses as $addr): ?>
                                    <label class="radio-box-v2 <?php echo $addr['is_default'] ? 'active' : ''; ?>" onclick="selectAddress(<?php echo $addr['id']; ?>, '<?php echo $addr['zip']; ?>', '<?php echo $addr['state_code']; ?>')">
                                        <input type="radio" name="address_id" value="<?php echo $addr['id']; ?>" <?php echo $addr['is_default'] ? 'checked' : ''; ?> style="display: none;">
                                        <div style="flex: 1;">
                                            <p style="font-family: var(--font-primary); font-size: 14px; font-weight: 500; margin-bottom: 4px;"><?php echo htmlspecialchars($addr['full_name']); ?></p>
                                            <p class="receipt-meta" style="line-height: 1.6;">
                                                <?php echo htmlspecialchars($addr['address_line1']); ?>
                                                <?php if (!empty($addr['address_line2'])): ?>, <?php echo htmlspecialchars($addr['address_line2']); ?><?php endif; ?><br>
                                                <?php echo htmlspecialchars($addr['city']); ?>, <?php echo htmlspecialchars($addr['state']); ?> <?php echo htmlspecialchars($addr['zip']); ?><br>
                                                T: <?php echo htmlspecialchars($addr['phone']); ?>
                                            </p>
                                        </div>
                                        <?php if ($addr['is_default']): ?>
                                            <span class="status-tag status-active" style="font-size: 8px; transform: scale(0.9); border: none; background: #eee;">Primary</span>
                                        <?php endif; ?>
                                    </label>
                                <?php endforeach; ?>
                                
                                <label class="radio-box-v2" onclick="selectAddress(0, null, null)" id="new-addr-toggle">
                                    <input type="radio" name="address_id" value="0" style="display: none;">
                                    <div style="flex: 1;">
                                        <p style="font-family: var(--font-secondary); font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">Add New Address</p>
                                    </div>
                                </label>
                            </div>
                        <?php endif; ?>
                        
                        <!-- New Address Form Integration -->
                        <div id="new-address-form" style="<?php echo count($addresses) > 0 ? 'display: none;' : ''; ?> padding-top: var(--space-md);">
                            <div class="form-v2-row">
                                <input type="text" name="first_name" placeholder="First name" class="form-v2-input" value="<?php echo explode(' ', $user['name'])[0] ?? ''; ?>">
                                <input type="text" name="last_name" placeholder="Last name" class="form-v2-input" value="<?php echo explode(' ', $user['name'])[1] ?? ''; ?>">
                            </div>

                            <div class="form-v2-row" style="grid-template-columns: 1fr;">
                                <input type="text" name="address" placeholder="Shipping Address" class="form-v2-input">
                            </div>

                            <div class="form-v2-row" style="grid-template-columns: 1fr;">
                                <input type="text" name="address2" placeholder="Suite, Apartment, etc. (Optional)" class="form-v2-input">
                            </div>

                            <div class="form-v2-row" style="grid-template-columns: 1fr 1fr 1fr;">
                                <input type="text" name="city" placeholder="City" class="form-v2-input" id="checkout-city">
                                <select name="state_info" class="form-v2-input form-v2-select" id="checkout-state" onchange="updateShippingFromInputs()">
                                    <option value="">Select State</option>
                                    <?php foreach (getIndianStates() as $code => $name): ?>
                                        <option value="<?php echo "$name|$code"; ?>"><?php echo $name; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="zip" placeholder="Pincode" class="form-v2-input" id="checkout-zip" maxlength="6" oninput="updateShippingFromInputs()">
                            </div>

                            <div class="form-v2-row" style="grid-template-columns: 1fr;">
                                <input type="tel" name="phone" placeholder="Phone contact" class="form-v2-input" value="<?php echo $user['phone'] ?? ''; ?>">
                            </div>

                            <div style="margin-top: var(--space-md); border-top: 1px dotted var(--color-border); padding-top: var(--space-md);">
                                <label style="display: flex; align-items: center; gap: 10px; font-family: var(--font-primary); font-size: 13px; color: var(--color-gray); cursor: pointer;">
                                    <input type="checkbox" name="save_address" value="1" checked style="width: auto;"> Store for future collections
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method Section -->
                    <div style="margin-top: 40px;">
                        <h2 class="checkout-title-v2">Payment Selection</h2>
                        
                        <label class="radio-box-v2 active" onclick="selectPayment('razorpay')">
                            <input type="radio" name="payment_method" value="razorpay" checked style="display: none;">
                            <div style="flex: 1;">
                                <p style="font-family: var(--font-primary); font-size: 14px; font-weight: 500; margin-bottom: 2px;">Credit / Debit Card</p>
                                <span class="receipt-meta" style="font-size: 8px;">Direct processing via Razorpay</span>
                            </div>
                            <div style="display: flex; gap: 8px; opacity: 0.6;">
                                <svg width="24" height="16" viewBox="0 0 24 24" fill="currentColor"><rect width="24" height="16" rx="2" fill="#eee"/><path d="M4 11h16M14 6h2M18 10h2" stroke="#666" stroke-width="2"/></svg>
                            </div>
                        </label>

                        <div style="margin-top: 15px; padding: 12px; background: rgba(0, 46, 122, 0.03); border: 1px solid rgba(0, 46, 122, 0.1); display: flex; align-items: flex-start; gap: 10px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-navy)" stroke-width="2" style="flex-shrink: 0; margin-top: 2px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <div>
                                <p style="font-family: var(--font-primary); font-size: 12px; font-weight: 700; color: var(--color-navy); margin-bottom: 4px;">100% Secure Payments</p>
                                <p style="font-size: 10px; color: var(--color-gray); line-height: 1.4;">We currently accept only prepaid orders. All transactions are securely processed via Razorpay.</p>
                            </div>
                        </div>

                        <button type="submit" class="rd-btn-premium" style="width: 100%; margin-top: var(--space-xl);">Place Transaction</button>
                    </div>
                </form>
            </main>

            <!-- Right: Order Inventory Sidebar -->
            <aside class="checkout-v2-right">
                <h3 class="checkout-title-v2" style="font-size: var(--font-size-base); margin-bottom: var(--space-xl);">Review Shipment</h3>
                
                <div class="summary-items-list">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item-v2">
                            <div class="summary-img-wrapper">
                                <img src="<?php echo htmlspecialchars($item['display_image']); ?>" class="summary-img-v2">
                                <span class="qty-bubble"><?php echo $item['quantity']; ?></span>
                            </div>
                            <div class="summary-info-v2">
                                <p class="summary-name-v2"><?php echo htmlspecialchars($item['name']); ?></p>
                                <div class="summary-meta-v2"><?php echo $item['size'] ? 'Size: '.$item['size'] : 'Standard'; ?></div>
                            </div>
                            <div class="summary-price-v2">₹<?php echo number_format($item['price'] * $item['quantity'], 0); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="border-top: 1px solid var(--color-border); padding-top: var(--space-lg); margin-top: var(--space-xl);">
                    <div class="total-row-v2">
                        <span>Subtotal</span>
                        <span>₹<?php echo number_format($total, 0); ?></span>
                    </div>
                    <div class="total-row-v2">
                        <span>Shipping</span>
                        <span id="shipping-display" style="font-size: 11px;"><?php echo $shipping_display; ?></span>
                    </div>
                    <div id="edd-container" style="margin: 5px 0 15px; font-size: 10px; color: var(--color-gray); display: none;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: middle; margin-right: 4px;"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                        Est. Delivery: <span id="edd-display">4–7 days</span>
                    </div>
                    <div class="total-row-v2">
                        <span>GST (Included)</span>
                        <span id="tax-display">₹<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div class="total-row-v2 grand" style="align-items: center;">
                        <span>Total Payable</span>
                        <span id="grand-total-display" style="color: var(--color-navy);">₹<?php echo number_format($grand_total, 0); ?></span>
                    </div>
                </div>

                <div style="margin-top: var(--space-xl); text-align: center; opacity: 0.6;">
                    <p class="receipt-meta" style="font-size: 8px; text-transform: uppercase;">Secure Global Shipping • Duty & Tax Inclusive</p>
                </div>
            </aside>
        </div>
    </section>


    <?php include 'includes/footer.php'; ?>

    <script>
    function selectAddress(addressId, zip, stateCode) {
        // Remove active class from ALL radio boxes including new address toggle
        document.querySelectorAll('.radio-box-v2').forEach(box => {
            box.classList.remove('active');
        });
        
        const currentBox = event.currentTarget;
        currentBox.classList.add('active');
        currentBox.querySelector('input').checked = true;
        
        const newAddressForm = document.getElementById('new-address-form');
        if (addressId === 0) {
            newAddressForm.style.display = 'block';
            newAddressForm.querySelectorAll('input:not([type="checkbox"]), select').forEach(input => {
                if (input.name !== 'address2') input.required = true;
            });
            // Try to update from inputs if visible
            updateShippingFromInputs();
        } else {
            newAddressForm.style.display = 'none';
            newAddressForm.querySelectorAll('input, select').forEach(input => {
                input.required = false;
            });
            if (zip && stateCode) {
                fetchShippingRates(zip, stateCode);
            }
        }
    }

    function selectPayment(method) {
        document.querySelectorAll('input[name="payment_method"]').forEach(input => {
            input.parentElement.classList.remove('active');
        });
        const currentBox = event.currentTarget;
        currentBox.classList.add('active');
        currentBox.querySelector('input').checked = true;
    }

    // Handle Final Validation
    document.getElementById('checkout-form-v2').addEventListener('submit', function(e) {
        let addressId = this.querySelector('input[name="address_id"]:checked')?.value;
        
        // Fallback: If no address is checked but the new address form is visible, assume "0"
        const newAddressForm = document.getElementById('new-address-form');
        if (!addressId && newAddressForm && newAddressForm.style.display !== 'none') {
            addressId = "0";
        }
        
        // Add shipping_charge hidden input before submit
        const shippingChargeText = document.getElementById('shipping-display').textContent.replace('₹', '').trim();
        const shippingChargeValue = parseFloat(shippingChargeText);
        if (!isNaN(shippingChargeValue)) {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'shipping_charge';
            hiddenInput.value = shippingChargeValue;
            this.appendChild(hiddenInput);
        }

        if (addressId === undefined) {
            showToast('Please select or add a delivery address.');
            e.preventDefault();
            return;
        }
        
        if (addressId === "0") {
            const firstName = this.querySelector('input[name="first_name"]').value.trim();
            const lastName = this.querySelector('input[name="last_name"]').value.trim();
            const address = this.querySelector('input[name="address"]').value.trim();
            const city = document.getElementById('checkout-city').value.trim();
            const state = document.getElementById('checkout-state').value;
            const zip = document.getElementById('checkout-zip').value.trim();
            const phone = this.querySelector('input[name="phone"]').value.trim();

            if (!firstName) { showToast('Please enter your first name.'); e.preventDefault(); return; }
            if (!lastName) { showToast('Please enter your last name.'); e.preventDefault(); return; }
            if (!address) { showToast('Please enter your shipping address.'); e.preventDefault(); return; }
            if (!city) { showToast('Please enter your city.'); e.preventDefault(); return; }
            if (!state) { showToast('Please select your state.'); e.preventDefault(); return; }
            if (zip.length !== 6) { showToast('Please enter a valid 6-digit pincode.'); e.preventDefault(); return; }
            if (!phone) { 
                showToast('Please enter your mobile number.'); 
                this.querySelector('input[name="phone"]').focus();
                e.preventDefault(); 
                return; 
            }
            if (phone.length < 10) { 
                showToast('Please enter a valid 10-digit mobile number.'); 
                this.querySelector('input[name="phone"]').focus();
                e.preventDefault(); 
                return; 
            }
        }
    });

    let subtotal = <?php echo $total; ?>;
    
    function updateShippingFromInputs() {
        const zip = document.getElementById('checkout-zip').value;
        const stateInfo = document.getElementById('checkout-state').value;
        
        if (zip.length === 6 && stateInfo) {
            const stateCode = stateInfo.split('|')[1];
            fetchShippingRates(zip, stateCode);
        }
    }

    function fetchShippingRates(zip, stateCode) {
        document.getElementById('shipping-display').textContent = 'Calculating...';
        
        fetch(`get-shipping-rates.php?pincode=${zip}&state_code=${stateCode}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const charge = parseFloat(data.shipping_charge);
                    document.getElementById('shipping-display').textContent = `₹${charge}`;
                    document.getElementById('edd-display').textContent = data.edd;
                    document.getElementById('edd-container').style.display = 'block';
                    
                    const grandTotal = subtotal + charge;
                    document.getElementById('grand-total-display').textContent = `₹${grandTotal.toLocaleString('en-IN')}`;
                    
                    // Update tax display (5% of subtotal for approximation)
                    const taxApprox = (subtotal / 1.05) * 0.05;
                    document.getElementById('tax-display').textContent = `₹${taxApprox.toFixed(2)}`;
                } else {
                    // Fallback to static pricing on failure
                    const charge = (stateCode === '<?php echo $store_state_code; ?>') ? 80 : 149;
                    document.getElementById('shipping-display').textContent = `₹${charge}`;
                    const grandTotal = subtotal + charge;
                    document.getElementById('grand-total-display').textContent = `₹${grandTotal.toLocaleString('en-IN')}`;
                }
            })
            .catch(() => {
                // Fallback to static pricing on network error
                const charge = (stateCode === '<?php echo $store_state_code; ?>') ? 80 : 149;
                document.getElementById('shipping-display').textContent = `₹${charge}`;
                const grandTotal = subtotal + charge;
                document.getElementById('grand-total-display').textContent = `₹${grandTotal.toLocaleString('en-IN')}`;
            });
    }

    // Automatically fetch exact rate for default address on load
    <?php if (count($addresses) > 0): ?>
    document.addEventListener("DOMContentLoaded", function() {
        fetchShippingRates('<?php echo $addresses[0]['zip']; ?>', '<?php echo $addresses[0]['state_code']; ?>');
    });
    <?php endif; ?>
    </script>
</body>
</html>

