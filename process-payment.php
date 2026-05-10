<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
include_once 'email-config.php';
include 'payment-config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get order details from session
if (!isset($_SESSION['pending_order'])) {
    header("Location: checkout.php");
    exit();
}

$pending_order = $_SESSION['pending_order'];
$order_id = $pending_order['order_id'];
$total_amount = $pending_order['total_amount'];
$customer_email = $pending_order['email'];
$customer_name = $pending_order['name'];

// Handle payment verification from Razorpay
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['razorpay_payment_id'])) {
    $razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
    $razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
    $razorpay_signature = $_POST['razorpay_signature'] ?? '';

    if (!empty($razorpay_payment_id) && !empty($razorpay_order_id) && !empty($razorpay_signature)
        && verifyRazorpaySignature($razorpay_order_id, $razorpay_payment_id, $razorpay_signature)) {
        // Optional: fetch payment details for logging or additional checks
        // $payment_details = getRazorpayPaymentDetails($razorpay_payment_id);

        $update_query = "UPDATE orders SET status = 'processing' WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("i", $order_id);
        $update_stmt->execute();

        // Fetch order items for the clean lifecycle email
        $items_query = "SELECT oi.price, oi.quantity, p.name 
                       FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       WHERE oi.order_id = ?";
        $items_stmt = $conn->prepare($items_query);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_res = $items_stmt->get_result();
        $order_items = [];
        while ($item = $items_res->fetch_assoc()) {
            $order_items[] = $item;
        }

        // Send full minimalist order confirmation email
        $extra_data = [
            'order_id' => $order_id,
            'items' => $order_items,
            'total' => $total_amount
        ];
        $user_data = ['name' => $customer_name, 'email' => $customer_email];
        send_lifecycle_email('order_placed', $user_data, $extra_data);

        // Clear session
        unset($_SESSION['pending_order']);

        // Redirect to confirmation
        header("Location: order-confirmation.php?order_id=" . $order_id);
        exit();
    } else {
        $error = 'Payment verification failed. Please try again.';
    }
}

// Create Razorpay order
$razorpay_order = createRazorpayOrder($total_amount, $order_id, $customer_email, $customer_name);

if (!$razorpay_order) {
    $error = 'Failed to create payment order. Please try again.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <style>
        .payment-section {
            padding-top: 60px;
            padding-bottom: 80px;
            min-height: 70vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .payment-card {
            max-width: 600px;
            width: 100%;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .payment-title {
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 3px;
            text-align: center;
            margin-bottom: 50px;
            padding-top: 40px;
            font-weight: 400;
        }
        
        .payment-summary-box {
            background: #f8f7f5;
            border: 1px solid var(--rd-primary);
            padding: 40px;
            margin-bottom: 40px;
        }
        
        .payment-summary-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 30px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--rd-border);
            font-weight: 400;
        }
        
        .payment-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 13px;
        }
        
        .payment-row-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--rd-text-muted);
        }
        
        .payment-row-value {
            font-weight: 400;
        }
        
        .payment-total {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--rd-border);
        }
        
        .payment-total .payment-row-label {
            color: var(--rd-primary);
            font-weight: 400;
        }
        
        .payment-total .payment-row-value {
            font-size: 18px;
            font-weight: 400;
        }
        
        .payment-btn {
            background: var(--rd-primary);
            color: white;
            border: none;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            font-weight: 500;
            padding: 22px;
            cursor: pointer;
            transition: background 0.3s;
            font-family: var(--rd-font);
            font-size: 12px;
            width: 100%;
        }
        
        .payment-btn:hover {
            background: #000;
        }
        
        .payment-security-note {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.6;
            text-align: center;
            margin-top: 30px;
            line-height: 2;
        }
    </style>


</head>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>

    <section class="payment-section">
        <div class="payment-card">
            <h2 class="payment-title">Secure Payment</h2>

            <?php if ($error): ?>
                <div class="rd-alert rd-alert-error" style="margin-bottom: 30px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($razorpay_order): ?>
                <div class="payment-summary-box">
                    <h3 class="payment-summary-title">Transaction Summary</h3>
                    
                    <div class="payment-row">
                        <span class="payment-row-label">Order Reference</span>
                        <span class="payment-row-value">#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="payment-row">
                        <span class="payment-row-label">Client</span>
                        <span class="payment-row-value"><?php echo htmlspecialchars($customer_name); ?></span>
                    </div>
                    
                    <div class="payment-row payment-total">
                        <span class="payment-row-label">Amount Payable</span>
                        <span class="payment-row-value">₹<?php echo number_format($total_amount, 0); ?></span>
                    </div>
                </div>

                <form id="payment-form" method="POST">
                    <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
                    <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
                    <input type="hidden" name="razorpay_signature" id="razorpay_signature">
                    
                    <button id="pay-button" type="button" class="rd-btn-premium" style="width: 100%;">
                        Authorize Payment
                    </button>
                </form>

                <p class="payment-security-note">
                    Verified Secure Transaction • Powered by Razorpay
                </p>

                <script>
                    const razorpayOptions = {
                        key: '<?php echo RAZORPAY_KEY_ID; ?>',
                        amount: '<?php echo (int) round($total_amount * 100); ?>',
                        currency: 'INR',
                        name: '<?php echo addslashes(BRAND_NAME); ?>',
                        description: 'Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>',
                        order_id: '<?php echo isset($razorpay_order['id']) ? $razorpay_order['id'] : ''; ?>',
                        prefill: {
                            name: '<?php echo htmlspecialchars($customer_name, ENT_QUOTES); ?>',
                            email: '<?php echo htmlspecialchars($customer_email, ENT_QUOTES); ?>'
                        },
                        notes: {
                            order_id: '<?php echo $order_id; ?>'
                        },
                        theme: {
                            color: '#002e7a'
                        },
                        handler: function (response) {
                            // Show global loader
                            if (document.getElementById('global-loader')) {
                                document.getElementById('global-loader').style.display = 'flex';
                            }
                            
                            document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                            document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
                            document.getElementById('razorpay_signature').value = response.razorpay_signature;
                            document.getElementById('payment-form').submit();
                        }
                    };

                    const rzp = new Razorpay(razorpayOptions);
                    const payButton = document.getElementById('pay-button');

                    payButton.addEventListener('click', function (e) {
                        e.preventDefault();
                        rzp.open();
                    });
                </script>
            <?php else: ?>
                <div class="rd-alert rd-alert-error" style="margin-bottom: 30px;">
                    The payment gateway is currently unavailable. Please re-initiate from checkout.
                </div>
                <a href="checkout.php" class="payment-btn" style="display: block; text-align: center; text-decoration: none;">Return to Checkout</a>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>

