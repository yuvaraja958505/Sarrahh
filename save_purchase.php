<?php

// ==================== ENHANCED LOGGING SYSTEM ====================
$debugLogPath = __DIR__ . '/savedebug.log';

// Initialize log file with proper permissions
if (!file_exists($debugLogPath)) {
    @file_put_contents($debugLogPath, "[" . date('Y-m-d H:i:s') . "] LOG FILE INITIALIZED\n");
    @chmod($debugLogPath, 0666);
}

$debugLog = function($message, $data = null) use ($debugLogPath) {
    try {
        $timestamp = date('Y-m-d H:i:s.v');
        $logMessage = "[$timestamp] $message";
        
        if ($data !== null) {
            $logMessage .= " | " . (is_string($data) ? $data : json_encode($data, 
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
        }
        
        $bytesWritten = @file_put_contents($debugLogPath, $logMessage . PHP_EOL, FILE_APPEND | LOCK_EX);
        
        if ($bytesWritten === false) {
            error_log("Failed to write to debug log: " . print_r(error_get_last(), true));
        }
    } catch (Exception $e) {
        error_log("Debug logger exception: " . $e->getMessage());
    }
};

// Register shutdown function for error logging
register_shutdown_function(function() use ($debugLog) {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $debugLog("FATAL ERROR", $error);
    }
});

$debugLog("================ NEW REQUEST ================");
$debugLog("Request started", [
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
]);
// =====================================================

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

$response = [
    'success' => false,
    'message' => 'An error occurred',
    'order_id' => null,
    'order_number' => null
];

try {
    // Session handling
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $debugLog("Invalid request method", ['method' => $_SERVER['REQUEST_METHOD']]);
        throw new RuntimeException('Only POST requests allowed', 405);
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'multipart/form-data') === false) {
        $debugLog("Invalid content type", ['content_type' => $contentType]);
        throw new RuntimeException('Content-Type must be multipart/form-data', 415);
    }

    $debugLog("Received POST data", [
        'post_keys' => array_keys($_POST),
        'files_keys' => array_keys($_FILES)
    ]);
    $debugLog("RAW POST", $_POST);
    $debugLog("RAW FILES", $_FILES);

    // Validate required fields
    $requiredFields = [
        'customerName', 'customerMobile', 'store',
        'orderTakenBy', 'orderDate', 'deliveryDateCustomer', 'deliveryDateInhouse',
        'totalAmount', 'particulars'
    ];

    $missingFields = array_diff($requiredFields, array_keys($_POST));
    if (!empty($missingFields)) {
        $debugLog("Missing required fields", ['missing_fields' => $missingFields]);
        throw new InvalidArgumentException(
            'Missing required fields: ' . implode(', ', $missingFields), 
            400
        );
    }

    $debugLog("Validating particulars JSON");
    if (is_string($_POST['particulars'])) {
        $particulars = json_decode($_POST['particulars'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $debugLog("Invalid particulars JSON", [
                'error' => json_last_error_msg(),
                'input' => substr($_POST['particulars'], 0, 200) . (strlen($_POST['particulars']) > 200 ? '...' : '')
            ]);
            throw new InvalidArgumentException(
                'Invalid order items format: ' . json_last_error_msg(), 
                400
            );
        }
    } elseif (is_array($_POST['particulars'])) {
        $particulars = $_POST['particulars'];
    } else {
        $particulars = [];
    }
    $debugLog("Particulars decoded successfully", ['item_count' => count($particulars)]);

    // Database connection
    $debugLog("Initializing database connection");
    require_once __DIR__ . '/includes/db.php';
    
    if ($conn->connect_error) {
        $debugLog("Database connection failed", ['error' => $conn->connect_error]);
        throw new RuntimeException('Database connection failed', 500);
    }
    $debugLog("Database connected", [
        'server' => $conn->host_info,
        'thread_id' => $conn->thread_id
    ]);

    // Configure transaction
    $debugLog("Configuring transaction settings");
    $conn->autocommit(false);
    $conn->query("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
    $conn->query("SET SESSION wait_timeout = 300");
    $conn->query("SET SESSION innodb_lock_wait_timeout = 60");

    try {
        $debugLog("Starting database transaction");
        $conn->begin_transaction();

        // Check if appending to an existing order
        $orderId = null;
        if (!empty($_POST['appendOrderId'])) {
            // Only add particulars to existing order
            $orderId = (int)$_POST['appendOrderId'];
            $debugLog("Appending to existing order", ['order_id' => $orderId]);

            // Validate that the order belongs to the customer
            $validateOrderStmt = $conn->prepare("
                SELECT o.order_id, c.customer_id
                FROM orders o
                JOIN customers c ON o.customer_id = c.customer_id
                WHERE o.order_id = ? AND c.mobile = ?
            ");
            $validateOrderStmt->bind_param('is', $orderId, $_POST['customerMobile']);
            $validateOrderStmt->execute();
            $validateOrderResult = $validateOrderStmt->get_result();

            if ($validateOrderResult->num_rows === 0) {
                $debugLog("Invalid order ID for the given customer", [
                    'order_id' => $orderId,
                    'mobile' => $_POST['customerMobile']
                ]);
                throw new InvalidArgumentException('Invalid order ID for the given customer', 403);
            }

            $validateOrderStmt->close();

            // Fetch order number and set upload directory for append mode
            $orderQuery = $conn->prepare("SELECT order_number FROM orders WHERE order_id = ?");
            $orderQuery->bind_param('i', $orderId);
            $orderQuery->execute();
            $orderQuery->bind_result($orderNumber);
            $orderQuery->fetch();
            $orderQuery->close();

            $uploadDir = "uploads/orders/$orderId/";
            if (!file_exists($uploadDir)) {
                if (!mkdir($uploadDir, 0777, true)) {
                    throw new Exception('Failed to create upload directory.');
                }
                $debugLog("Created upload directory", ['path' => $uploadDir]);
            }
        } else {
            // 1. Insert Customer
            $customerData = [
                'id' => !empty($_POST['customerId']) ? (int)$_POST['customerId'] : null,
                'name' => trim($_POST['customerName']),
                'mobile' => trim($_POST['customerMobile']),
                'whatsapp' => !empty($_POST['customerWhatsapp']) 
                    ? trim($_POST['customerWhatsapp']) 
                    : trim($_POST['customerMobile']),
                'address' => !empty($_POST['customerAddress']) 
                    ? trim($_POST['customerAddress']) 
                    : null
            ];
            $debugLog("Preparing customer data", $customerData);

            $customerId = null;

            if ($customerData['id']) {
                // If ID is provided, use it directly
                $customerId = $customerData['id'];
                $debugLog("Using provided customerId", ['customer_id' => $customerId]);
                
                // Update customer details (user confirmed they want updates)
                $updateCustomerStmt = $conn->prepare("
                    UPDATE customers SET 
                        customer_name = ?, whatsapp_number = ?, address = ?
                    WHERE customer_id = ?
                ");
                $updateCustomerStmt->bind_param('sssi', 
                    $customerData['name'], 
                    $customerData['whatsapp'], 
                    $customerData['address'], 
                    $customerId
                );
                $updateCustomerStmt->execute();
                $updateCustomerStmt->close();
            } else {
                // Check if customer exists by BOTH name and mobile to support multiple people on same phone
                $checkCustomerStmt = $conn->prepare("SELECT customer_id FROM customers WHERE mobile = ? AND customer_name = ? LIMIT 1");
                $checkCustomerStmt->bind_param('ss', $customerData['mobile'], $customerData['name']);
                $checkCustomerStmt->execute();
                $checkCustomerResult = $checkCustomerStmt->get_result();
                
                if ($row = $checkCustomerResult->fetch_assoc()) {
                    $customerId = $row['customer_id'];
                    $debugLog("Existing customer found by name and mobile", ['customer_id' => $customerId]);
                    
                    // Update details
                    $updateCustomerStmt = $conn->prepare("
                        UPDATE customers SET 
                            whatsapp_number = ?, address = ?
                        WHERE customer_id = ?
                    ");
                    $updateCustomerStmt->bind_param('ssi', 
                        $customerData['whatsapp'], 
                        $customerData['address'], 
                        $customerId
                    );
                    $updateCustomerStmt->execute();
                    $updateCustomerStmt->close();
                } else {
                    // Create new customer
                    $customerStmt = $conn->prepare("
                        INSERT INTO customers (
                            customer_name, mobile, whatsapp_number, 
                            address, created_at
                        ) VALUES (?, ?, ?, ?, NOW())
                    ");

                    if ($customerStmt === false) {
                        $debugLog("Customer statement prepare failed", ['error' => $conn->error]);
                        throw new RuntimeException('Failed to prepare customer statement', 500);
                    }

                    $customerStmt->bind_param(
                        'ssss', 
                        $customerData['name'],
                        $customerData['mobile'],
                        $customerData['whatsapp'],
                        $customerData['address']
                    );

                    if (!$customerStmt->execute()) {
                        $debugLog("Customer insert failed", ['error' => $customerStmt->error]);
                        throw new RuntimeException('Failed to save customer: ' . $customerStmt->error, 500);
                    }

                    $customerId = $customerStmt->insert_id;
                    $customerStmt->close();
                    $debugLog("New customer created", ['customer_id' => $customerId]);
                }
                $checkCustomerStmt->close();
            }

            // 2. Insert Order
            $orderData = [
                'store_id' => (int)$_POST['store'],
                'order_taken_by' => (int)$_POST['orderTakenBy'],
                'assigned_master' => isset($_POST['assignToMaster']) && $_POST['assignToMaster'] !== '' 
                    ? (int)$_POST['assignToMaster'] 
                    : null,
                'order_date' => $_POST['orderDate'],
                'delivery_date_customer' => $_POST['deliveryDateCustomer'],
                'delivery_date_inhouse' => $_POST['deliveryDateInhouse'],
                'total_amount' => (float)$_POST['totalAmount'],
                'advance_amount' => !empty($_POST['advanceAmount']) 
                    ? (float)$_POST['advanceAmount'] 
                    : 0,
                'balance_amount' => !empty($_POST['balanceAmount']) 
                    ? (float)$_POST['balanceAmount'] 
                    : (float)$_POST['totalAmount']
            ];
            $debugLog("Preparing order data", $orderData);

            $orderStmt = $conn->prepare("
                INSERT INTO orders (
                    order_number, store_id, customer_id, 
                    order_taken_by, assigned_master,
                    order_date, delivery_date_customer, delivery_date_inhouse, 
                    total_amount, advance_amount, balance_amount,
                    status, created_by, created_at
                ) VALUES ('', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
            ");

            if ($orderStmt === false) {
                $debugLog("Order statement prepare failed", ['error' => $conn->error]);
                throw new RuntimeException('Failed to prepare order statement', 500);
            }

            $orderStmt->bind_param(
                'iiiisssdddi',
                $orderData['store_id'],
                $customerId,
                $orderData['order_taken_by'],
                $orderData['assigned_master'],
                $orderData['order_date'],
                $orderData['delivery_date_customer'],
                $orderData['delivery_date_inhouse'],
                $orderData['total_amount'],
                $orderData['advance_amount'],
                $orderData['balance_amount'],
                $loggedInUserId
            );

            if (!$orderStmt->execute()) {
                $debugLog("Order insert failed", ['error' => $orderStmt->error]);
                throw new RuntimeException('Failed to save order: ' . $orderStmt->error, 500);
            }

            $orderId = $orderStmt->insert_id;
            $orderStmt->close();
            $debugLog("Order created", ['order_id' => $orderId]);

            // 3. Generate Order Number
            $debugLog("Generating order number");
            $storeQuery = $conn->prepare("SELECT store_code FROM stores WHERE store_id = ?");
            if ($storeQuery === false) {
                throw new RuntimeException("Store query prepare failed: " . $conn->error);
            }
            
            $storeQuery->bind_param('i', $orderData['store_id']);
            if (!$storeQuery->execute()) {
                throw new RuntimeException("Store query execute failed: " . $storeQuery->error);
            }
            
            $storeResult = $storeQuery->get_result();
            $storeData = $storeResult->fetch_assoc();
            $storeQuery->close();
            
            if (!$storeData) {
                throw new RuntimeException("Store not found: " . $orderData['store_id']);
            }
            
            $orderNumber = (string)$orderId;
            $debugLog("Generated order number", ['order_number' => $orderNumber]);
            
            $updateStmt = $conn->prepare("UPDATE orders SET order_number = ? WHERE order_id = ?");
            if ($updateStmt === false) {
                throw new RuntimeException("Update prepare failed: " . $conn->error);
            }
            
            $updateStmt->bind_param('si', $orderNumber, $orderId);
            if (!$updateStmt->execute()) {
                throw new RuntimeException("Update execute failed: " . $updateStmt->error);
            }
            
            $updateStmt->close();

            // Create upload directory for this order
            $uploadDir = "uploads/orders/$orderId/";
            if (!file_exists($uploadDir)) {
                if (!mkdir($uploadDir, 0777, true)) {
                    throw new Exception('Failed to create upload directory.');
                }
                $debugLog("Created upload directory", ['path' => $uploadDir]);
            }
        }

        // 4. Process Order Items
        $debugLog("Processing order items", ['count' => count($particulars)]);
        foreach ($particulars as $index => $item) {
            $debugLog("Processing particular", [
                'index' => $index,
                'particular' => $item
            ]);
            
            // Skip if name or type is empty
            if (empty($item['name']) || empty($item['type'])) {
                $debugLog("Skipping item - missing name or type", ['index' => $index]);
                continue;
            }

            // Process profile image
            $profileImagePath = '';
            $debugLog("Processing profile image for item", [
                'index' => $index,
                'files_tmp_name' => $_FILES['particulars']['tmp_name'][$index]['image'] ?? null,
                'files_name' => $_FILES['particulars']['name'][$index]['image'] ?? null,
                'is_uploaded' => isset($_FILES['particulars']['tmp_name'][$index]['image']) 
                    ? is_uploaded_file($_FILES['particulars']['tmp_name'][$index]['image']) 
                    : null,
                'full_files_array' => $_FILES['particulars']
            ]);

            if (isset($_FILES['particulars']['tmp_name'][$index]['image']) && 
                is_uploaded_file($_FILES['particulars']['tmp_name'][$index]['image'])) {
                $debugLog("Profile image is set and is an uploaded file", [
                    'tmp_name' => $_FILES['particulars']['tmp_name'][$index]['image'],
                    'name' => $_FILES['particulars']['name'][$index]['image']
                ]);
                
                $fileInfo = pathinfo($_FILES['particulars']['name'][$index]['image']);
                $ext = strtolower($fileInfo['extension'] ?? 'jpg');
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'heic', 'heif', 'avif'];
                
                if (!in_array($ext, $allowedExtensions)) {
                    throw new Exception('Invalid image file type. Only JPG, PNG, and GIF are allowed.');
                }

                $profileImagePath = $uploadDir . 'profile_' . uniqid() . '.' . $ext;
                
                if (move_uploaded_file(
                        $_FILES['particulars']['tmp_name'][$index]['image'],
                        $profileImagePath
                    )) {
                    $debugLog("Item image uploaded", ['path' => $profileImagePath]);
                } else {
                    $debugLog("Item image upload failed", ['error' => error_get_last()]);
                    throw new Exception('Failed to upload profile image.');
                }
            } else {
                $debugLog("Profile image not uploaded or not set", [
                    'index' => $index,
                    'tmp_name' => $_FILES['particulars']['tmp_name'][$index]['image'] ?? null,
                    'name' => $_FILES['particulars']['name'][$index]['image'] ?? null
                ]);
            }

            // Insert order item
            $itemSql = "INSERT INTO order_items (
                order_id, item_name, description, item_type, price, status, image, is_embroidery, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $itemStmt = $conn->prepare($itemSql);
            if (!$itemStmt) {
                $debugLog("Item statement prepare failed", ['error' => $conn->error]);
                throw new RuntimeException('Failed to prepare item statement', 500);
            }

            $itemName = $item['name'] ?? '';
            $itemDescription = $item['description'] ?? '';
            $itemType = $item['type'] ?? '';
            $itemPrice = $item['price'] ?? 0;
            $itemStatus = 'ordered';
            $isEmbroidery = !empty($item['is_embroidery']) ? 1 : 0; // <-- NEW

            $itemStmt->bind_param('isssdssi', 
                $orderId,
                $itemName,
                $itemDescription,
                $itemType,
                $itemPrice,
                $itemStatus,
                $profileImagePath,
                $isEmbroidery // <-- NEW
            );
            
            if (!$itemStmt->execute()) {
                $debugLog("Item insert failed", ['error' => $itemStmt->error]);
                throw new RuntimeException('Failed to save order item: ' . $itemStmt->error, 500);
            }
            
            $itemId = $itemStmt->insert_id;
            $itemStmt->close();
            $debugLog("Item saved", ['item_id' => $itemId]);

            // Process measurements if any
            if (!empty($item['measurements'])) {
    $debugLog("Processing measurements for item", ['item_id' => $itemId]);
    
    $measurements = $item['measurements'];
    $finalMeasurements = [];

    foreach ($measurements as $key => $value) {
        if (preg_match('/^custom_(\d+)_name$/', $key, $m)) {
            $id = $m[1];
            $customName = $value;
            $customValueKey = "custom_{$id}_value";
            if (isset($measurements[$customValueKey])) {
                $finalMeasurements[$customName] = $measurements[$customValueKey];
            }
        } elseif (!preg_match('/^custom_\d+_(name|value)$/', $key)) {
            $finalMeasurements[$key] = $value;
        }
    }

    if (!empty($finalMeasurements)) {
        $measurementSql = "INSERT INTO measurements (
            item_id, measurement_name, measurement_value, created_at
        ) VALUES (?, ?, ?, NOW())";
        
        $measurementStmt = $conn->prepare($measurementSql);
        if (!$measurementStmt) {
            $debugLog("Measurement statement prepare failed", ['error' => $conn->error]);
            throw new RuntimeException('Failed to prepare measurement statement', 500);
        }

        foreach ($finalMeasurements as $name => $value) {
            if (!empty($value)) {
                $originalName = str_replace('_', ' ', $name);
                $measurementStmt->bind_param('iss', $itemId, $originalName, $value);
                if (!$measurementStmt->execute()) {
                    $debugLog("Measurement insert failed", ['error' => $measurementStmt->error]);
                    throw new RuntimeException('Failed to save measurement: ' . $measurementStmt->error, 500);
                }
                $debugLog("Measurement saved", [
                    'item_id' => $itemId,
                    'name' => $originalName,
                    'value' => $value
                ]);
            }
        }
        $measurementStmt->close();
    }
}

            // Process description drawings if any
            if (!empty($item['drawings'])) {
                $debugLog("Processing drawings for item", ['item_id' => $itemId]);
                if (is_string($item['drawings'])) {
                    $drawings = json_decode($item['drawings'], true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($drawings)) {
                        $drawings = [];
                    }
                } elseif (is_array($item['drawings'])) {
                    $drawings = $item['drawings'];
                } else {
                    $drawings = [];
                }

                if (!empty($drawings)) {
                    $drawingSql = "INSERT INTO description_items (
                        item_id, description_name, description_image, created_at
                    ) VALUES (?, ?, ?, NOW())";
                    
                    $drawingStmt = $conn->prepare($drawingSql);
                    if (!$drawingStmt) {
                        $debugLog("Drawing statement prepare failed", ['error' => $conn->error]);
                        throw new RuntimeException('Failed to prepare drawing statement', 500);
                    }

                    foreach ($drawings as $drawing) {
                        if (!empty($drawing['name']) && !empty($drawing['image'])) {
                            $drawingFileName = 'drawing_' . uniqid() . '.png';
                            $drawingPath = $uploadDir . $drawingFileName;
                            
                            $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $drawing['image']));
                            if (file_put_contents($drawingPath, $imageData)) {
                                $drawingStmt->bind_param('iss', 
                                    $itemId,
                                    $drawing['name'],
                                    $drawingPath
                                );
                                
                                if (!$drawingStmt->execute()) {
                                    $debugLog("Drawing insert failed", ['error' => $drawingStmt->error]);
                                    throw new RuntimeException('Failed to save drawing: ' . $drawingStmt->error, 500);
                                }
                                $debugLog("Drawing saved", [
                                    'item_id' => $itemId,
                                    'name' => $drawing['name'],
                                    'path' => $drawingPath
                                ]);
                            } else {
                                $debugLog("Drawing file save failed", ['error' => error_get_last()]);
                                throw new Exception('Failed to save drawing file.');
                            }
                        }
                    }
                    $drawingStmt->close();
                }
            }

            // Process reference photos
            if (!empty($_FILES['particulars']['name'][$index]['photos'])) {
                $debugLog("Processing photos for item", ['item_id' => $itemId]);
                $photoSql = "INSERT INTO photos (item_id, photo_path, upload_date) VALUES (?, ?, NOW())";
                $photoStmt = $conn->prepare($photoSql);
                if (!$photoStmt) {
                    $debugLog("Photo statement prepare failed", ['error' => $conn->error]);
                    throw new RuntimeException('Failed to prepare photo statement', 500);
                }

                $fileCount = count($_FILES['particulars']['name'][$index]['photos']);
                $debugLog("Found photos to process", ['count' => $fileCount]);
                
                for ($i = 0; $i < $fileCount; $i++) {
                    if (!empty($_FILES['particulars']['name'][$index]['photos'][$i])) {
                        $fileInfo = pathinfo($_FILES['particulars']['name'][$index]['photos'][$i]);
                        $ext = strtolower($fileInfo['extension'] ?? 'jpg');
                        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (!in_array($ext, $allowedExtensions)) {
                            $debugLog("Skipping invalid photo file", [
                                'filename' => $_FILES['particulars']['name'][$index]['photos'][$i],
                                'extension' => $ext
                            ]);
                            continue;
                        }

                        $photoPath = $uploadDir . 'ref_' . uniqid() . '.' . $ext;
                        
if (move_uploaded_file(
        $_FILES['particulars']['tmp_name'][$index]['photos'][$i],
        $photoPath
    )) {
    $photoStmt->bind_param('is', $itemId, $photoPath);
    if (!$photoStmt->execute()) {
        $debugLog("Photo insert failed", ['error' => $photoStmt->error]);
        throw new RuntimeException('Failed to save photo: ' . $photoStmt->error, 500);
    }
    $debugLog("Photo uploaded", [
        'item_id' => $itemId,
        'path' => $photoPath
    ]);
} else {
    $debugLog("Photo upload failed", ['error' => error_get_last()]);
}
                    }
                }
                $photoStmt->close();
            }
        }

        // Commit transaction
        $debugLog("Committing transaction");
        if (!$conn->commit()) {
            throw new RuntimeException("Commit failed: " . $conn->error);
        }
        $debugLog("Transaction committed successfully");

        $response = [
            'success' => true,
            'message' => 'Order saved successfully',
            'order_id' => $orderId,
            'order_number' => $orderNumber
        ];
        $debugLog("Order processing complete", $response);

    } catch (Exception $e) {
        $debugLog("Transaction error", [
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'trace' => $e->getTraceAsString()
        ]);
        
        if ($conn->in_transaction) {
            $debugLog("Rolling back transaction");
            $conn->rollback();
        }
        throw $e;
    } finally {
        $conn->autocommit(true);
        $debugLog("Transaction autocommit reset");
    }

} catch (InvalidArgumentException $e) {
    http_response_code(400);
    $response['message'] = $e->getMessage();
    $debugLog("Validation error", ['message' => $e->getMessage()]);

} catch (RuntimeException $e) {
    http_response_code($e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500);
    $response['message'] = $e->getMessage();
    $debugLog("Runtime error", [
        'message' => $e->getMessage(),
        'code' => $e->getCode()
    ]);

} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = 'A system error occurred';
    $debugLog("System error", [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
        $debugLog("Database connection closed");
    }
}

$debugLog("Sending response", $response);
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$debugLog("Request completed");
exit;

/**
 * Compress and resize an uploaded image file.
 * @param string $sourcePath Path to uploaded file (tmp_name)
 * @param string $destPath Path to save compressed image
 * @param int $maxWidth Max width in px
 * @param int $maxHeight Max height in px
 * @param int $quality JPEG quality (0-100)
 * @return bool
 */
function compressAndResizeImage($sourcePath, $destPath, $maxWidth = 1200, $maxHeight = 1200, $quality = 75) {
    $info = getimagesize($sourcePath);
    if ($info === false) return false;

    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $image = imagecreatefrompng($sourcePath);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($sourcePath);
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($sourcePath);
            break;
        default:
            return false; // unsupported
    }

    $width = imagesx($image);
    $height = imagesy($image);

    // Calculate new size
    $scale = min($maxWidth / $width, $maxHeight / $height, 1);
    $newWidth = (int)($width * $scale);
    $newHeight = (int)($height * $scale);

    $newImage = imagecreatetruecolor($newWidth, $newHeight);

    // Preserve transparency for PNG/GIF
    if ($mime === 'image/png' || $mime === 'image/gif') {
        imagecolortransparent($newImage, imagecolorallocatealpha($newImage, 0, 0, 0, 127));
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
    }

    imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    // Save compressed image
    $result = false;
    if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
        $result = imagejpeg($newImage, $destPath, $quality);
    } elseif ($mime === 'image/png') {
        $result = imagepng($newImage, $destPath, 6); // 0-9
    } elseif ($mime === 'image/gif') {
        $result = imagegif($newImage, $destPath);
    } elseif ($mime === 'image/webp') {
        $result = imagewebp($newImage, $destPath, $quality);
    }

    imagedestroy($image);
    imagedestroy($newImage);

    return $result;
}