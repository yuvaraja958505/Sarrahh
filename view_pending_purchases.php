<?php
// Handle order updates via AJAX first, before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    // Include DB connection here since we haven't included header.php yet
    include 'includes/db.php';
    
    header('Content-Type: application/json');
    $response = ['success' => false, 'redirect' => true];
    
    // Check permissions
    $is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
    $user_id = $_SESSION['id'] ?? 0;
    
    $order_id = intval($_POST['order_id']);
    
    // If not admin, verify ownership or assignment if necessary
    if (!$is_admin && isset($_POST['assigned_master'])) {
        $response['message'] = 'Permission denied to reassign orders.';
        echo json_encode($response);
        exit();
    }
    
    if (isset($_POST['assigned_master'])) {
        $assigned_master = !empty($_POST['assigned_master']) ? intval($_POST['assigned_master']) : null;
        $stmt = $conn->prepare("UPDATE orders SET assigned_master = ? WHERE order_id = ?");
        $stmt->bind_param("ii", $assigned_master, $order_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['assigned_master'] = $assigned_master;
            // Get master name if needed
            if ($assigned_master) {
                $name_stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
                $name_stmt->bind_param("i", $assigned_master);
                $name_stmt->execute();
                $name_stmt->bind_result($master_name);
                $name_stmt->fetch();
                $response['assigned_master_name'] = $master_name;
                $name_stmt->close();
            }
        }
        $stmt->close();
    }
    
    if (isset($_POST['status'])) {
        $status = trim($_POST['status']);
        
        // Start transaction to ensure both updates succeed
        $conn->begin_transaction();
        
        try {
            // Update order status
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
            $stmt->bind_param("si", $status, $order_id);
            if (!$stmt->execute()) {
                throw new Exception("Error updating order status: " . $stmt->error);
            }
            $stmt->close();
            
            // Propagate status to all items in this order
            $stmt_items = $conn->prepare("UPDATE order_items SET status = ? WHERE order_id = ?");
            $stmt_items->bind_param("si", $status, $order_id);
            if (!$stmt_items->execute()) {
                throw new Exception("Error updating item status: " . $stmt_items->error);
            }
            $stmt_items->close();
            
            $conn->commit();
            $response['success'] = true;
            $response['status'] = $status;
            $response['status_text'] = ucwords(str_replace('_', ' ', $status));
        } catch (Exception $e) {
            $conn->rollback();
            $response['success'] = false;
            $response['message'] = $e->getMessage();
        }
    }
    
    // For AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode($response);
        exit();
    }
    
    // For non-AJAX requests, redirect back to the same page
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Handle order deletion via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check permissions - Only admins can delete orders
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Permission denied. Only admins can delete orders.']);
        exit();
    }

    // Include DB connection here since we haven't included header.php yet
    include 'includes/db.php';
    
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    $order_id = intval($_POST['order_id']);
    
    // First, check if the order exists
    $check_stmt = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ?");
    $check_stmt->bind_param("i", $order_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete related records first (due to foreign key constraints)
            // Delete measurements
            $conn->query("DELETE FROM measurements WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $order_id)");
            
            // Delete photos
            $photo_query = $conn->query("SELECT photo_path FROM photos WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $order_id)");
            while ($photo = $photo_query->fetch_assoc()) {
                if (file_exists($photo['photo_path'])) {
                    unlink($photo['photo_path']);
                }
            }
            $conn->query("DELETE FROM photos WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $order_id)");
            
            // Delete order items
            $conn->query("DELETE FROM order_items WHERE order_id = $order_id");
            
            // Finally delete the order
            $delete_stmt = $conn->prepare("DELETE FROM orders WHERE order_id = ?");
            $delete_stmt->bind_param("i", $order_id);
            
            if ($delete_stmt->execute()) {
                $conn->commit();
                $response['success'] = true;
                $response['message'] = 'Order deleted successfully';
            } else {
                throw new Exception("Failed to delete order");
            }
            $delete_stmt->close();
            
        } catch (Exception $e) {
            $conn->rollback();
            $response['message'] = 'Error deleting order: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Order not found';
    }
    $check_stmt->close();
    
    echo json_encode($response);
    exit();
}

// Now include other files and proceed with normal page rendering
include 'includes/db.php';
include 'includes/header.php';

