<?php
include 'includes/db.php';

header('Content-Type: application/json');

try {
    // Validate input
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT); // should be INT, not STRING
    $newStatus = filter_input(INPUT_POST, 'new_status', FILTER_SANITIZE_STRING);
    
    if (!$orderId || !$itemId || !$newStatus) {
        throw new Exception('Invalid input data');
    }

    // Validate status is one of the allowed values
    $allowedStatuses = ['embroidery', 'cutting', 'stitching', 'packing', 'delivery'];
    if (!in_array($newStatus, $allowedStatuses)) {
        throw new Exception('Invalid status value');
    }

    // Update database
    $stmt = $conn->prepare("UPDATE order_items SET status = ? WHERE order_id = ? AND item_id = ?");
    $stmt->bind_param("sii", $newStatus, $orderId, $itemId);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Also update the parent order status if necessary
            // For a robust system, we might want to calculate the overall status,
            // but for now, we'll sync the order status to reflect the item's progress.
            $stmt_order = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
            $stmt_order->bind_param("si", $newStatus, $orderId);
            $stmt_order->execute();
            $stmt_order->close();

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No records updated - item not found']);
        }
    } else {
        throw new Exception($stmt->error);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
