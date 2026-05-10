<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id === 0) {
    header("Location: shop.php");
    exit();
}

// Fetch product
$query = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: shop.php");
    exit();
}

$product = $result->fetch_assoc();

// Handle size chart data
$size_chart_data = null;
if (!empty($product['size_chart'])) {
    $decoded = json_decode($product['size_chart'], true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $size_chart_data = $decoded;
    } else {
        // Fallback for old image paths
        $chart_path = $product['size_chart'];
        if (strpos($chart_path, 'http') === false) {
            // Handle absolute Windows paths (e.g., C:\xampp\...)
            if (preg_match('/^[a-zA-Z]:\\\\/', $chart_path) || strpos($chart_path, '\\') !== false) {
                $product['size_chart'] = 'uploads/' . basename($chart_path);
            } elseif (strpos($chart_path, '../uploads/') === 0) {
                $product['size_chart'] = 'uploads/' . basename($chart_path);
            } elseif (strpos($chart_path, 'uploads/') !== 0) {
                $product['size_chart'] = 'uploads/' . $chart_path;
            }
        }
    }
}

// Fetch product images
$images = [];
$table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
if ($table_check && $table_check->num_rows > 0) {
    $images_query = "SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order ASC";
    $images_stmt = $conn->prepare($images_query);
    $images_stmt->bind_param("i", $product_id);
    $images_stmt->execute();
    $images_result = $images_stmt->get_result();
    while ($img = $images_result->fetch_assoc()) {
        // Normalize path
        $path = $img['image_path'];
        if (strpos($path, 'http') === false) {
            if (strpos($path, '../uploads/') === 0) {
                $path = 'uploads/' . basename($path);
            } elseif (strpos($path, 'uploads/') !== 0 && !empty($path)) {
                $path = 'uploads/' . $path;
            }
        }
        $img['image_path'] = $path;
        $images[] = $img;
    }
}

// If no gallery images, use the main product image as fallback
if (empty($images) && !empty($product['image'])) {
    $path = $product['image'];
    if (strpos($path, 'http') === false) {
        if (strpos($path, '../uploads/') === 0) {
            $path = 'uploads/' . basename($path);
        } elseif (strpos($path, 'uploads/') !== 0 && !empty($path)) {
            $path = 'uploads/' . $path;
        }
    }
    $images[] = ['image_path' => $path];
}

// Update views
$update_views = "UPDATE products SET views = views + 1 WHERE id = ?";
$update_stmt = $conn->prepare($update_views);
$update_stmt->bind_param("i", $product_id);
$update_stmt->execute();

// Reviews setup
$create_reviews_table = "CREATE TABLE IF NOT EXISTS product_reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    comment TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (product_id),
    INDEX (user_id),
    INDEX (status)
)";
$conn->query($create_reviews_table);

