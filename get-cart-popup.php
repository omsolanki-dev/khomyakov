<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['items' => [], 'subtotal' => 0]);
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch cart items with product details
$query = "SELECT c.*, p.name, p.price, p.image,
          (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
          FROM cart c
          JOIN products p ON c.product_id = p.id
          WHERE c.user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$subtotal = 0;

while ($row = $result->fetch_assoc()) {
    // Use primary image if available, otherwise use main product image
    $image = $row['primary_image'] ?: $row['image'];
    
    // Normalize image path
    if (strpos($image, 'http') === false) {
        if (strpos($image, '../uploads/') === 0) {
            $image = 'uploads/' . basename($image);
        } elseif (strpos($image, 'uploads/') !== 0 && !empty($image)) {
            $image = 'uploads/' . $image;
        }
    }
    
    $item_total = $row['price'] * $row['quantity'];
    $subtotal += $item_total;
    
    $items[] = [
        'id' => $row['id'],
        'product_id' => $row['product_id'],
        'name' => $row['name'],
        'size' => $row['size'],
        'price' => $row['price'],
        'quantity' => $row['quantity'],
        'image' => $image,
        'item_total' => $item_total
    ];
}

echo json_encode([
    'items' => $items,
    'subtotal' => $subtotal,
    'count' => count($items)
]);
?>
