<?php
// includes/head.php - Centralized head section with dynamic SEO support

if (!defined('BRAND_NAME')) {
    define('BRAND_NAME', 'Khomyakov');
}

$display_title = isset($page_title) ? $page_title . " - " . BRAND_NAME : BRAND_NAME . " - Premium Clothing Brand";
$display_desc = isset($meta_description) ? $meta_description : "Premium clothing for the modern individual. Shop high-quality, minimalist fashion at " . BRAND_NAME . ".";
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $display_title; ?></title>
<meta name="description" content="<?php echo htmlspecialchars($display_desc); ?>">

<!-- Core Styles -->
<link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">


<!-- Favicon -->
<!-- <link rel="icon" type="image/png" href="assets/favicon.png"> -->

<?php if (isset($extra_head)) echo $extra_head; ?>
