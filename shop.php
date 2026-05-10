<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

// Get filters
$category = isset($_GET['category']) ? $_GET['category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$query = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
    $types .= 's';
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY price DESC";
        break;
    case 'popular':
        $query .= " ORDER BY views DESC";
        break;
    default:
        $query .= " ORDER BY created_at DESC";
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get categories
$categories_query = "SELECT DISTINCT category FROM products";
$categories_result = $conn->query($categories_query);

// Get cart count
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
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Shop Collection";
    $meta_description = "Browse our premium collection of high-quality clothing. From minimalist essentials to statement pieces, find your perfect fit at " . BRAND_NAME . ".";
    include 'includes/head.php';
?>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Category Filters -->
    <section class="category-filters" style="padding-top: 0px; padding-bottom: 0px;">
        <div class="category-container">
            <div class="category-list">
                <a href="shop.php" class="<?php echo empty($category) ? 'active' : ''; ?>">Now in</a>
                <?php 
                if ($categories_result) {
                    $categories_result->data_seek(0);
                    while ($cat = $categories_result->fetch_assoc()): 
                    ?>
                        <a href="shop.php?category=<?php echo urlencode($cat['category']); ?>" 
                           class="<?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                            <?php echo ucfirst(strtolower(htmlspecialchars($cat['category']))); ?>
                        </a>
                    <?php endwhile; 
                }
                ?>
            </div>
            <div class="filters-toggle">
                <a href="#" onclick="toggleFilters(); return false;">Filters ></a>
            </div>
        </div>
    </section>

    <!-- Products -->
    <section>
        <ul class="product-grid-boras" style="margin-top: 0; padding-top: 20px;">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($product = $result->fetch_assoc()): ?>
                        <?php
                        // Determine the primary image to display
                        $primary_image = $product['image']; // Initial fallback
                        $secondary_image = ''; // For hover effect

                        // Try to get images from product_images table if it exists
                        $table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
                        if ($table_check && $table_check->num_rows > 0) {
                            // Get primary image
                            $img_query = "SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
                            $img_stmt = $conn->prepare($img_query);
                            $img_stmt->bind_param("i", $product['id']);
                            $img_stmt->execute();
                            $img_result = $img_stmt->get_result();
                            
                            if ($img_result->num_rows > 0) {
                                $img_data = $img_result->fetch_assoc();
                                $primary_image = $img_data['image_path'];
                            }
                            
                            // Get secondary image (first non-primary image)
                            $sec_query = "SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 0 LIMIT 1";
                            $sec_stmt = $conn->prepare($sec_query);
                            $sec_stmt->bind_param("i", $product['id']);
                            $sec_stmt->execute();
                            $sec_result = $sec_stmt->get_result();
                            
                            if ($sec_result->num_rows > 0) {
                                $sec_data = $sec_result->fetch_assoc();
                                $secondary_image = $sec_data['image_path'];
                            }
                        }
                        
                        // Normalize primary image path
                        if (strpos($primary_image, 'http') === false) {
                            if (strpos($primary_image, '../uploads/') === 0) {
                                $primary_image = 'uploads/' . basename($primary_image);
                            } elseif (strpos($primary_image, 'uploads/') !== 0 && !empty($primary_image)) {
                                $primary_image = 'uploads/' . $primary_image;
                            }
                        }
                        
                        // Normalize secondary image path
                        if (!empty($secondary_image) && strpos($secondary_image, 'http') === false) {
                            if (strpos($secondary_image, '../uploads/') === 0) {
                                $secondary_image = 'uploads/' . basename($secondary_image);
                            } elseif (strpos($secondary_image, 'uploads/') !== 0) {
                                $secondary_image = 'uploads/' . $secondary_image;
                            }
                        }
                        ?>
                        <li class="product-item-boras">
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="product-link-boras">
                                <div class="product-image-boras">
                                    <img 
                                        src="<?php echo htmlspecialchars($primary_image); ?>" 
                                        alt="<?php echo htmlspecialchars($product['name']); ?>"
                                        class="product-img-primary">
                                    <?php if (!empty($secondary_image)): ?>
                                    <img 
                                        src="<?php echo htmlspecialchars($secondary_image); ?>" 
                                        alt="<?php echo htmlspecialchars($product['name']); ?>"
                                        class="product-img-secondary">
                                    <?php endif; ?>
                                </div>
                                <div class="product-info-boras">
                                    <h3 class="product-name-boras"><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p class="product-price-boras">₹<?php echo number_format($product['price'], 0); ?></p>
                                </div>
                            </a>
                        </li>
                <?php endwhile; ?>
            <?php else: ?>
                <li style="grid-column: 1/-1; text-align: center; padding: 4rem; list-style: none; color: #002e7a;">No products found.</li>
            <?php endif; ?>
        </ul>
    </section>

    <script>
    function updateFilter(filterType, value) {
        const params = new URLSearchParams(window.location.search);
        
        if (filterType === 'category') {
            if (value === '') {
                params.delete('category');
            } else {
                params.set('category', value);
            }
        } else if (filterType === 'sort') {
            params.set('sort', value);
        }
        
        window.location.search = params.toString();
    }

    function toggleFilters() {
        const categoryList = document.querySelector('.category-list');
        if (categoryList) {
            categoryList.classList.toggle('active');
        }
    }
    </script>

    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/cart-popup-script.php'; ?>

</body>
</html>
