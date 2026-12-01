<?php
include 'includes/db.php';
header('Content-Type: application/json');

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'logs/update_order_errors.log');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get order ID
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

// Validate that the order exists
$check_order = $conn->prepare("SELECT order_id, customer_id, order_number FROM orders WHERE order_id = ?");
$check_order->bind_param("i", $order_id);
$check_order->execute();
$order_check_result = $check_order->get_result();
if ($order_check_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}
$order_data = $order_check_result->fetch_assoc();
$customer_id = $order_data['customer_id'];
$order_number = $order_data['order_number'];

// Validate required fields
$required_fields = [
    'orderTakenBy', 'assignToMaster', 'store', 'orderDate', 
    'deliveryDateInhouse', 'deliveryDateCustomer', 'totalAmount', 
    'advanceAmount', 'balanceAmount', 'customerName', 'customerMobile'
];

foreach ($required_fields as $field) {
    if (!isset($_POST[$field])){
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

// Start transaction
$conn->begin_transaction();

try {
    // 1. Update order information
    $order_taken_by = intval($_POST['orderTakenBy']);
    $assign_to_master = intval($_POST['assignToMaster']);
    $store_id = intval($_POST['store']);
    $order_date = $conn->real_escape_string($_POST['orderDate']);
    $delivery_date_inhouse = $conn->real_escape_string($_POST['deliveryDateInhouse']);
    $delivery_date_customer = $conn->real_escape_string($_POST['deliveryDateCustomer']);
    $total_amount = floatval($_POST['totalAmount']);
    $advance_amount = floatval($_POST['advanceAmount']);
    $balance_amount = floatval($_POST['balanceAmount']);
    $status = isset($_POST['status']) ? $conn->real_escape_string($_POST['status']) : $order_data['status'];
    
    $update_order = $conn->prepare("
        UPDATE orders 
        SET order_taken_by = ?, 
            assigned_master = ?, 
            store_id = ?, 
            order_date = ?, 
            delivery_date_inhouse = ?,
            delivery_date_customer = ?,
            total_amount = ?, 
            advance_amount = ?, 
            balance_amount = ?,
            status = ?,
            updated_at = NOW()
        WHERE order_id = ?
    ");
    $update_order->bind_param(
        "iiisssssssi",
        $order_taken_by,
        $assign_to_master,
        $store_id,
        $order_date,
        $delivery_date_inhouse,
        $delivery_date_customer,
        $total_amount,
        $advance_amount,
        $balance_amount,
        $status,
        $order_id
    );
    $update_order->execute();
    
    if ($update_order->affected_rows === -1 && $conn->error) {
        throw new Exception("Failed to update order information: " . $conn->error);
    }
    
    // Propagate status to all items in this order if status changed
    if (isset($_POST['status'])) {
        $update_items = $conn->prepare("UPDATE order_items SET status = ? WHERE order_id = ?");
        $update_items->bind_param("si", $status, $order_id);
        $update_items->execute();
        $update_items->close();
    }
    
    // 2. Update customer information
    $customer_name = $conn->real_escape_string($_POST['customerName']);
    $customer_address = $conn->real_escape_string($_POST['customerAddress'] ?? '');
    $customer_mobile = $conn->real_escape_string($_POST['customerMobile']);
    $customer_whatsapp = $conn->real_escape_string($_POST['customerWhatsapp'] ?? $_POST['customerMobile']);
    
    $update_customer = $conn->prepare("
        UPDATE customers 
        SET customer_name = ?, 
            address = ?, 
            mobile = ?, 
            whatsapp_number = ?,
            updated_at = NOW()
        WHERE customer_id = ?
    ");
    $update_customer->bind_param(
        "ssssi",
        $customer_name,
        $customer_address,
        $customer_mobile,
        $customer_whatsapp,
        $customer_id
    );
    $update_customer->execute();
    
    if ($update_customer->affected_rows === -1 && $conn->error) {
        throw new Exception("Failed to update customer information: " . $conn->error);
    }
    
    // 3. Process order items (particulars)
    $particulars = $_POST['particulars'] ?? [];
    
    if (!is_array($particulars)) {
        throw new Exception("Invalid particulars data format");
    }
    
    // Get existing items to track deletions
    $existing_items = [];
    $existing_items_query = $conn->prepare("SELECT item_id FROM order_items WHERE order_id = ?");
    $existing_items_query->bind_param("i", $order_id);
    $existing_items_query->execute();
    $existing_items_result = $existing_items_query->get_result();
    while ($row = $existing_items_result->fetch_assoc()) {
        $existing_items[] = $row['item_id'];
    }
    
    // Process each item from the form
    foreach ($particulars as $index => $particular) {
        // Basic validation
        if (empty($particular['name']) || empty($particular['type'])) {
            continue;
        }
        
        $item_id = isset($particular['id']) ? intval($particular['id']) : 0;
        $name = $conn->real_escape_string(trim($particular['name']));
        $type = $conn->real_escape_string($particular['type']);
        $price = floatval($particular['price']);
        $description = $conn->real_escape_string($particular['description'] ?? '');
        $is_embroidery = isset($particular['is_embroidery']) ? 1 : 0;
        $existing_image = $particular['existing_image'] ?? null;
        
        if ($item_id > 0) {
            // Update existing item
            $update_item = $conn->prepare("
                UPDATE order_items 
                SET item_name = ?, 
                    item_type = ?, 
                    price = ?,
                    description = ?,
                    is_embroidery = ?,
                    updated_at = NOW()
                WHERE item_id = ? AND order_id = ?
            ");
            // Corrected parameter types: 3 strings, 1 double, 3 integers
            $update_item->bind_param(
                "ssdsiii",
                $name,
                $type,
                $price,
                $description,
                $is_embroidery,
                $item_id,
                $order_id
            );
            $update_item->execute();
            if ($update_item->error) {
                throw new Exception("Failed to update item: " . $update_item->error);
            }
            // Remove from existing items array so we know it's been processed
            if (($key = array_search($item_id, $existing_items)) !== false) {
                unset($existing_items[$key]);
            }
        } else {
            // Insert new item
            $insert_item = $conn->prepare("
                INSERT INTO order_items (
                    order_id, item_name, item_type, price, description, 
                    is_embroidery, status, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
            ");
            $insert_item->bind_param(
                "issdsi",
                $order_id,
                $name,
                $type,
                $price,
                $description,
                $is_embroidery
            );
            $insert_item->execute();
            if ($insert_item->error) {
                throw new Exception("Failed to insert item: " . $insert_item->error);
            }
            $item_id = $conn->insert_id;
        }
        
        // Handle main image upload
        if (isset($_FILES['particulars']['tmp_name'][$index]['image']) && 
            $_FILES['particulars']['tmp_name'][$index]['image']) {
            $image_tmp = $_FILES['particulars']['tmp_name'][$index]['image'];
            $image_name = $_FILES['particulars']['name'][$index]['image'];
            $image_ext = pathinfo($image_name, PATHINFO_EXTENSION);
            $new_image_name = "item_" . $item_id . "_" . uniqid() . ".{$image_ext}";
            $upload_path = "uploads/orders/{$order_id}/{$new_image_name}";
            
            // Create directory if it doesn't exist
            $upload_dir = "uploads/orders/{$order_id}/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (move_uploaded_file($image_tmp, $upload_path)) {
                // Delete old image if it exists
                if ($existing_image && file_exists($existing_image)) {
                    unlink($existing_image);
                }
                
                $update_image = $conn->prepare("
                    UPDATE order_items 
                    SET image = ? 
                    WHERE item_id = ?
                ");
                $update_image->bind_param("si", $upload_path, $item_id);
                $update_image->execute();
            }
        } elseif ($existing_image) {
            // Keep existing image if no new one was uploaded
            $update_image = $conn->prepare("
                UPDATE order_items 
                SET image = ? 
                WHERE item_id = ?
            ");
            $update_image->bind_param("si", $existing_image, $item_id);
            $update_image->execute();
        }
        
        // Process measurements
        $measurements = $particular['measurements'] ?? [];
        $measurement_json = json_encode($measurements);
        
        // First delete all existing measurements for this item
        $delete_measurements = $conn->prepare("DELETE FROM measurements WHERE item_id = ?");
        $delete_measurements->bind_param("i", $item_id);
        $delete_measurements->execute();
        
        // Insert measurements
        foreach ($measurements as $name => $value) {
            if (!empty($value)) {
                $name = $conn->real_escape_string(str_replace('_', ' ', $name));
                $value = $conn->real_escape_string($value);
                
                $insert_measurement = $conn->prepare("
                    INSERT INTO measurements (item_id, measurement_name, measurement_value)
                    VALUES (?, ?, ?)
                ");
                $insert_measurement->bind_param("iss", $item_id, $name, $value);
                $insert_measurement->execute();
            }
        }
        
        // Process drawings
        $drawings = $particular['drawings'] ?? [];
        
        // First delete all existing drawings for this item
        $delete_drawings = $conn->prepare("DELETE FROM description_items WHERE item_id = ?");
        $delete_drawings->bind_param("i", $item_id);
        $delete_drawings->execute();
        
        // Then insert the drawings
        foreach ($drawings as $drawing) {
            if (!empty($drawing['name'])) {
                $drawing_name = $conn->real_escape_string($drawing['name']);
                $drawing_id = isset($drawing['id']) ? intval($drawing['id']) : 0;
                $existing_drawing_image = $drawing['existing_image'] ?? null;
                
                // Handle new drawing image
                if (!empty($drawing['image']) && strpos($drawing['image'], 'data:image') === 0) {
                    // Save drawing image to file
                    $drawing_filename = "drawing_" . $item_id . "_" . uniqid() . ".png";
                    $drawing_path = "uploads/orders/{$order_id}/{$drawing_filename}";
                    
                    // Convert base64 to file
                    $drawing_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $drawing['image']));
                    if (file_put_contents($drawing_path, $drawing_data)) {
                        // Delete old drawing image if it exists
                        if ($existing_drawing_image && file_exists($existing_drawing_image)) {
                            unlink($existing_drawing_image);
                        }
                        
                        $insert_drawing = $conn->prepare("
                            INSERT INTO description_items (
                                item_id, description_name, description_image, created_at
                            ) VALUES (?, ?, ?, NOW())
                        ");
                        $insert_drawing->bind_param("iss", $item_id, $drawing_name, $drawing_path);
                        $insert_drawing->execute();
                    }
                } elseif ($existing_drawing_image) {
                    // Keep existing drawing if no new one was provided
                    $insert_drawing = $conn->prepare("
                        INSERT INTO description_items (
                            item_id, description_name, description_image, created_at
                        ) VALUES (?, ?, ?, NOW())
                    ");
                    $insert_drawing->bind_param("iss", $item_id, $drawing_name, $existing_drawing_image);
                    $insert_drawing->execute();
                }
            }
        }
        
        // Process reference photos
        $existing_references = $particular['existing_references'] ?? [];
        
        // Delete removed reference photos
        if (!empty($existing_references)) {
            // Get all current photos for this item
            $current_photos = [];
            $get_photos = $conn->prepare("SELECT photo_id, photo_path FROM photos WHERE item_id = ?");
            $get_photos->bind_param("i", $item_id);
            $get_photos->execute();
            $photos_result = $get_photos->get_result();
            while ($photo = $photos_result->fetch_assoc()) {
                if (!in_array($photo['photo_path'], $existing_references)) {
                    // Delete photo file
                    if (file_exists($photo['photo_path'])) {
                        unlink($photo['photo_path']);
                    }
                    // Delete from database
                    $delete_photo = $conn->prepare("DELETE FROM photos WHERE photo_id = ?");
                    $delete_photo->bind_param("i", $photo['photo_id']);
                    $delete_photo->execute();
                }
            }
        }
        
        // Handle new photo uploads
        if (isset($_FILES['particulars']['tmp_name'][$index]['photos'])) {
            $photo_files = $_FILES['particulars']['tmp_name'][$index]['photos'];
            $photo_names = $_FILES['particulars']['name'][$index]['photos'];
            
            if (is_array($photo_files)) {
                foreach ($photo_files as $photo_index => $photo_tmp) {
                    if ($photo_tmp) {
                        $photo_name = $photo_names[$photo_index];
                        $photo_ext = pathinfo($photo_name, PATHINFO_EXTENSION);
                        $new_photo_name = "ref_" . $item_id . "_" . uniqid() . ".{$photo_ext}";
                        $photo_path = "uploads/orders/{$order_id}/{$new_photo_name}";
                        
                        if (move_uploaded_file($photo_tmp, $photo_path)) {
                            $insert_photo = $conn->prepare("
                                INSERT INTO photos (
                                    item_id, photo_path, upload_date
                                ) VALUES (?, ?, NOW())
                            ");
                            $insert_photo->bind_param("is", $item_id, $photo_path);
                            $insert_photo->execute();
                        }
                    }
                }
            }
        }
    }
    
    // 4. Delete items that were removed from the form
    $deleted_items = isset($_POST['deleted_particulars']) ? $_POST['deleted_particulars'] : [];
    if (!is_array($deleted_items)) {
        $deleted_items = [];
    }
    
    // Combine items deleted via UI and items not present in the form
    $all_items_to_delete = array_merge($existing_items, $deleted_items);
    $all_items_to_delete = array_unique($all_items_to_delete);
    
    foreach ($all_items_to_delete as $item_id_to_delete) {
        // First delete related measurements
        $delete_measurements = $conn->prepare("DELETE FROM measurements WHERE item_id = ?");
        $delete_measurements->bind_param("i", $item_id_to_delete);
        $delete_measurements->execute();
        
        // Then delete related drawings and their files
        $get_drawings = $conn->prepare("SELECT description_image FROM description_items WHERE item_id = ?");
        $get_drawings->bind_param("i", $item_id_to_delete);
        $get_drawings->execute();
        $drawings_result = $get_drawings->get_result();
        while ($drawing = $drawings_result->fetch_assoc()) {
            if ($drawing['description_image'] && file_exists($drawing['description_image'])) {
                unlink($drawing['description_image']);
            }
        }
        
        $delete_drawings = $conn->prepare("DELETE FROM description_items WHERE item_id = ?");
        $delete_drawings->bind_param("i", $item_id_to_delete);
        $delete_drawings->execute();
        
        // Then delete related photos and their files
        $get_photos = $conn->prepare("SELECT photo_path FROM photos WHERE item_id = ?");
        $get_photos->bind_param("i", $item_id_to_delete);
        $get_photos->execute();
        $photos_result = $get_photos->get_result();
        while ($photo = $photos_result->fetch_assoc()) {
            if ($photo['photo_path'] && file_exists($photo['photo_path'])) {
                unlink($photo['photo_path']);
            }
        }
        
        $delete_photos = $conn->prepare("DELETE FROM photos WHERE item_id = ?");
        $delete_photos->bind_param("i", $item_id_to_delete);
        $delete_photos->execute();
        
        // Finally delete the item itself and its main image
        $get_item = $conn->prepare("SELECT image FROM order_items WHERE item_id = ?");
        $get_item->bind_param("i", $item_id_to_delete);
        $get_item->execute();
        $item_result = $get_item->get_result();
        if ($item = $item_result->fetch_assoc()) {
            if ($item['image'] && file_exists($item['image'])) {
                unlink($item['image']);
            }
        }
        
        $delete_item = $conn->prepare("DELETE FROM order_items WHERE item_id = ?");
        $delete_item->bind_param("i", $item_id_to_delete);
        $delete_item->execute();
    }
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Order updated successfully',
        'order_number' => $order_number,
        'order_id' => $order_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    error_log("Error updating order $order_id: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error updating order: ' . $e->getMessage()
    ]);
}
?>