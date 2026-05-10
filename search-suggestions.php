<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$suggestions = [];

if (strlen($query) >= 2) {
    $search_term = "%$query%";
    // Prioritize name matches, then category
    $sql = "SELECT p.id, p.name, p.category, 
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as thumbnail
            FROM products p 
            WHERE p.name LIKE ? OR p.category LIKE ? OR p.description LIKE ?
            ORDER BY 
                CASE 
                    WHEN p.name LIKE ? THEN 1 
                    WHEN p.category LIKE ? THEN 2 
                    ELSE 3 
                END ASC
            LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $search_term, $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $img = $row['thumbnail'];
        if (strpos($img, 'http') === false && !empty($img)) {
            if (strpos($img, 'uploads/') !== 0) $img = 'uploads/' . $img;
        }
        
        $suggestions[] = [
            'name' => $row['name'],
            'category' => $row['category'],
            'id' => $row['id'],
            'image' => $img ?: 'assets/placeholder.jpg'
        ];
    }
}

echo json_encode($suggestions);
?>
