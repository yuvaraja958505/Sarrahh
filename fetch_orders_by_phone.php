<?php
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$phone = trim($_GET['phone'] ?? '');
$name = trim($_GET['name'] ?? '');

if ($phone === '') {
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT o.order_id, o.order_number, o.order_date, c.customer_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.customer_id
    WHERE c.mobile = ?
";

if ($name !== '') {
    $sql .= " AND c.customer_name = ?";
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $conn->prepare($sql);

if ($name !== '') {
    $stmt->bind_param('ss', $phone, $name);
} else {
    $stmt->bind_param('s', $phone);
}

$stmt->execute();
$res = $stmt->get_result();

$orders = [];
while ($row = $res->fetch_assoc()) {
    $orders[] = [
        'order_id' => $row['order_id'],
        'order_number' => $row['order_number'],
        'order_date' => $row['order_date'],
        'customer_name' => $row['customer_name']
    ];
}

echo json_encode($orders);
$stmt->close();
$conn->close();