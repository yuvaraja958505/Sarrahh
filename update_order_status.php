<?php
header('Content-Type: application/json');
include 'includes/db.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
define('DEBUG_MODE', true); // Added DEBUG_MODE constant

// Set headers
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Register shutdown handler to catch fatal errors and output JSON
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        $response = [
            'success' => false,
            'message' => 'A fatal error occurred.',
            'error' => DEBUG_MODE ? $error['message'] . ' in ' . $error['file'] . ' on line ' . $error['line'] : null
        ];
        // Prevent duplicate output
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode($response);
        // Optionally log the fatal error
        if (function_exists('logStatusUpdate')) {
            logStatusUpdate("Fatal error: " . $error['message'] . ' in ' . $error['file'] . ' on line ' . $error['line'], "ERROR");
        }
    }
});

// Enhanced logging function
function logStatusUpdate($message, $level = 'INFO') {
    $logFile = __DIR__ . '/logs/status_updates.log';
    if (!file_exists(dirname($logFile))) {
        mkdir(dirname($logFile), 0777, true);
    }
    
    $logMessage = sprintf(
        "[%s] %s - %s\n",
        date('Y-m-d H:i:s'),
        str_pad($level, 7), // Pad level to 7 characters for alignment
        $message
    );
    
    error_log($logMessage, 3, $logFile);
    
    // Also log to console if in debug mode
    if (DEBUG_MODE) {
        error_log($logMessage);
    }
}

// Log script start
logStatusUpdate("Script started", "DEBUG");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    logStatusUpdate("Handling OPTIONS preflight request", "DEBUG");
    exit(0);
}

// Main request handling
try {
    logStatusUpdate("Incoming request method: " . $_SERVER['REQUEST_METHOD'], "DEBUG");
    
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'POST':
            logStatusUpdate("Handling POST request", "DEBUG");
            handleStatusUpdate();
            break;
        case 'GET':
            logStatusUpdate("Handling GET request", "DEBUG");
            handleStatusFetch();
            break;
        default:
            throw new Exception("Invalid request method", 405);
    }
} catch (Exception $e) {
    $errorCode = $e->getCode() ?: 500;
    http_response_code($errorCode);
    $response = [
        'success' => false,
        'message' => $e->getMessage(),
        'error' => DEBUG_MODE ? $e->getTraceAsString() : null
    ];
    echo json_encode($response);
    
    logStatusUpdate(sprintf(
        "Error [%d]: %s\n%s", 
        $errorCode, 
        $e->getMessage(),
        DEBUG_MODE ? $e->getTraceAsString() : ''
    ), "ERROR");
}

function handleStatusUpdate() {
    global $conn;
    logStatusUpdate("Entering handleStatusUpdate()", "DEBUG");
    
    // Get input data
    $input = getInputData();
    logStatusUpdate("Received input data: " . json_encode($input), "DEBUG");
    
    // Validate input
    $item_id = validateItemId($input['item_id'] ?? null);
    $status = validateStatus($input['status'] ?? null);
    logStatusUpdate("Validated item_id: $item_id and status: $status", "DEBUG");

    // Check if status is changing
    $current_status = getCurrentItemStatus($item_id);
    logStatusUpdate("Current status for item $item_id: $current_status", "DEBUG");
    
    if ($current_status === $status) {
        logStatusUpdate("Status unchanged for item $item_id (already $status)", "WARNING");
        throw new Exception("Status is already '$status'", 400);
    }
    
    // Update status
    updateStatusInDatabase($item_id, $status);
    logStatusUpdate("Database update successful for item $item_id", "INFO");
    
    // Get updated item data
    $updated_item = getItemData($item_id);
    logStatusUpdate("Retrieved updated item data", "DEBUG");
    
    // Log successful update
    logStatusUpdate("Status updated for item $item_id from $current_status to $status", "INFO");
    
    // Return response
    $response = [
        'success' => true,
        'message' => 'Status updated successfully',
        'data' => $updated_item,
        'previous_status' => $current_status,
        'new_status' => $status
    ];
    logStatusUpdate("Returning response: " . json_encode($response), "DEBUG");
    
    echo json_encode($response);
}

