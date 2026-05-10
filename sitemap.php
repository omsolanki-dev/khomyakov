<?php
/**
 * XML Sitemap Generator
 * Dynamically generates sitemap.xml for search engines
 */

include 'config.php';

header('Content-Type: application/xml; charset=utf-8');

// Get base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base_url = $protocol . '://' . $_SERVER['HTTP_HOST'];

// Start XML
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Static pages
$static_pages = [
    ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => '/about.php', 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => '/contact.php', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => '/shop.php', 'priority' => '0.9', 'changefreq' => 'daily'],
];

foreach ($static_pages as $page) {
    echo '  <url>' . "\n";
    echo '    <loc>' . htmlspecialchars($base_url . $page['loc']) . '</loc>' . "\n";
    echo '    <changefreq>' . $page['changefreq'] . '</changefreq>' . "\n";
    echo '    <priority>' . $page['priority'] . '</priority>' . "\n";
    echo '  </url>' . "\n";
}

// Products
$products_query = "SELECT id, updated_at FROM products ORDER BY id DESC";
$products_result = $conn->query($products_query);

if ($products_result) {
    while ($product = $products_result->fetch_assoc()) {
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($base_url . '/product-details.php?id=' . $product['id']) . '</loc>' . "\n";
        if ($product['updated_at']) {
            echo '    <lastmod>' . date('Y-m-d', strtotime($product['updated_at'])) . '</lastmod>' . "\n";
        }
        echo '    <changefreq>weekly</changefreq>' . "\n";
        echo '    <priority>0.8</priority>' . "\n";
        echo '  </url>' . "\n";
    }
}

echo '</urlset>';

$conn->close();
?>
