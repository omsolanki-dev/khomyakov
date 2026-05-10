<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$products = [];

if (!empty($search_query)) {
    $search_term = "%$search_query%";
    $query = "SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image 
              FROM products p 
              WHERE p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?
              ORDER BY 
                CASE 
                    WHEN p.name LIKE ? THEN 1 
                    WHEN p.category LIKE ? THEN 2 
                    ELSE 3 
                END ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssss", $search_term, $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Get cart count
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $cart_q = "SELECT SUM(quantity) as count FROM cart WHERE user_id = ?";
    $cart_stmt = $conn->prepare($cart_q);
    $cart_stmt->bind_param("i", $_SESSION['user_id']);
    $cart_stmt->execute();
    $cart_res = $cart_stmt->get_result();
    $cart_data = $cart_res->fetch_assoc();
    $cart_count = $cart_data['count'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>
        #suggestions {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #eee;
            border-top: none;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .suggestion-item {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f5f5f5;
            transition: background 0.2s;
            display: flex;
            align-items: center;
            gap: 15px;
            text-align: left;
        }

        .suggestion-item:hover {
            background: #f9f9f9;
        }

        .suggestion-thumb {
            width: 45px;
            height: 45px;
            flex-shrink: 0;
            overflow: hidden;
            background: #f0f0f0;
            border: 1px solid #eee;
        }

        .suggestion-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .suggestion-details {
            flex: 1;
            min-width: 0;
        }

        .suggestion-name {
            font-size: 13px;
            font-weight: 500;
            margin: 0 0 2px 0;
            color: #002e7a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .suggestion-cat {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #999;
            margin: 0;
        }

        .view-all-link {
            padding: 12px;
            text-align: center;
            background: #fff;
            position: sticky;
            bottom: 0;
            border-top: 1px solid #eee;
        }

        .view-all-link a {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #002e7a;
            font-weight: 600;
            text-decoration: none;
        }



        #search-input::placeholder {
            color: #b3b3b3;
            font-style: normal;
        }
    </style>
</head>
<body style="display:flex; flex-direction:column; min-height:100vh;">
    <?php include 'includes/header.php'; ?>

    <section class="search-section" style="flex:1;">
        <div class="search-container">
            <!-- Search Title and Input -->
            <div class="search-header" style="text-align: center; margin-bottom: 50px;">
                <h1 style="font-family: 'Cormorant Garamond', serif; font-style: italic; font-weight: 700; font-size: 16px; color: #002e7a; margin-bottom: 15px; text-transform: none; letter-spacing: normal;">Search</h1>
                
                <form action="search.php" method="GET" style="display: flex; justify-content: center; align-items: flex-end; max-width: 300px; margin: 0 auto; gap: 15px; position: relative;">
                    <div style="position: relative;">
                        <input type="text" name="q" id="search-input" 
                               style="width: 137.6px; line-height: 14.44px; height: 14.44px; box-sizing: content-box; border: none; border-bottom: 1px solid #ccc; padding: 2px 0 5px 0; font-family: 'Cormorant Garamond', serif; font-weight: 300; font-size: 13px; color: #002e7a; outline: none; background: transparent;"
                               placeholder="Search..." 
                               value="<?php echo htmlspecialchars($search_query); ?>" 
                               autocomplete="off">
                        <!-- Suggestions Dropdown -->
                        <div id="suggestions" style="text-align: left; top: 100%; margin-top: 5px; width: 250px;"></div>
                    </div>
                    <button type="submit" style="background: none; border: none; font-family: 'Cormorant Garamond', serif; font-weight: 700; font-size: 14px; color: #002e7a; cursor: pointer; padding: 0 0 5px 0; outline: none;">Submit</button>
                </form>
            </div>

            <?php if (!empty($search_query)): ?>
                <!-- Results Count -->
                <div style="text-align: center; margin-bottom: 48px;">
                    <p style="font-size: 13px; color: var(--color-gray); letter-spacing: 0.5px;">
                        <?php if (count($products) > 0): ?>
                            <?php echo count($products); ?> <?php echo count($products) == 1 ? 'result' : 'results'; ?> for "<?php echo htmlspecialchars($search_query); ?>"
                        <?php else: ?>
                            No results for "<?php echo htmlspecialchars($search_query); ?>"
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (count($products) > 0): ?>
                    <!-- Products Grid -->
                    <div class="search-results-grid">
                        <?php foreach ($products as $product): 
                            $img = $product['primary_image'] ?: $product['image'];
                            if (strpos($img, 'http') === false && !empty($img)) {
                                if (strpos($img, 'uploads/') !== 0) $img = 'uploads/' . $img;
                            }
                        ?>
                            <div class="product-card">
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="search-product-link">
                                    <div class="search-image-wrapper">
                                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    </div>
                                    <div class="search-product-info">
                                        <p class="search-product-name"><?php echo htmlspecialchars($product['name']); ?></p>
                                        <p class="search-product-cat"><?php echo ucfirst(strtolower($product['category'])); ?></p>
                                        <p class="search-product-price">₹<?php echo number_format($product['price'], 0); ?></p>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- No Results -->
                    <div style="text-align: center; padding: 80px 20px;">
                        <p style="font-size: 15px; color: var(--color-gray); margin-bottom: 32px; line-height: 1.6;">
                            We couldn't find any products matching your search.<br>
                            Try different keywords or browse our collections.
                        </p>
                        <a href="shop.php" class="auth-btn" style="display: inline-block; padding: 14px 40px; text-decoration: none; font-size: 13px;">Browse all products</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Empty State Removed -->
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script>
    let debounceTimer;
    const searchInput = document.getElementById('search-input');
    const suggestionsBox = document.getElementById('suggestions');
    
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const query = this.value.trim();
        
        if (query.length < 2) {
            hideSuggestions();
            return;
        }
        
        // Show searching state
        suggestionsBox.innerHTML = '<div style="padding: 15px; text-align: center; color: var(--color-gray); font-size: 11px; letter-spacing: 1px;">SEARCHING...</div>';
        suggestionsBox.style.display = 'block';
        
        debounceTimer = setTimeout(() => {
            fetchSuggestions(query);
        }, 300);
    });
    
    function fetchSuggestions(query) {
        fetch(`search-suggestions.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    displaySuggestions(data);
                } else {
                    hideSuggestions();
                }
            })
            .catch(error => {
                console.error('Error fetching suggestions:', error);
                hideSuggestions();
            });
    }
    
    function displaySuggestions(suggestions) {
        suggestionsBox.innerHTML = '';
        
        suggestions.forEach(item => {
            const div = document.createElement('div');
            div.className = 'suggestion-item';
            div.innerHTML = `
                <div class="suggestion-thumb">
                    <img src="${item.image}" alt="">
                </div>
                <div class="suggestion-details">
                    <p class="suggestion-name">${escapeHtml(item.name)}</p>
                    <p class="suggestion-cat">${escapeHtml(item.category)}</p>
                </div>
            `;
            
            div.addEventListener('click', function() {
                window.location.href = `product.php?id=${item.id}`;
            });
            
            suggestionsBox.appendChild(div);
        });
        
        // Add "View All" link
        const query = searchInput.value.trim();
        const viewAll = document.createElement('div');
        viewAll.className = 'view-all-link';
        viewAll.innerHTML = `<a href="search.php?q=${encodeURIComponent(query)}">View All Results</a>`;
        suggestionsBox.appendChild(viewAll);
        
        suggestionsBox.style.display = 'block';
    }
    
    function hideSuggestions() {
        suggestionsBox.style.display = 'none';
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Close suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
            hideSuggestions();
        }
    });
    </script>
    <?php include 'includes/cart-popup-script.php'; ?>
</body>
</html>