function handleStatusFetch() {
    global $conn;
    logStatusUpdate("Entering handleStatusFetch()", "DEBUG");
    
    if (isset($_GET['item_id'])) {
        // Get single item
        logStatusUpdate("Fetching single item", "DEBUG");
        $item_id = validateItemId($_GET['item_id']);
        logStatusUpdate("Validated item_id: $item_id", "DEBUG");
        
        $item = getItemData($item_id);
        logStatusUpdate("Retrieved item data: " . json_encode($item), "DEBUG");
        
        if (!$item) {
            logStatusUpdate("Item $item_id not found", "WARNING");
            throw new Exception("Item not found", 404);
        }
        
        $response = [
            'success' => true,
            'data' => $item
        ];
        logStatusUpdate("Returning single item response", "DEBUG");
        echo json_encode($response);
    } else {
        // Get all items with counts
        logStatusUpdate("Fetching all items", "DEBUG");
        $status_filter = isset($_GET['status']) ? validateStatus($_GET['status']) : null;
        logStatusUpdate("Status filter: " . ($status_filter ?? 'none'), "DEBUG");
        
        $items = getAllItems($status_filter);
        logStatusUpdate("Retrieved " . count($items) . " items", "DEBUG");
        
        $counts = getStatusCounts();
        logStatusUpdate("Retrieved status counts: " . json_encode($counts), "DEBUG");
        
        $response = [
            'success' => true,
            'data' => $items,
            'counts' => $counts,
            'total' => array_sum($counts)
        ];
        logStatusUpdate("Returning all items response", "DEBUG");
        echo json_encode($response);
    }
}

// Helper functions with logging

function getInputData() {
    logStatusUpdate("Entering getInputData()", "DEBUG");
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    logStatusUpdate("Content-Type: $contentType", "DEBUG");
    
    if (strpos($contentType, 'application/json') !== false) {
        logStatusUpdate("Processing JSON input", "DEBUG");
        $input = json_decode(file_get_contents('php://input'), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            logStatusUpdate("JSON decode error: " . json_last_error_msg(), "ERROR");
            throw new Exception("Invalid JSON input", 400);
        }
        logStatusUpdate("Decoded JSON input successfully", "DEBUG");
        return $input;
    }
    
    logStatusUpdate("Processing form input", "DEBUG");
    return $_POST;
}

function validateItemId($item_id) {
    logStatusUpdate("Validating item_id: " . var_export($item_id, true), "DEBUG");
    
    if (!is_numeric($item_id)) {
        logStatusUpdate("Invalid item_id (not numeric): $item_id", "ERROR");
        throw new Exception("Item ID must be a number", 400);
    }
    
    $item_id = (int)$item_id;
    if ($item_id <= 0) {
        logStatusUpdate("Invalid item_id (not positive): $item_id", "ERROR");
        throw new Exception("Item ID must be positive", 400);
    }
    
    logStatusUpdate("Validated item_id: $item_id", "DEBUG");
    return $item_id;
}

function validateStatus($status) {
    logStatusUpdate("Validating status: " . var_export($status, true), "DEBUG");
    
    if ($status === null) {
        logStatusUpdate("Status is null", "ERROR");
        throw new Exception("Status is required", 400);
    }
    
    $status = strtolower(trim($status));
    $valid_statuses = [
        'pending', 
        'ordered', 
        'embroidery', 
        'cutting',
        'stitching', 
        'completed'
    ];
    
    if (!in_array($status, $valid_statuses)) {
        logStatusUpdate("Invalid status provided: $status", "ERROR");
        throw new Exception("Invalid status. Valid values are: " . implode(', ', $valid_statuses), 400);
    }
    
    logStatusUpdate("Validated status: $status", "DEBUG");
    return $status;
}

