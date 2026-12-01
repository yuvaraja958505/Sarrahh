<?php
include 'includes/db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['items']) || !is_array($data['items']) || !isset($data['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$order_id = intval($data['order_id']);
$total = 0;

foreach ($data['items'] as $item) {
    $item_id = intval($item['item_id']);
    $price = floatval($item['price']);
    $total += $price;
    $conn->query("UPDATE order_items SET price = $price WHERE item_id = $item_id AND order_id = $order_id");
}

$conn->query("UPDATE orders SET total_amount = $total, balance_amount = total_amount - advance_amount WHERE order_id = $order_id");

echo json_encode(['success' => true]);
