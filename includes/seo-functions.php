<?php
/**
 * SEO Helper Functions
 * Generates meta tags, Open Graph tags, and structured data for SEO optimization
 */

/**
 * Generate meta description tag
 * @param string $description The meta description
 * @param int $max_length Maximum length (default: 160)
 * @return string HTML meta tag
 */
function generate_meta_description($description, $max_length = 160) {
    $description = strip_tags($description);
    if (strlen($description) > $max_length) {
        $description = substr($description, 0, $max_length - 3) . '...';
    }
    return '<meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Generate meta keywords tag
 * @param array|string $keywords Keywords as array or comma-separated string
 * @return string HTML meta tag
 */
function generate_meta_keywords($keywords) {
    if (is_array($keywords)) {
        $keywords = implode(', ', $keywords);
    }
    return '<meta name="keywords" content="' . htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Generate canonical URL tag
 * @param string|null $url Custom URL or null for current page
 * @return string HTML link tag
 */
function generate_canonical_url($url = null) {
    if ($url === null) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $uri = strtok($_SERVER['REQUEST_URI'], '?'); // Remove query string
        $url = $protocol . '://' . $host . $uri;
    }
    return '<link rel="canonical" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Generate Open Graph meta tags
 * @param array $data Associative array with og data
 * @return string HTML meta tags
 */
function generate_og_tags($data) {
    $defaults = [
        'og:type' => 'website',
        'og:site_name' => BRAND_NAME ?? 'Khomyakov'
    ];
    
    $data = array_merge($defaults, $data);
    $tags = [];
    
    foreach ($data as $property => $content) {
        if (!empty($content)) {
            $tags[] = '<meta property="' . htmlspecialchars($property, ENT_QUOTES, 'UTF-8') . 
                     '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
        }
    }
    
    return implode("\n    ", $tags);
}

/**
 * Generate Twitter Card meta tags
 * @param array $data Associative array with twitter data
 * @return string HTML meta tags
 */
function generate_twitter_tags($data) {
    $defaults = [
        'twitter:card' => 'summary_large_image'
    ];
    
    $data = array_merge($defaults, $data);
    $tags = [];
    
    foreach ($data as $name => $content) {
        if (!empty($content)) {
            $tags[] = '<meta name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . 
                     '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">';
        }
    }
    
    return implode("\n    ", $tags);
}

/**
 * Generate JSON-LD structured data
 * @param string $type Schema.org type (e.g., 'Product', 'Organization')
 * @param array $data Data for the schema
 * @return string HTML script tag with JSON-LD
 */
function generate_schema($type, $data) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => $type
    ];
    
    $schema = array_merge($schema, $data);
    
    $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    
    return '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>';
}

/**
 * Generate Organization schema
 * @return string JSON-LD script tag
 */
function generate_organization_schema() {
    $data = [
        'name' => BRAND_NAME ?? 'Khomyakov',
        'url' => get_base_url(),
        'logo' => get_base_url() . '/assets/logo.png',
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'contactType' => 'Customer Service',
            'email' => 'support@' . $_SERVER['HTTP_HOST']
        ],
        'sameAs' => [
            // Add social media URLs here
        ]
    ];
    
    return generate_schema('Organization', $data);
}

/**
 * Generate Product schema
 * @param array $product Product data from database
 * @return string JSON-LD script tag
 */
function generate_product_schema($product) {
    $data = [
        'name' => $product['name'],
        'description' => strip_tags($product['description']),
        'image' => get_base_url() . '/uploads/' . $product['image'],
        'sku' => $product['id'],
        'offers' => [
            '@type' => 'Offer',
            'price' => $product['price'],
            'priceCurrency' => 'INR',
            'availability' => $product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => get_base_url() . '/product-details.php?id=' . $product['id']
        ]
    ];
    
    // Add aggregate rating if reviews exist
    if (isset($product['rating']) && $product['rating'] > 0) {
        $data['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $product['rating'],
            'reviewCount' => $product['review_count'] ?? 0
        ];
    }
    
    return generate_schema('Product', $data);
}

/**
 * Generate BreadcrumbList schema
 * @param array $breadcrumbs Array of breadcrumb items [['name' => '', 'url' => ''], ...]
 * @return string JSON-LD script tag
 */
function generate_breadcrumb_schema($breadcrumbs) {
    $items = [];
    
    foreach ($breadcrumbs as $index => $crumb) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb['name'],
            'item' => $crumb['url']
        ];
    }
    
    $data = [
        'itemListElement' => $items
    ];
    
    return generate_schema('BreadcrumbList', $data);
}

/**
 * Generate WebSite schema with search action
 * @return string JSON-LD script tag
 */
function generate_website_schema() {
    $data = [
        'name' => BRAND_NAME ?? 'Khomyakov',
        'url' => get_base_url(),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => get_base_url() . '/search.php?q={search_term_string}'
            ],
            'query-input' => 'required name=search_term_string'
        ]
    ];
    
    return generate_schema('WebSite', $data);
}

/**
 * Get base URL of the website
 * @return string Base URL
 */
function get_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . '://' . $host;
}

/**
 * Generate complete SEO tags for a page
 * @param array $page_data Page-specific SEO data
 * @return string All SEO tags combined
 */
function generate_seo_tags($page_data) {
    $tags = [];
    
    // Meta description
    if (isset($page_data['description'])) {
        $tags[] = generate_meta_description($page_data['description']);
    }
    
    // Meta keywords
    if (isset($page_data['keywords'])) {
        $tags[] = generate_meta_keywords($page_data['keywords']);
    }
    
    // Canonical URL
    $tags[] = generate_canonical_url($page_data['canonical'] ?? null);
    
    // Open Graph tags
    if (isset($page_data['og'])) {
        $tags[] = generate_og_tags($page_data['og']);
    }
    
    // Twitter tags
    if (isset($page_data['twitter'])) {
        $tags[] = generate_twitter_tags($page_data['twitter']);
    }
    
    return implode("\n    ", $tags);
}
