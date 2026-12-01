<?php
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$customer_id = intval($_GET['customer_id'] ?? 0);

if ($customer_id <= 0) {
    echo json_encode(['error' => 'Invalid customer ID']);
    exit;
}

// Find the most recent item for this customer
$stmt = $conn->prepare("
    SELECT oi.item_id, oi.item_type, oi.item_name
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    WHERE o.customer_id = ?
    ORDER BY o.order_date DESC, oi.item_id DESC
    LIMIT 1
");
$stmt->bind_param('i', $customer_id);
$stmt->execute();
$res = $stmt->get_result();

if ($item = $res->fetch_assoc()) {
    $item_id = $item['item_id'];
    
    // Fetch measurements for this item
    $mStmt = $conn->prepare("
        SELECT measurement_name, measurement_value
        FROM measurements
        WHERE item_id = ?
    ");
    $mStmt->bind_param('i', $item_id);
    $mStmt->execute();
    $mRes = $mStmt->get_result();
    
    $measurements = [];
    while ($mRow = $mRes->fetch_assoc()) {
        $measurements[$mRow['measurement_name']] = $mRow['measurement_value'];
    }
    
    echo json_encode([
        'item_name' => $item['item_name'],
        'item_type' => $item['item_type'],
        'measurements' => $measurements
    ]);
    
    $mStmt->close();
} else {
    echo json_encode(['error' => 'No previous items found']);
}

$stmt->close();
$conn->close();
