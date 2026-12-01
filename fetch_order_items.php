<?php
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$order_id = intval($_GET['order_id'] ?? 0);

if ($order_id <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT item_id, item_name, description, item_type, price, status, image, is_embroidery
    FROM order_items
    WHERE order_id = ?
");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$res = $stmt->get_result();

$items = [];
while ($row = $res->fetch_assoc()) {
    $itemId = $row['item_id'];
    
    // Fetch measurements for each item
    $mStmt = $conn->prepare("
        SELECT measurement_name, measurement_value
        FROM measurements
        WHERE item_id = ?
    ");
    $mStmt->bind_param('i', $itemId);
    $mStmt->execute();
    $mRes = $mStmt->get_result();
    
    $measurements = [];
    while ($mRow = $mRes->fetch_assoc()) {
        $measurements[$mRow['measurement_name']] = $mRow['measurement_value'];
    }
    
    $row['measurements'] = $measurements;
    $items[] = $row;
    $mStmt->close();
}

echo json_encode($items);
$stmt->close();
$conn->close();