$message = '';
$review_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['user_id'])) {
        // Save cart intent in session before redirecting to login
        $_SESSION['pending_cart_item'] = [
            'product_id' => $product_id,
            'quantity' => isset($_POST['quantity']) ? intval($_POST['quantity']) : 1,
            'size' => isset($_POST['size']) && !empty($_POST['size']) ? trim($_POST['size']) : NULL
        ];
        // Redirect to login page with cart as return URL
        header("Location: login.php?return=" . urlencode("cart.php"));
        exit();
    } elseif (isset($_POST['add_to_cart'])) {
        $quantity = intval($_POST['quantity']);
        $size = isset($_POST['size']) && !empty($_POST['size']) ? trim($_POST['size']) : NULL;
        $user_id = $_SESSION['user_id'];

        // Size Enforcement: Check if product requires size
        $size_check_query = "SELECT COUNT(*) as count FROM size_mapping WHERE product_id = ?";
        $size_check_stmt = $conn->prepare($size_check_query);
        $size_check_stmt->bind_param("i", $product_id);
        $size_check_stmt->execute();
        $has_sizes = $size_check_stmt->get_result()->fetch_assoc()['count'] > 0;

        if ($has_sizes && empty($size)) {
            $message = "Please select a size.";
        } else {
            // Stock Check
            $available_stock = get_current_stock($conn, $product_id, $size);
        
        // Check if item with same size already in cart
        $check_query = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND size <=> ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("iis", $user_id, $product_id, $size);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $cart_item = $check_result->fetch_assoc();
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            if ($new_quantity > $available_stock) {
                $message = "Cannot add more. Only $available_stock units available in total.";
            } else {
                $update_query = "UPDATE cart SET quantity = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
                $update_stmt->execute();
                header("Location: cart.php");
                exit();
            }
        } else {
            if ($quantity > $available_stock) {
                $message = "Insufficient stock. Only $available_stock units available.";
            } else {
                $insert_query = "INSERT INTO cart (user_id, product_id, quantity, size) VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("iiss", $user_id, $product_id, $quantity, $size);
                $insert_stmt->execute();
                header("Location: cart.php");
                exit();
            }
        }
    }
} elseif (isset($_POST['submit_review'])) {
        $user_id = $_SESSION['user_id'];
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

        if ($rating < 1 || $rating > 5) {
            $review_error = 'Please select a rating between 1 and 5.';
        } elseif ($comment === '') {
            $review_error = 'Please write a review comment.';
        } else {
            $purchase_query = "SELECT DISTINCT o.id FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? AND o.status = 'completed' AND oi.product_id = ? LIMIT 1";
            $purchase_stmt = $conn->prepare($purchase_query);
            $purchase_stmt->bind_param("ii", $user_id, $product_id);
            $purchase_stmt->execute();
            $purchase_result = $purchase_stmt->get_result();

            if ($purchase_result->num_rows === 0) {
                $review_error = 'Only customers who purchased this product can leave a review.';
            } else {
                $existing_query = "SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ?";
                $existing_stmt = $conn->prepare($existing_query);
                $existing_stmt->bind_param("ii", $product_id, $user_id);
                $existing_stmt->execute();
                $existing_result = $existing_stmt->get_result();

                if ($existing_result->num_rows > 0) {
                    $existing = $existing_result->fetch_assoc();
                    $update_review = "UPDATE product_reviews SET rating = ?, title = ?, comment = ?, status = 'pending', created_at = NOW() WHERE id = ?";
                    $update_review_stmt = $conn->prepare($update_review);
                    $update_review_stmt->bind_param("issi", $rating, $title, $comment, $existing['id']);
                    if ($update_review_stmt->execute()) {
                        $message = 'Your review has been updated and is pending approval.';
                    } else {
                        $review_error = 'Failed to submit your review. Please try again.';
                    }
                } else {
                    $insert_review = "INSERT INTO product_reviews (product_id, user_id, rating, title, comment, status) VALUES (?, ?, ?, ?, ?, 'pending')";
                    $insert_review_stmt = $conn->prepare($insert_review);
                    $insert_review_stmt->bind_param("iiiss", $product_id, $user_id, $rating, $title, $comment);
                    if ($insert_review_stmt->execute()) {
                        $message = 'Your review has been submitted and is pending approval.';
                    } else {
                        $review_error = 'Failed to submit your review. Please try again.';
                    }
                }
            }
        }
    }
}

// Load rating summary and approved reviews
$avg_rating = null;
$review_count = 0;
$reviews = [];

$summary_query = "SELECT COUNT(*) as cnt, AVG(rating) as avg_rating FROM product_reviews WHERE product_id = ? AND status = 'approved'";
$summary_stmt = $conn->prepare($summary_query);
$summary_stmt->bind_param("i", $product_id);
$summary_stmt->execute();
$summary_result = $summary_stmt->get_result();
if ($row = $summary_result->fetch_assoc()) {
    $review_count = (int)$row['cnt'];
    $avg_rating = $row['avg_rating'] !== null ? round($row['avg_rating'], 1) : null;
}

