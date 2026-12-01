<?php
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$order_id = intval($_GET['order_id'] ?? 0);

if ($order_id <= 0) {
    echo json_encode(['error' => 'Invalid order ID']);
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        o.store_id, o.order_taken_by, o.assigned_master, o.order_date, 
        o.delivery_date_customer, o.delivery_date_inhouse,
        c.customer_name, c.address AS customer_address, c.mobile AS customer_mobile, c.whatsapp_number AS customer_whatsapp
    FROM orders o
    JOIN customers c ON o.customer_id = c.customer_id
    WHERE o.order_id = ?
    LIMIT 1
");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    echo json_encode($row);
} else {
    echo json_encode(['error' => 'Order not found']);
}

$stmt->close();
$conn->close();