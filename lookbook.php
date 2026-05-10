<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

// Fetch lookbook images
$images_query = "SELECT * FROM lookbook_images ORDER BY display_order ASC";
$images_result = $conn->query($images_query);
$images = [];
if ($images_result) {
    while ($row = $images_result->fetch_assoc()) {
        $images[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Lookbook";
    $meta_description = "Explore our latest collection through our lookbook. Discover the latest trends and styles from " . BRAND_NAME . ".";
    include 'includes/head.php';
?>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>
    
    <style>
        /* Boras Editorial Style - Vertical Stacked Layout */
        body {
            background: #fff;
        }
        
        .lookbook-wrapper {
            max-width: 600px;
            margin: 100px auto 60px;
            padding: 0 20px;
        }
        
        .lookbook-image-container {
            width: 100%;
            margin-bottom: 0;
        }
        
        .lookbook-image-container img {
            width: 100%;
            height: auto;
            display: block;
        }
        
        /* Lazy loading placeholder */
        .lookbook-image-container img[data-src] {
            min-height: 500px;
            background: #f5f5f5;
        }
        
        /* Empty state */
        .lookbook-empty {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 40px 20px;
            text-align: center;
        }
        
        .lookbook-empty h1 {
            font-size: 24px;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 20px;
            color: var(--color-navy);
            font-weight: 400;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .lookbook-wrapper {
                margin-top: 80px;
                padding: 0 10px;
            }
            
            .lookbook-image-container img[data-src] {
                min-height: 400px;
            }
        }
    </style>
    
    <?php if (count($images) > 0): ?>
        <div class="lookbook-wrapper">
            <?php foreach ($images as $index => $image): ?>
                <div class="lookbook-image-container">
                    <?php if ($index < 2): ?>
                        <!-- Load first 2 images immediately -->
                        <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="Lookbook Image <?php echo $index + 1; ?>">
                    <?php else: ?>
                        <!-- Lazy load remaining images -->
                        <img data-src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="Lookbook Image <?php echo $index + 1; ?>" class="lazy-load">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="lookbook-empty">
            <h1>Lookbook</h1>
            <p>Coming Soon</p>
        </div>
    <?php endif; ?>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Lazy loading implementation
        document.addEventListener('DOMContentLoaded', function() {
            const lazyImages = document.querySelectorAll('img.lazy-load');
            
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver(function(entries, observer) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                            img.classList.remove('lazy-load');
                            imageObserver.unobserve(img);
                        }
                    });
                }, {
                    rootMargin: '50px 0px',
                    threshold: 0.01
                });
                
                lazyImages.forEach(function(img) {
                    imageObserver.observe(img);
                });
            } else {
                // Fallback for browsers that don't support IntersectionObserver
                lazyImages.forEach(function(img) {
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    img.classList.remove('lazy-load');
                });
            }
        });
    </script>
</body>
</html>