// Fetch all stores for dropdown
$stores = [];
$store_query = $conn->query("SELECT store_id, store_name FROM stores ORDER BY store_name");
while ($row = $store_query->fetch_assoc()) {
    $stores[$row['store_id']] = $row['store_name'];
}

// If store_id is not set or empty, show store selection cards and exit
// CHANGE: Only show store selection if ALL filter fields are empty (no search/filter)
$hasAnyFilter = false;
foreach (['order_number','status','customer_name','mobile','assigned_master','order_date_from','order_date_to','delivery_date_from','delivery_date_to','delivery_date_customer_from','delivery_date_customer_to','delivery_date_inhouse_from','delivery_date_inhouse_to'] as $filterField) {
    if (!empty($_GET[$filterField])) {
        $hasAnyFilter = true;
        break;
    }
}
if ((!isset($_GET['store_id']) || trim($_GET['store_id']) === '') && !$hasAnyFilter): ?>
    <style>
        :root {
            --primary: #a259e6;
            --primary-hover: #ff5ec3;
            --dark: #2c3e50;
            --white: #ffffff;
            --gray: #7f8c8d;
        }
        .store-select-container {
            max-width: 900px;
            margin: 5vh auto 0 auto;
            padding: 0 10px;
        }
        .store-select-title {
            font-size: 2rem;
            color: var(--dark);
            font-weight: 700;
            text-align: center;
            margin-bottom: 0.5rem;
        }
        .store-select-subtitle {
            font-size: 1.1rem;
            color: var(--gray);
            margin-bottom: 2.5rem;
            text-align: center;
            font-weight: 400;
        }
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }
        .card {
            background-color: var(--white);
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary);
            text-decoration: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            border: 1px solid #eaeaea;
        }
        .card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 100%);
            z-index: -1;
        }
        .card:hover, .card:focus {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            background: linear-gradient(90deg, var(--primary-hover) 0%, var(--primary) 100%);
            color: var(--white);
        }
        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            color: inherit;
        }
        .card:hover .card-icon, .card:focus .card-icon {
            transform: scale(1.1);
            color: inherit;
        }
        .card-desc {
            font-size: 1rem;
            color: var(--gray);
            font-weight: 400;
            margin-top: 0.5rem;
        }
        @media (max-width: 768px) {
            .store-select-title {
                font-size: 1.5rem;
            }
            .card {
                padding: 30px 15px;
                font-size: 1.1rem;
            }
            .card-icon {
                font-size: 2rem;
            }
        }
        @media (max-width: 480px) {
            .card-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <div class="store-select-container">
        <div class="store-select-title"><i class="fas fa-store-alt me-2"></i>Select Store</div>
        <div class="store-select-subtitle">Please choose a store to view orders</div>
        <div class="card-container">
            <!-- All Stores Card -->
            <a href="?store_id=all" class="card text-decoration-none" tabindex="0">
                <i class="fas fa-th-large card-icon"></i>
                <span>All Stores</span>
                <div class="card-desc">View orders from all stores</div>
            </a>
            <!-- Individual Store Cards -->
            <?php foreach ($stores as $id => $name): ?>
                <a href="?store_id=<?= $id ?>" class="card text-decoration-none" tabindex="0">
                    <i class="fas fa-store card-icon"></i>
                    <span><?= htmlspecialchars($name) ?></span>
                    <div class="card-desc">View orders for this store</div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    </body>
    </html>
    <?php
    $conn->close();
    exit;
endif;

// Pagination settings
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Filters from GET
$order_number = isset($_GET['order_number']) ? trim($_GET['order_number']) : '';
$store_id = isset($_GET['store_id']) ? trim($_GET['store_id']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$customer_name = isset($_GET['customer_name']) ? trim($_GET['customer_name']) : '';
$mobile = isset($_GET['mobile']) ? trim($_GET['mobile']) : '';
$assigned_master = isset($_GET['assigned_master']) ? trim($_GET['assigned_master']) : '';
$order_date_from = isset($_GET['order_date_from']) ? trim($_GET['order_date_from']) : '';
$order_date_to = isset($_GET['order_date_to']) ? trim($_GET['order_date_to']) : '';
$delivery_date_from = isset($_GET['delivery_date_from']) ? trim($_GET['delivery_date_from']) : '';
$delivery_date_to = isset($_GET['delivery_date_to']) ? trim($_GET['delivery_date_to']) : '';
$delivery_date_customer_from = $_GET['delivery_date_customer_from'] ?? '';
$delivery_date_customer_to = $_GET['delivery_date_customer_to'] ?? '';
$delivery_date_inhouse_from = $_GET['delivery_date_inhouse_from'] ?? '';
$delivery_date_inhouse_to = $_GET['delivery_date_inhouse_to'] ?? '';

// Build WHERE clauses
$where = [];
$params = [];
$types = '';

// Role-based filtering: Masters only see their assigned orders
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$user_id = $_SESSION['id'] ?? 0;

if (!$is_admin) {
    $where[] = "o.assigned_master = ?";
    $params[] = $user_id;
    $types .= 'i';
}

if ($order_number !== '') {
    $where[] = "o.order_number LIKE ?";
    $params[] = "%$order_number%";
    $types .= 's';
}

if ($store_id !== '' && $store_id !== 'all') {
    $where[] = "o.store_id = ?";
    $params[] = $store_id;
    $types .= 'i';
}

if ($status !== '') {
    $where[] = "o.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($customer_name !== '') {
    $where[] = "c.customer_name LIKE ?";
    $params[] = "%$customer_name%";
    $types .= 's';
}

if ($mobile !== '') {
    $where[] = "c.mobile LIKE ?";
    $params[] = "%$mobile%";
    $types .= 's';
}

if ($assigned_master !== '') {
    $where[] = "u2.name LIKE ?";
    $params[] = "%$assigned_master%";
    $types .= 's';
}

if ($order_date_from !== '') {
    $where[] = "o.order_date >= ?";
    $params[] = $order_date_from;
    $types .= 's';
}

if ($order_date_to !== '') {
    $where[] = "o.order_date <= ?";
    $params[] = $order_date_to;
    $types .= 's';
}

if ($delivery_date_from !== '') {
    $where[] = "o.delivery_date >= ?";
    $params[] = $delivery_date_from;
    $types .= 's';
}

if ($delivery_date_to !== '') {
    $where[] = "o.delivery_date <= ?";
    $params[] = $delivery_date_to;
    $types .= 's';
}

if ($delivery_date_customer_from !== '') {
    $where[] = "o.delivery_date_customer >= ?";
    $params[] = $delivery_date_customer_from;
    $types .= 's';
}

if ($delivery_date_customer_to !== '') {
    $where[] = "o.delivery_date_customer <= ?";
    $params[] = $delivery_date_customer_to;
    $types .= 's';
}

if ($delivery_date_inhouse_from !== '') {
    $where[] = "o.delivery_date_inhouse >= ?";
    $params[] = $delivery_date_inhouse_from;
    $types .= 's';
}

if ($delivery_date_inhouse_to !== '') {
    $where[] = "o.delivery_date_inhouse <= ?";
    $params[] = $delivery_date_inhouse_to;
    $types .= 's';
}

$where[] = "status != 'delivered'";

$where_sql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

// Count total records
$count_sql = "SELECT COUNT(*) FROM orders o 
              LEFT JOIN customers c ON o.customer_id = c.customer_id
              LEFT JOIN users u2 ON o.assigned_master = u2.id
              $where_sql";
$stmt = $conn->prepare($count_sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_records);
$stmt->fetch();
$stmt->close();

$total_pages = ceil($total_records / $limit);

// Fetch data with grouping by date - today's orders first, then grouped by date
$sql = "
SELECT 
    o.order_id, 
    o.order_number, 
    s.store_name, 
    c.customer_name, 
    c.mobile,
    c.address,
    o.assigned_master,
    u2.name AS assigned_master_name, 
    o.order_date, 
    o.delivery_date_customer, 
    o.delivery_date_inhouse, 
    o.status, 
    o.notes,
    DATE(o.delivery_date_inhouse) as group_date,
    CASE 
        WHEN DATE(o.delivery_date_inhouse) = CURDATE() THEN 0 
        WHEN DATE(o.delivery_date_inhouse) < CURDATE() THEN 2 
        ELSE 1 
    END as date_priority
FROM orders o
LEFT JOIN customers c ON o.customer_id = c.customer_id
LEFT JOIN stores s ON o.store_id = s.store_id
LEFT JOIN users u2 ON o.assigned_master = u2.id
$where_sql
ORDER BY 
    date_priority ASC,
    CASE 
        WHEN date_priority = 0 THEN o.delivery_date_inhouse 
        WHEN date_priority = 1 THEN o.delivery_date_inhouse 
        ELSE NULL 
    END ASC,
    group_date DESC,
    o.created_at DESC
LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
if ($types === '') {
    $stmt->bind_param('ii', $limit, $offset);
} else {
    $types_with_pagination = $types . 'ii';
    $params_with_pagination = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($types_with_pagination, ...$params_with_pagination);
}
$stmt->execute();
$result = $stmt->get_result();

// Group orders by date
$grouped_orders = [];
$date_groups = [];

while ($row = $result->fetch_assoc()) {
    $group_date = $row['group_date'];
    $date_priority = $row['date_priority'];
    
    // Create date group label
    if ($date_priority == 0) {
        $group_label = "Today (" . date('M j, Y', strtotime($group_date)) . ")";
        $group_sort = "0_" . $group_date; // Today comes first
    } elseif ($date_priority == 1) {
        $group_label = date('M j, Y', strtotime($group_date));
        $group_sort = "1_" . $group_date; // Future dates
    } else {
        $group_label = date('M j, Y', strtotime($group_date));
        $group_sort = "2_" . $group_date; // Past dates
    }
    
    if (!isset($grouped_orders[$group_sort])) {
        $grouped_orders[$group_sort] = [
            'label' => $group_label,
            'date' => $group_date,
            'priority' => $date_priority,
            'orders' => []
        ];
    }
    
    $grouped_orders[$group_sort]['orders'][] = $row;
}

// Sort the groups: Today first, then future dates ascending, then past dates descending
ksort($grouped_orders);

// Get all active masters for dropdown
$masters_query = $conn->query("SELECT id, name FROM users WHERE role = 'user' AND is_active = 1 ORDER BY name");
$masters = [];
while ($master = $masters_query->fetch_assoc()) {
    $masters[$master['id']] = $master['name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Orders Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
:root {
    --primary-color: #4361ee;
    --secondary-color: #3f37c9;
    --light-color: #f8f9fa;
    --dark-color: #212529;
}

html, body {
    height: 100%;
    background-color: #f5f7fb;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.container-fluid {
    padding: 0;
    height: 100vh;
    display: flex;
    flex-direction: column;
}

.main-content {
    flex: 1;
    overflow: auto;
    padding: 1rem;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    height: 100%;
    display: flex;
    flex-direction: column;
}

.card-header {
    background-color: var(--primary-color);
    color: white;
    border-bottom: none;
    padding: 1rem;
}

.card-body {
    flex: 1;
    overflow: auto;
    padding: 1rem;
}

.table-responsive {
    border-radius: 10px;
    overflow: auto;
}

.table {
    margin-bottom: 0;
    min-width: 1000px;
}

.table thead th {
    background-color: #f1f5fd;
    color: var(--dark-color);
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
    border-bottom: none;
    position: sticky;
    top: 0;
    z-index: 10;
}

.table tbody td {
    padding: 0.75rem;
    vertical-align: middle;
    border-top: 1px solid #f1f5fd;
}

.table tbody tr:hover {
    background-color: rgba(67, 97, 238, 0.05);
}

.status-badge {
    padding: 0.35rem 0.65rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
    white-space: nowrap;
}

.status-pending { background-color: #fff3cd; color: #856404; }
.status-cutting { background-color: #e2d9ff; color: #5a32a3; }
.status-stitching { background-color: #ffdce0; color: #a33241; }
.status-in_progress { background-color: #cce5ff; color: #004085; }
.status-completed { background-color: #d4edda; color: #155724; }
.status-delivered { background-color: #d1ecf1; color: #0c5460; }
.status-cancelled { background-color: #f8d7da; color: #721c24; }

.filter-card {
    background-color: white;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
}

.filter-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--dark-color);
    margin-bottom: 0.5rem;
}

.filter-title i {
    margin-right: 0.5rem;
    color: var(--primary-color);
}

.btn-primary {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

.btn-primary:hover {
    background-color: var(--secondary-color);
    border-color: var(--secondary-color);
}

.notes-cell, .address-cell {
    max-width: 150px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.notes-cell:hover, .address-cell:hover {
    white-space: normal;
    overflow: visible;
    position: absolute;
    z-index: 100;
    background: white;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    padding: 0.75rem;
    border-radius: 8px;
    max-width: 300px;
}

.empty-state {
    padding: 2rem 1rem;
    text-align: center;
    color: #6c757d;
}

.empty-state i {
    font-size: 2rem;
    color: #dee2e6;
    margin-bottom: 0.5rem;
}

.empty-state h5 {
    font-weight: 600;
    margin-bottom: 0.5rem;
}

/* Date Group Header */
.date-group-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 0.75rem 1rem;
    margin: 1rem 0 0.5rem 0;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    position: sticky;
    top: 45px;
    z-index: 5;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.date-group-header.today {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
}

.date-group-header.past {
    background: linear-gradient(135deg, #a4b0be 0%, #747d8c 100%);
}

/* Loading spinner */
.loading-indicator {
    display: none;
    margin-left: 5px;
}

.form-submitting .loading-indicator {
    display: inline-block;
}

/* Success/error badges */
.save-badge {
    margin-left: 5px;
    font-size: 0.75rem;
    vertical-align: middle;
}

/* Mobile specific styles */
@media (max-width: 767.98px) {
    .card-header {
        padding: 0.75rem;
    }
    
    .filter-card .col-6, 
    .filter-card .col-12 {
        margin-bottom: 0.5rem;
    }
    
    .table-responsive {
        border: 1px solid #dee2e6;
        border-radius: 8px;
    }
    
    .btn-group-vertical {
        width: 100%;
    }
    
    .date-group-header {
        font-size: 0.9rem;
        padding: 0.6rem 0.8rem;
        top: 40px;
    }
}

/* Tablet specific styles */
@media (min-width: 768px) and (max-width: 991.98px) {
    .filter-card .col-md-4, 
    .filter-card .col-md-3 {
        margin-bottom: 0.75rem;
    }
}

/* Desktop specific styles */
@media (min-width: 992px) {
    .main-content {
        padding: 1.5rem;
    }
    
    .filter-card .col-lg-2, 
    .filter-card .col-lg-3 {
        margin-bottom: 0;
    }
}

/* Action buttons */
.action-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    white-space: nowrap;
}

/* Date formatting */
.date-cell {
    white-space: nowrap;
}

/* Editable select fields */
.editable-select {
    border: 1px solid transparent;
    background: transparent;
    padding: 0.25rem;
    border-radius: 4px;
    cursor: pointer;
    min-width: 120px;
    transition: all 0.2s;
}

.editable-select:focus {
    border-color: #4361ee;
    background: white;
    outline: none;
    cursor: auto;
    box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
}

.editable-select option {
    background: white;
}

.status-badge.editable {
    cursor: pointer;
    display: inline-block;
}
/* Add to your existing styles */
.toast {
    max-width: 350px;
    overflow: hidden;
    font-size: 0.875rem;
    background-clip: padding-box;
    border: 1px solid rgba(0, 0, 0, 0.1);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    backdrop-filter: blur(10px);
    opacity: 1;
    border-radius: 0.25rem;
}

.btn-close {
    padding: 0.5rem 0.5rem;
    margin: -0.5rem -0.5rem -0.5rem auto;
}

/* Status options in dropdown */
.status-pending-option { background-color: #fff3cd; color: #856404; }
.status-cutting-option { background-color: #e2d9ff; color: #5a32a3; }
.status-stitching-option { background-color: #ffdce0; color: #a33241; }
.status-in_progress-option { background-color: #cce5ff; color: #004085; }
.status-completed-option { background-color: #d4edda; color: #155724; }
.status-delivered-option { background-color: #d1ecf1; color: #0c5460; }
.status-cancelled-option { background-color: #f8d7da; color: #721c24; }
    @media screen and (min-width: 768px) and (max-width: 1024px) {
        .container-fluid {
            padding: 0.5rem;
        }
        .card-body {
            padding: 0.5rem;
        }
        .table {
            font-size: 0.75rem;
        }
        .table th, .table td {
            padding: 0.25rem 0.4rem;
            white-space: normal;
        }
        .btn-sm, .btn-group-sm > .btn {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
        }
        .address-cell {
            max-width: 100px;
        }
        .notes-cell {
            max-width: 80px;
        }
        select.form-select-sm {
            padding-left: 0.4rem;
            padding-right: 1.5rem;
        }
    }
</style>
</head>
<body>
<div class="container-fluid">
    <div class="main-content">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-check me-2"></i> Orders Management</h5>
                <div>
                    <a href="add_purchases.php" class="btn btn-light btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> New Order
                    </a>
                </div>
            </div>
            
            <div class="card-body">
                <!-- Filters Section -->
                <div class="filter-card mb-3">
                    <div class="filter-title">
                        <i class="bi bi-funnel"></i> Filter Orders
                    </div>
                    <form method="get" class="row g-2">
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small text-muted">Customer</label>
                            <input type="text" name="customer_name" class="form-control form-control-sm" placeholder="Customer" value="<?=htmlspecialchars($customer_name)?>">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small text-muted">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">All Status</option>
                                <option value="pending" <?=$status == 'pending' ? 'selected' : ''?>>Pending</option>
                                <option value="cutting" <?=$status == 'cutting' ? 'selected' : ''?>>Cutting</option>
                                <option value="cutting" <?=$status == 'cutting' ? 'selected' : ''?>>Cutting</option>
                                <option value="stitching" <?=$status == 'stitching' ? 'selected' : ''?>>Stitching</option>
                                <option value="in_progress" <?=$status == 'in_progress' ? 'selected' : ''?>>In Progress</option>
                                <option value="completed" <?=$status == 'completed' ? 'selected' : ''?>>Completed</option>
                                <option value="delivered" <?=$status == 'delivered' ? 'selected' : ''?>>Delivered</option>
                                <option value="cancelled" <?=$status == 'cancelled' ? 'selected' : ''?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small text-muted">Mobile</label>
                            <input type="text" name="mobile" class="form-control form-control-sm" placeholder="Mobile" value="<?=htmlspecialchars($mobile)?>">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small text-muted">Order Date</label>
                            <input type="date" name="order_date_from" class="form-control form-control-sm" value="<?=htmlspecialchars($order_date_from)?>">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small text-muted">Delivery (Customer) Date</label>
                            <input type="date" name="delivery_date_customer_from" class="form-control form-control-sm" value="<?=htmlspecialchars($_GET['delivery_date_customer_from'] ?? '')?>">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small text-muted">Delivery (Inhouse) Date</label>
                            <input type="date" name="delivery_date_inhouse_from" class="form-control form-control-sm" value="<?=htmlspecialchars($_GET['delivery_date_inhouse_from'] ?? '')?>">
                        </div>
                        <!-- Action Buttons -->
                        <div class="col-6 col-md-4 col-lg-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-filter me-1"></i> Filter
                            </button>
                        </div>
                        <div class="col-6 col-md-4 col-lg-1 d-flex align-items-end">
                            <a href="view_pending_purchases.php?store_id=all" class="btn btn-outline-secondary btn-sm w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Orders Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order </th>
                                <th>Store</th>
                                <th>Customer Details</th>
                                <th>Assigned To</th>
                                <th>Order Date</th>
                                <th>Delivery Date (Inhouse)</th>
                                <th>Delivery Date (Customer)</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($grouped_orders)): ?>
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <h5>No orders found</h5>
                                        <p>Try adjusting your filters or create a new order</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($grouped_orders as $group): ?>
                                <!-- Date Group Header -->
                                <tr class="date-group-row">
                                    <td colspan="9" class="p-0">
                                        <div class="date-group-header <?= $group['priority'] == 0 ? 'today' : ($group['priority'] == 2 ? 'past' : '') ?>">
                                            <i class="bi bi-calendar-event me-2"></i>
                                            <?= $group['label'] ?>
                                            <span class="badge bg-light text-dark ms-2">
                                                <?= count($group['orders']) ?> order<?= count($group['orders']) > 1 ? 's' : '' ?>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                
                                <?php foreach ($group['orders'] as $row): ?>
                                    <?php $statusClass = 'status-' . $row['status']; ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['order_number']) ?></strong></td>
                                        <td><?= htmlspecialchars($row['store_name'] ?? '-') ?></td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="fw-bold"><?= htmlspecialchars($row['customer_name'] ?? '-') ?></span>
                                                <span class="small text-muted"><i class="bi bi-phone me-1"></i><?= htmlspecialchars($row['mobile'] ?? '-') ?></span>
                                                <span class="small text-muted text-wrap" style="max-width: 200px;"><i class="bi bi-geo-alt me-1"></i><?= nl2br(htmlspecialchars($row['address'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($is_admin): ?>
                                            <form method="post" class="d-inline form-assign-master">
                                                <input type="hidden" name="update_order" value="1">
                                                <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                                                <select name="assigned_master" class="editable-select" onchange="this.form.requestSubmit()" title="Master's Initial Only">
                                                    <option value="">-</option>
                                                    <?php foreach ($masters as $id => $name): ?>
                                                        <option value="<?= $id ?>" <?= $id == $row['assigned_master'] ? 'selected' : '' ?> title="<?= htmlspecialchars($name) ?>">
                                                            <?= htmlspecialchars(strtoupper(mb_substr($name, 0, 1))) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <span class="loading-indicator spinner-border spinner-border-sm"></span>
                                            </form>
                                            <?php else: ?>
                                                <span class="small badge bg-info rounded-circle" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;" title="<?= htmlspecialchars($row['assigned_master_name'] ?? 'Unassigned') ?>">
                                                    <?= htmlspecialchars(strtoupper(mb_substr($row['assigned_master_name'] ?? 'U', 0, 1))) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="date-cell"><?= date('M j', strtotime($row['order_date'])) ?></td>
                                        <td class="date-cell"><?= $row['delivery_date_inhouse'] ? date('M j', strtotime($row['delivery_date_inhouse'])) : '-' ?></td>
                                        <td class="date-cell"><?= $row['delivery_date_customer'] ? date('M j', strtotime($row['delivery_date_customer'])) : '-' ?></td>
                                       
                                        <td>
                                            <form method="post" class="d-inline form-status">
                                                <input type="hidden" name="update_order" value="1">
                                                <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                                                <select name="status" class="editable-select status-badge <?= $statusClass ?>" onchange="this.form.requestSubmit()">
                                                    <?php
                                                    $statuses = ['pending', 'cutting', 'stitching', 'in_progress', 'completed', 'delivered', 'cancelled'];
                                                    foreach ($statuses as $st) {
                                                        $selected = ($st === $row['status']) ? 'selected' : '';
                                                        echo "<option value='$st' $selected class='status-$st-option'>".ucwords(str_replace('_',' ',$st))."</option>";
                                                    }
                                                    ?>
                                                </select>
                                                <span class="loading-indicator spinner-border spinner-border-sm"></span>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="view_order.php?id=<?= $row['order_id'] ?>" class="btn btn-sm btn-outline-primary action-btn">
                                                    <i class="bi bi-eye"></i> 
                                                </a>
                                                 <a href="edit_order.php?id=<?= $row['order_id'] ?>" class="btn btn-sm btn-outline-secondary action-btn">
                                                    <i class="bi bi-pencil"></i> 
                                                </a> 
                                                <?php if ($is_admin): ?>
                                                <button class="btn btn-sm btn-outline-danger action-btn delete-order" data-id="<?= $row['order_id'] ?>">
                                                    <i class="bi bi-trash"></i> 
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination and Info -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-3">
                    <div class="text-muted small mb-2 mb-md-0">
                        Showing <?= ($offset + 1) ?> to <?= min($offset + $limit, $total_records) ?> of <?= $total_records ?> entries
                    </div>
                    
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Orders pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <?php
                            $prev_page = max(1, $page - 1);
                            $next_page = min($total_pages, $page + 1);
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            ?>
                            
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= buildUrl(['page' => $prev_page]) ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <?php if ($start_page > 1): ?>
                                <li class="page-item"><a class="page-link" href="<?= buildUrl(['page' => 1]) ?>">1</a></li>
                                <?php if ($start_page > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($p = $start_page; $p <= $end_page; $p++): ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= buildUrl(['page' => $p]) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($end_page < $total_pages): ?>
                                <?php if ($end_page < $total_pages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item"><a class="page-link" href="<?= buildUrl(['page' => $total_pages]) ?>"><?= $total_pages ?></a></li>
                            <?php endif; ?>
                            
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= buildUrl(['page' => $next_page]) ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                    <div class="mt-2 mt-md-0">
                        <select class="form-select form-select-sm" onchange="window.location.href=this.value" style="width: auto;">
                            <?php
                            $limits = [10, 25, 50, 100];
                            foreach ($limits as $l) {
                                $selected = ($limit == $l) ? 'selected' : '';
                                echo "<option value='" . buildUrl(['limit' => $l, 'page' => 1]) . "' $selected>$l per page</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function buildUrl($params) {
    $query = array_merge($_GET, $params);
    return '?' . http_build_query($query);
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle form submissions with AJAX
    document.querySelectorAll('.form-assign-master, .form-status').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            const loadingIndicator = form.querySelector('.loading-indicator');
            const selectElement = form.querySelector('select');
            
            // Disable the select during submission
            selectElement.disabled = true;
            loadingIndicator.style.display = 'inline-block';
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                loadingIndicator.style.display = 'none';
                selectElement.disabled = false;
                
                if (data.success) {
                    // Always reload the page after successful update
                    window.location.reload();
                }
            })
            .catch(error => {
                loadingIndicator.style.display = 'none';
                selectElement.disabled = false;
                console.error('Error:', error);
                
                // Show error feedback
                const existingBadge = form.querySelector('.save-badge');
                if (existingBadge) existingBadge.remove();
                
                const errorBadge = document.createElement('span');
                errorBadge.className = 'save-badge badge bg-danger ms-2';
                errorBadge.textContent = 'Error!';
                form.appendChild(errorBadge);
                
                setTimeout(() => {
                    errorBadge.remove();
                }, 2000);
            });
        });
    });

    // Make selects look like badges when not focused
    document.querySelectorAll('.editable-select').forEach(select => {
        // Store original class to restore later
        const originalClass = select.className;
        
        select.addEventListener('focus', function() {
            this.className = originalClass.replace('status-badge', '') + ' bg-white';
        });
        
        select.addEventListener('blur', function() {
            this.className = originalClass;
        });
    });
    
    // Initialize tooltips for notes and address cells
    var tooltipCells = document.querySelectorAll('.notes-cell, .address-cell');
    tooltipCells.forEach(function(cell) {
        cell.addEventListener('mouseenter', function() {
            if (this.scrollWidth > this.clientWidth) {
                this.classList.add('show-tooltip');
            }
        });
        cell.addEventListener('mouseleave', function() {
            this.classList.remove('show-tooltip');
        });
    });
    
    // Delete order functionality
    document.querySelectorAll('.delete-order').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const orderId = this.getAttribute('data-id');
            const row = this.closest('tr');
            
            if (confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
                const formData = new FormData();
                formData.append('delete_order', '1');
                formData.append('order_id', orderId);
                
                // Show loading state
                this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Deleting...';
                this.disabled = true;
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the row with animation
                        row.style.transition = 'opacity 0.5s ease';
                        row.style.opacity = '0';
                        setTimeout(() => {
                            row.remove();
                            
                            // Check if table is empty and show empty state
                            const tbody = document.querySelector('tbody');
                            if (tbody.children.length === 0) {
                                tbody.innerHTML = `
                                    <tr>
                                        <td colspan="11">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <h5>No orders found</h5>
                                                <p>Try adjusting your filters or create a new order</p>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            }
                        }, 500);
                        
                        // Show success message
                        const toast = document.createElement('div');
                        toast.className = 'position-fixed bottom-0 end-0 p-3';
                        toast.style.zIndex = '11';
                        toast.innerHTML = `
                            <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
                                <div class="toast-header bg-success text-white">
                                    <strong class="me-auto">Success</strong>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                                </div>
                                <div class="toast-body">
                                    ${data.message || 'Order deleted successfully.'}
                                </div>
                            </div>
                        `;
                        document.body.appendChild(toast);
                        
                        // Remove toast after 3 seconds
                        setTimeout(() => {
                            toast.style.transition = 'opacity 0.5s ease';
                            toast.style.opacity = '0';
                            setTimeout(() => toast.remove(), 500);
                        }, 3000);
                    } else {
                        // Show error message
                        alert(data.message || 'Failed to delete order. Please try again.');
                        this.innerHTML = '<i class="bi bi-trash"></i> Delete';
                        this.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting the order.');
                    this.innerHTML = '<i class="bi bi-trash"></i> Delete';
                    this.disabled = false;
                });
            }
        });
    });
    
    // Responsive adjustments
    function handleResponsive() {
        const screenWidth = window.innerWidth;
        
        if (screenWidth < 768) {
            document.body.classList.add('compact-view');
        } else {
            document.body.classList.remove('compact-view');
        }
    }
    
    // Initial call
    handleResponsive();
    
    // Listen for resize events
    window.addEventListener('resize', handleResponsive);
});
</script>
</body>
</html>

<?php
// Close statements and connection
if (isset($stmt) && $stmt) $stmt->close();
if (isset($result) && $result) $result->free();
$conn->close();
?>