function getCurrentItemStatus($item_id) {
    global $conn;
    logStatusUpdate("Getting current status for item $item_id", "DEBUG");
    
    $stmt = $conn->prepare("SELECT status FROM order_items WHERE item_id = ?");
    if (!$stmt) {
        $error = $conn->error;
        logStatusUpdate("Database prepare error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    $stmt->bind_param("i", $item_id);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        logStatusUpdate("Database execute error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        logStatusUpdate("Item $item_id not found in database", "ERROR");
        throw new Exception("Item not found", 404);
    }
    
    $status = $result->fetch_assoc()['status'];
    logStatusUpdate("Current status for item $item_id is $status", "DEBUG");
    return $status;
}

function updateStatusInDatabase($item_id, $status) {
    global $conn;
    logStatusUpdate("Starting database update for item $item_id to status $status", "DEBUG");
    
    $conn->begin_transaction();
    logStatusUpdate("Database transaction started", "DEBUG");
    
    try {
        $stmt = $conn->prepare("UPDATE order_items SET status = ?, updated_at = NOW() WHERE item_id = ?");
        if (!$stmt) {
            $error = $conn->error;
            logStatusUpdate("Database prepare error: $error", "ERROR");
            throw new Exception("Database error", 500);
        }
        
        $stmt->bind_param("si", $status, $item_id);
        logStatusUpdate("Parameters bound for update statement", "DEBUG");
        
        if (!$stmt->execute()) {
            $error = $stmt->error;
            logStatusUpdate("Database execute error: $error", "ERROR");
            throw new Exception("Failed to update status", 500);
        }
        
        $affectedRows = $stmt->affected_rows;
        logStatusUpdate("Update executed, affected rows: $affectedRows", "DEBUG");
        
        if ($affectedRows === 0) {
            logStatusUpdate("No rows affected by update - item may not exist", "WARNING");
            throw new Exception("No changes made - item may not exist", 400);
        }
        
        // Also update parent order status
        $stmt_order = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE order_id = (SELECT order_id FROM order_items WHERE item_id = ? LIMIT 1)");
        $stmt_order->bind_param("si", $status, $item_id);
        if (!$stmt_order->execute()) {
            logStatusUpdate("Failed to update parent order status: " . $stmt_order->error, "ERROR");
        }
        $stmt_order->close();
        
        $conn->commit();
        logStatusUpdate("Database transaction committed", "DEBUG");
    } catch (Exception $e) {
        $conn->rollback();
        logStatusUpdate("Database transaction rolled back due to error: " . $e->getMessage(), "ERROR");
        throw $e;
    } finally {
        if (isset($stmt)) {
            $stmt->close();
            logStatusUpdate("Database statement closed", "DEBUG");
        }
    }
}

function getItemData($item_id) {
    global $conn;
    logStatusUpdate("Getting full data for item $item_id", "DEBUG");
    
    $stmt = $conn->prepare("SELECT * FROM order_items WHERE item_id = ?");
    if (!$stmt) {
        $error = $conn->error;
        logStatusUpdate("Database prepare error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    $stmt->bind_param("i", $item_id);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        logStatusUpdate("Database execute error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    if ($item) {
        logStatusUpdate("Retrieved item data for $item_id", "DEBUG");
    } else {
        logStatusUpdate("No data found for item $item_id", "DEBUG");
    }
    
    return $item;
}

function getAllItems($status_filter = null) {
    global $conn;
    logStatusUpdate("Getting all items" . ($status_filter ? " with filter: $status_filter" : ""), "DEBUG");
    
    if ($status_filter) {
        $stmt = $conn->prepare("SELECT * FROM order_items WHERE status = ? ORDER BY updated_at DESC");
        if (!$stmt) {
            $error = $conn->error;
            logStatusUpdate("Database prepare error: $error", "ERROR");
            throw new Exception("Database error", 500);
        }
        $stmt->bind_param("s", $status_filter);
    } else {
        $stmt = $conn->prepare("SELECT * FROM order_items ORDER BY updated_at DESC");
        if (!$stmt) {
            $error = $conn->error;
            logStatusUpdate("Database prepare error: $error", "ERROR");
            throw new Exception("Database error", 500);
        }
    }
    
    if (!$stmt->execute()) {
        $error = $stmt->error;
        logStatusUpdate("Database execute error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    $result = $stmt->get_result();
    $items = [];
    
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    logStatusUpdate("Retrieved " . count($items) . " items from database", "DEBUG");
    return $items;
}

function getStatusCounts() {
    global $conn;
    logStatusUpdate("Getting status counts", "DEBUG");
    
    $stmt = $conn->prepare("
        SELECT 
            SUM(status = 'pending') as pending,
            SUM(status = 'ordered') as ordered,
            SUM(status = 'embroidery') as embroidery,
            SUM(status = 'cutting') as cutting,
            SUM(status = 'stitching') as stitching,
            SUM(status = 'completed') as completed
        FROM order_items
    ");
    
    if (!$stmt) {
        $error = $conn->error;
        logStatusUpdate("Database prepare error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    if (!$stmt->execute()) {
        $error = $stmt->error;
        logStatusUpdate("Database execute error: $error", "ERROR");
        throw new Exception("Database error", 500);
    }
    
    $result = $stmt->get_result();
    $counts = $result->fetch_assoc();
    
    logStatusUpdate("Retrieved status counts: " . json_encode($counts), "DEBUG");
    return array_map('intval', $counts);
}

// Close connection
if ($conn) {
    $conn->close();
    logStatusUpdate("Database connection closed", "DEBUG");
}

logStatusUpdate("Script execution completed", "DEBUG");
?>