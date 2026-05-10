<?php
// includes/header.php - Reusable sticky navigation component with dynamic colors

// Detect if we're on index page
$current_page = basename($_SERVER['PHP_SELF']);
$is_index = ($current_page === 'index.php');

// Fetch color settings from database
$navbar_color = '#002e7a'; // Default
$brand_color = '#002e7a'; // Default

if (isset($conn)) {
    $setting_key_navbar = $is_index ? 'navbar_color_index' : 'navbar_color_other';
    $setting_key_brand = $is_index ? 'brand_color_index' : 'brand_color_other';
    
    $query = "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN (?, ?)";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("ss", $setting_key_navbar, $setting_key_brand);
        $stmt->execute();
        $header_result = $stmt->get_result();
        
        while ($row = $header_result->fetch_assoc()) {
            if ($row['setting_key'] === $setting_key_navbar) {
                $navbar_color = $row['setting_value'];
            } elseif ($row['setting_key'] === $setting_key_brand) {
                $brand_color = $row['setting_value'];
            }
        }
    }
}
?>
<style>
    .site-nav-list a::after {
        background-color: <?php echo $navbar_color; ?> !important;
    }
</style>
<header class="site-header">
    <div class="site-header-container">
        <!-- Brand Name (Left) -->
        <div class="site-brand">
            <a href="index.php" style="color: <?php echo $brand_color; ?> !important;">
                <span class="brand-letter">k</span>
                <span class="brand-letter">h</span>
                <span class="brand-letter">o</span>
                <span class="brand-letter">m</span>
                <span class="brand-letter">y</span>
                <span class="brand-letter">a</span>
                <span class="brand-letter">k</span>
                <span class="brand-letter">o</span>
                <span class="brand-letter">v</span>
            </a>
        </div>

        <!-- Mobile Toggle -->
        <button class="mobile-nav-toggle" aria-label="Toggle navigation">
            <span class="hamburger"></span>
        </button>

        <!-- Navigation Menu (Right) -->
        <nav class="site-nav">
            <ul class="site-nav-list">
                <li><a href="shop.php" style="color: <?php echo $navbar_color; ?> !important;">Shop</a></li>
                <li><a href="lookbook.php" style="color: <?php echo $navbar_color; ?> !important;">Lookbook</a></li>
                <li><a href="about.php" style="color: <?php echo $navbar_color; ?> !important;">About</a></li>
                <li><a href="search.php" style="color: <?php echo $navbar_color; ?> !important;">Search</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                        <li><a href="admin/dashboard.php" style="color: <?php echo $navbar_color; ?> !important; border: 1px solid <?php echo $navbar_color; ?>; padding: 6px 16px; border-radius: 2px; font-weight: 500;">Admin</a></li>
                    <?php endif; ?>
                    <li><a href="account.php" style="color: <?php echo $navbar_color; ?> !important;">Account</a></li>
                <?php else: ?>
                    <li><a href="login.php" style="color: <?php echo $navbar_color; ?> !important;">Log in</a></li>
                <?php endif; ?>
                <?php include __DIR__ . '/cart-link-popup.php'; ?>
            </ul>
        </nav>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.querySelector('.mobile-nav-toggle');
    const nav = document.querySelector('.site-nav');
    const body = document.body;

    if (toggle && nav) {
        toggle.addEventListener('click', function() {
            toggle.classList.toggle('active');
            nav.classList.toggle('active');
            body.classList.toggle('nav-open');
        });
    }
});
</script>
