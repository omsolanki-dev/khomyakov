<?php
// Configure session before starting
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

// Create sliders table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS sliders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    type ENUM('image', 'product') NOT NULL,
    image_path VARCHAR(255),
    product_id INT,
    is_active BOOLEAN DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
)";
$conn->query($create_table);

// Fetch active sliders with product images
$sliders_query = "SELECT s.*, p.name as product_name, p.image as product_image,
                  COALESCE(pi.image_path, p.image) as final_image
                  FROM sliders s 
                  LEFT JOIN products p ON s.product_id = p.id
                  LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                  WHERE s.is_active = 1 
                  ORDER BY s.display_order ASC";
$sliders_result = $conn->query($sliders_query);

// Fetch featured products with primary images
$featured_query = "SELECT p.*, 
                   COALESCE(pi.image_path, p.image) as display_image
                   FROM products p
                   LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                   LIMIT 6";
$featured_result = $conn->query($featured_query);
?>

<?php
// Get custom hero images if set
$site_hero_query = "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('hero_image', 'hero_image_mobile')";
$site_hero_result = $conn->query($site_hero_query);
$custom_hero = '';
$custom_hero_mobile = '';
if ($site_hero_result && $site_hero_result->num_rows > 0) {
    while ($row = $site_hero_result->fetch_assoc()) {
        if ($row['setting_key'] === 'hero_image') {
            $custom_hero = $row['setting_value'] ?? '';
        } elseif ($row['setting_key'] === 'hero_image_mobile') {
            $custom_hero_mobile = $row['setting_value'] ?? '';
        }
    }
}

// Get first featured product for hero (fallback)
$hero_query = "SELECT p.*, 
               COALESCE(pi.image_path, p.image) as display_image
               FROM products p
               LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
               LIMIT 1";
$hero_result = $conn->query($hero_query);
$hero_product = $hero_result->fetch_assoc();

// Set hero image: Custom first, then product image
$hero_image = '';
if (!empty($custom_hero)) {
    $hero_image = $custom_hero;
} elseif ($hero_product) {
    $hero_image = !empty($hero_product['display_image']) ? $hero_product['display_image'] : $hero_product['image'];
}

$hero_image_mobile = $custom_hero_mobile;

if (!empty($hero_image)) {
    if (strpos($hero_image, 'http') === false && strpos($hero_image, '../uploads/') === 0) {
        $hero_image = 'uploads/' . basename($hero_image);
    }
}
if (!empty($hero_image_mobile)) {
    if (strpos($hero_image_mobile, 'http') === false && strpos($hero_image_mobile, '../uploads/') === 0) {
        $hero_image_mobile = 'uploads/' . basename($hero_image_mobile);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Premium Clothing Brand";
    $meta_description = "Shop the latest high-fashion and minimalist essentials at " . BRAND_NAME . ". Dedicated to quality and timeless design.";
    include 'includes/head.php';
?>
<body>
    <!-- Include Sticky Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <?php if (!empty($hero_image)): ?>
    <section class="hero-fullwidth">
        <div class="hero-image-container">
            <picture>
                <?php if (!empty($hero_image_mobile)): ?>
                <source media="(max-width: 768px)" srcset="<?php echo htmlspecialchars($hero_image_mobile); ?>">
                <?php endif; ?>
                <img src="<?php echo htmlspecialchars($hero_image); ?>" alt="<?php echo htmlspecialchars($hero_product['name'] ?? 'Hero Image'); ?>">
            </picture>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/cart-popup-script.php'; ?>
</body>
</html>
