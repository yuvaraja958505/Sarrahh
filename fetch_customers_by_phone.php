<?php
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$phone = trim($_GET['phone'] ?? '');

if ($phone === '') {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT MAX(customer_id) as customer_id, customer_name, mobile, MAX(whatsapp_number) as whatsapp_number, MAX(address) as address
    FROM customers
    WHERE mobile LIKE ? OR whatsapp_number LIKE ?
    GROUP BY mobile, customer_name
    LIMIT 10
");
$searchTerm = "%$phone%";
$stmt->bind_param('ss', $searchTerm, $searchTerm);
$stmt->execute();
$res = $stmt->get_result();

$customers = [];
while ($row = $res->fetch_assoc()) {
    $customers[] = $row;
}

echo json_encode($customers);
$stmt->close();
$conn->close();
