<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['cart_id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$cart_id = intval($_POST['cart_id']);
$user_id = $_SESSION['user_id'];

$query = "DELETE FROM cart WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $cart_id, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>
