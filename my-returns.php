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

$user_id = $_SESSION['user_id'];

// Fetch all returns for this user
$returns_query = "SELECT r.*, p.name AS product_name, o.id as order_number
                  FROM order_returns r
                  JOIN products p ON r.product_id = p.id
                  JOIN orders o ON r.order_id = o.id
                  WHERE r.user_id = ?
                  ORDER BY r.created_at DESC";
$returns_stmt = $conn->prepare($returns_query);
$returns_stmt->bind_param("i", $user_id);
$returns_stmt->execute();
$returns_result = $returns_stmt->get_result();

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
    <title>My Returns - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>html,body{height:100%;} body{display:flex;flex-direction:column;} body > section{flex:1;}</style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section style="padding: 140px var(--space-md) var(--space-4xl); min-height: 80vh;">
        <div style="max-width: 900px; margin: 0 auto;">
            <!-- Back Link -->
            <a href="account.php" style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--color-navy); text-decoration: none; margin-bottom: 32px; opacity: 0.8;">
                <span>←</span> Back to account
            </a>

            <!-- Page Title -->
            <h1 style="font-size: 28px; font-weight: 400; margin-bottom: 48px;">My returns & exchanges</h1>

            <?php if ($returns_result->num_rows > 0): ?>
                <!-- Returns List -->
                <div style="display: flex; flex-direction: column; gap: 24px;">
                    <?php while ($return = $returns_result->fetch_assoc()): ?>
                        <div style="background: white; border: 1px solid #EDEDED; border-radius: 4px; padding: 24px;">
                            <!-- Return Header -->
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #F5F5F5;">
                                <div>
                                    <p style="font-size: 14px; font-weight: 600; margin-bottom: 4px;">
                                        Return #<?php echo str_pad($return['id'], 6, '0', STR_PAD_LEFT); ?>
                                    </p>
                                    <p style="font-size: 13px; color: #707070;">
                                        Order #<?php echo str_pad($return['order_number'], 6, '0', STR_PAD_LEFT); ?>
                                    </p>
                                </div>
                                <span style="padding: 6px 16px; background: 
                                    <?php 
                                        if ($return['status'] === 'pending') echo '#FFF4E6; color: #FF9800';
                                        elseif ($return['status'] === 'approved') echo '#E3F2FD; color: #2196F3';
                                        elseif ($return['status'] === 'completed') echo '#E8F5E9; color: #4CAF50';
                                        else echo '#FFEBEE; color: #F44336';
                                    ?>; border-radius: 20px; font-size: 13px; font-weight: 500; text-transform: capitalize;">
                                    <?php echo htmlspecialchars($return['status']); ?>
                                </span>
                            </div>

                            <!-- Return Details -->
                            <div style="display: grid; gap: 16px;">
                                <div style="display: flex; justify-content: space-between; font-size: 14px;">
                                    <span style="color: #707070;">Product</span>
                                    <span style="font-weight: 500;"><?php echo htmlspecialchars($return['product_name']); ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px;">
                                    <span style="color: #707070;">Quantity</span>
                                    <span style="font-weight: 500;"><?php echo $return['quantity']; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px;">
                                    <span style="color: #707070;">Type</span>
                                    <span style="font-weight: 500; text-transform: capitalize;"><?php echo htmlspecialchars($return['type']); ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px;">
                                    <span style="color: #707070;">Requested on</span>
                                    <span style="font-weight: 500;"><?php echo date('F d, Y', strtotime($return['created_at'])); ?></span>
                                </div>
                                <div style="padding-top: 12px; border-top: 1px solid #F5F5F5;">
                                    <p style="font-size: 13px; color: #707070; margin-bottom: 6px;">Reason:</p>
                                    <p style="font-size: 14px; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($return['reason'])); ?></p>
                                </div>
                                
                                <?php if (!empty($return['resolution_note'])): ?>
                                    <div style="background: #F8F9FA; padding: 16px; border-radius: 4px; margin-top: 8px;">
                                        <p style="font-size: 13px; color: #707070; margin-bottom: 6px;">Admin response:</p>
                                        <p style="font-size: 14px; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($return['resolution_note'])); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div style="text-align: center; padding: 80px 20px;">
                    <p style="font-size: 15px; color: #707070; margin-bottom: 32px; line-height: 1.6;">
                        You haven't requested any returns or exchanges yet.
                    </p>
                    <a href="account.php" class="auth-btn" style="display: inline-block; padding: 14px 40px; text-decoration: none; font-size: 13px;">View your orders</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>