$reviews_query = "SELECT r.*, u.name FROM product_reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC";
$reviews_stmt = $conn->prepare($reviews_query);
$reviews_stmt->bind_param("i", $product_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
while ($r = $reviews_result->fetch_assoc()) {
    $reviews[] = $r;
}

?>

<?php
    $page_title = $product['name'];
    $meta_description = substr(strip_tags($product['description']), 0, 160);
    
    // JSON-LD Product Schema
    $primary_image = !empty($images) ? $images[0]['image_path'] : $product['image'];
    if (strpos($primary_image, 'http') === false) {
        $primary_image = BASE_URL . $primary_image;
    }
    
    $extra_head = '
    <script type="application/ld+json">
    {
      "@context": "https://schema.org/",
      "@type": "Product",
      "name": "' . htmlspecialchars($product['name']) . '",
      "image": "' . htmlspecialchars($primary_image) . '",
      "description": "' . htmlspecialchars(strip_tags($product['description'])) . '",
      "sku": "' . htmlspecialchars($product['sku']) . '",
      "brand": {
        "@type": "Brand",
        "name": "' . BRAND_NAME . '"
      },
      "offers": {
        "@type": "Offer",
        "url": "' . htmlspecialchars(BASE_URL . 'product.php?id=' . $product['id']) . '",
        "priceCurrency": "INR",
        "price": "' . $product['price'] . '",
        "availability": "https://schema.org/' . ($product['stock'] > 0 ? 'InStock' : 'OutOfStock') . '"
      }
    }
    </script>';
    
    include 'includes/head.php';
?>
<body class="product-page">
    <?php include 'includes/header.php'; ?>

    <main class="product-page-container">
        <!-- Left Column: Image Gallery (Vertical Scroll) -->
        <div class="product-gallery">
            <?php 
            if (empty($images)) {
                $images = [['image_path' => $product['image']]];
            }
            foreach ($images as $index => $img): 
                $img_path = $img['image_path'];
                if (strpos($img_path, 'http') === false) {
                    if (strpos($img_path, '../uploads/') === 0) {
                        $img_path = 'uploads/' . basename($img_path);
                    } elseif (strpos($img_path, 'uploads/') !== 0 && !empty($img_path)) {
                        $img_path = 'uploads/' . $img_path;
                    }
                }
            ?><div class="gallery-item"><img src="<?php echo htmlspecialchars($img_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?> - Image <?php echo $index + 1; ?>" loading="lazy"></div><?php endforeach; ?>
        </div>

        <!-- Right Column: Sticky Product Info -->
        <div class="product-info-sticky">
            <div class="product-info-content">

                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-sku">Ref: <?php echo htmlspecialchars($product['sku']); ?></div>

                <div class="product-description-summary">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </div>

                <?php if ($message): ?>
                    <div class="product-alert"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <!-- Stock Status -->
                <?php
                $stock_level = $product['stock'];
                if ($stock_level > 0 && $stock_level <= 5) {
                    echo '<div class="stock-status low-stock">Only ' . $stock_level . ' left in stock</div>';
                }
                ?>

                <!-- Size Selector -->
                <?php if ($product['stock'] > 0): ?>
                    <form method="POST" class="product-form">
                        <?php
                        $sizes_query = "SELECT size, stock FROM size_mapping WHERE product_id = ? ORDER BY CAST(size AS UNSIGNED), size";
                        $sizes_stmt = $conn->prepare($sizes_query);
                        $sizes_stmt->bind_param("i", $product['id']);
                        $sizes_stmt->execute();
                        $sizes_result = $sizes_stmt->get_result();
                        ?>

                        <?php if ($sizes_result->num_rows > 0): ?>
                            <div class="size-selector-header">
                                <span>Size</span>
                            </div>
                            <div class="size-options-grid">
                                <?php while ($size_row = $sizes_result->fetch_assoc()): 
                                    $is_out_of_stock = ($size_row['stock'] <= 0);
                                ?>
                                    <label class="size-option <?php echo $is_out_of_stock ? 'out-of-stock' : ''; ?>">
                                        <input type="radio" name="size" value="<?php echo htmlspecialchars($size_row['size']); ?>" 
                                               <?php echo $is_out_of_stock ? 'disabled' : 'required'; ?>>
                                        <span class="size-label"><?php echo htmlspecialchars($size_row['size']); ?></span>
                                    </label>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>

                        <input type="hidden" name="quantity" value="1">
                        <div class="add-to-cart-wrapper">
                            <button type="submit" name="add_to_cart" value="1" class="jacquemus-buy-btn">
                                <span class="btn-text">ADD TO CART</span>
                                <span class="btn-price">₹<?php echo number_format($product['price'], 0); ?><br><small style="font-size: 8px; opacity: 0.7; font-weight: normal; letter-spacing: 0;">(Inclusive of all taxes)</small></span>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <button disabled class="jacquemus-buy-btn out-of-stock">OUT OF STOCK</button>
                <?php endif; ?>

                <div class="product-info-links">
                    <button type="button" class="drawer-trigger" data-drawer="details">Details</button>
                    <?php if (!empty($product['size_chart'])): ?>
                        <button type="button" class="drawer-trigger" data-drawer="sizechart">Size & fit</button>
                    <?php endif; ?>
                    <button type="button" class="drawer-trigger" data-drawer="delivery">Delivery & returns</button>
                    <button type="button" class="drawer-trigger" data-drawer="assistance">Assistance</button>
                </div>
            </div>
        </div>
    </main>

    <!-- Side Drawer Component -->
    <div class="product-drawer-overlay" id="drawerOverlay"></div>
    <div class="product-drawer" id="productDrawer">
        <button class="drawer-close" id="drawerClose">&times;</button>
        <div class="drawer-content" id="drawerContent">
            <!-- Content will be injected by JS -->
        </div>
    </div>

    <!-- Drawer Content Templates -->
    <template id="template-details">
        <h3>Details</h3>
        <div class="drawer-body">
            <p><?php 
                if (!empty($product['drawer_details'])) {
                    echo nl2br(htmlspecialchars($product['drawer_details']));
                } else {
                    echo nl2br(htmlspecialchars($product['description']));
                }
            ?></p>
            <ul class="detail-list">
                <?php if (!empty($product['material'])): ?>
                    <li>Material: <?php echo htmlspecialchars($product['material']); ?></li>
                <?php endif; ?>
                <?php if (!empty($product['fit'])): ?>
                    <li>Fit: <?php echo htmlspecialchars($product['fit']); ?></li>
                <?php endif; ?>
                <?php if (!empty($product['color'])): ?>
                    <li>Color: <?php echo htmlspecialchars($product['color']); ?></li>
                <?php endif; ?>
                <li>SKU: <?php echo htmlspecialchars($product['sku']); ?></li>
            </ul>
        </div>
    </template>

    <template id="template-delivery">
        <h3>Delivery & returns</h3>
        <div class="drawer-body">
            <h4 style="font-family: 'Cormorant Garamond', serif; font-weight: 700; font-size: 16px; margin-bottom: 5px; color: #002e7a; text-transform: none;">Shipping</h4>
            <p>Standard delivery within 3-5 business days. express shipping available at checkout.</p>
            <h4 style="font-family: 'Cormorant Garamond', serif; font-weight: 700; font-size: 16px; margin-top: 15px; margin-bottom: 5px; color: #002e7a; text-transform: none;">Returns</h4>
            <p>At this initial phase, we do not provide return or refund functionality. all sales are final.</p>
        </div>
    </template>

    <template id="template-assistance">
        <h3>Assistance</h3>
        <div class="drawer-body">
            <p>Need help with your order? Our customer service team is here to assist you.</p>
            <ul class="assistance-links">
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="faq.php">Frequently Asked Questions</a></li>
                <li>Email: support@<?php echo strtolower(BRAND_NAME); ?>.com</li>
            </ul>
        </div>
    </template>

    <?php if (!empty($product['size_chart'])): ?>
    <template id="template-sizechart">
        <h3 style="color: #002e7a; font-family: 'Cormorant Garamond', serif; font-style: normal; font-weight: 700; font-size: 18px; margin-bottom: 25px; text-transform: none; letter-spacing: normal;">Size Chart</h3>
        <div class="drawer-body">
            <?php if ($size_chart_data): ?>
                <div style="overflow-x: auto; margin-top: 5px;">
                    <table style="width: 100%; border-collapse: collapse; font-family: 'Cormorant Garamond', serif; color: #002e7a; font-size: 15px;">
                        <thead>
                            <tr>
                                <th style="border-bottom: 1px solid rgba(0, 46, 122, 0.2); padding: 15px 10px 15px 0; text-align: left; font-weight: normal; vertical-align: bottom;">Measurement<br><span style="font-size: 14px;">(in)</span></th>
                                <?php foreach ($size_chart_data['columns'] as $col): ?>
                                    <th style="border-bottom: 1px solid rgba(0, 46, 122, 0.2); padding: 15px 10px; text-align: center; font-weight: normal; vertical-align: bottom; font-size: 16px;"><?php echo htmlspecialchars($col); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($size_chart_data['rows'] as $row): ?>
                                <tr>
                                    <td style="border-bottom: 1px solid rgba(0, 46, 122, 0.15); padding: 15px 10px 15px 0; font-weight: normal; font-size: 15px;"><?php echo htmlspecialchars($row['label']); ?></td>
                                    <?php foreach ($size_chart_data['columns'] as $idx => $col): ?>
                                        <td style="border-bottom: 1px solid rgba(0, 46, 122, 0.15); padding: 15px 10px; text-align: center; font-size: 15px;"><?php echo htmlspecialchars($row['values'][$idx] ?? ''); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <img src="<?php echo htmlspecialchars($product['size_chart']); ?>" alt="Size Chart" style="width: 100%; max-width: 100%; height: auto; display: block; margin: 0 auto;">
            <?php endif; ?>
        </div>
    </template>
    <?php endif; ?>

    <script>

    document.addEventListener('DOMContentLoaded', function() {
        const triggers = document.querySelectorAll('.drawer-trigger');
        const drawer = document.getElementById('productDrawer');
        const overlay = document.getElementById('drawerOverlay');
        const closeBtn = document.getElementById('drawerClose');
        const contentArea = document.getElementById('drawerContent');
        const body = document.body;

        function openDrawer(type) {
            const template = document.getElementById('template-' + type);
            if (!template) return;

            contentArea.innerHTML = '';
            contentArea.appendChild(template.content.cloneNode(true));
            
            drawer.classList.add('active');
            overlay.classList.add('active');
            body.classList.add('drawer-open');
        }

        function closeDrawer() {
            drawer.classList.remove('active');
            overlay.classList.remove('active');
            body.classList.remove('drawer-open');
        }

        triggers.forEach(trigger => {
            trigger.addEventListener('click', () => {
                openDrawer(trigger.getAttribute('data-drawer'));
            });
        });

        closeBtn.addEventListener('click', closeDrawer);
        overlay.addEventListener('click', closeDrawer);
        
        // Escape key to close
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeDrawer();
        });
    });
    </script>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/cart-popup-script.php'; ?>


</body>
</html>
