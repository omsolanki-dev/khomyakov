<?php
// Get cart count if not already set
if (!isset($cart_count)) {
    $cart_count = 0;
    if (isset($_SESSION['user_id'])) {
        $cart_query = "SELECT SUM(quantity) as count FROM cart WHERE user_id = ?";
        $cart_stmt = $conn->prepare($cart_query);
        $cart_stmt->bind_param("i", $_SESSION['user_id']);
        $cart_stmt->execute();
        $cart_result = $cart_stmt->get_result();
        $cart_data = $cart_result->fetch_assoc();
        $cart_count = $cart_data['count'] ?? 0;
    }
}
?>
<li class="cart-link-wrapper">
    <a href="cart.php" style="color: <?php echo $navbar_color; ?> !important;">Cart (<span class="cart-count" style="color: <?php echo $navbar_color; ?> !important;"><?php echo $cart_count; ?></span>)</a>
    <div class="cart-popup"></div>
</li>
