<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle order updates via AJAX first, before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    include 'includes/db.php';
    
    header('Content-Type: application/json');
    $response = ['success' => false, 'redirect' => true];
    
    $order_id = intval($_POST['order_id']);
    
    if (isset($_POST['status'])) {
        $status = trim($_POST['status']);
        // Verify ownership/permissions if necessary
        // For now assuming master can update status of their assigned orders
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $status, $order_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['status'] = $status;
            $response['status_text'] = ucwords(str_replace('_', ' ', $status));
        }
        $stmt->close();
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

// Database connection and session start
include 'includes/db.php';
include 'includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    echo "<div class='alert alert-danger'>User not logged in</div>";
    exit;
}

$assigned_master_id = intval($_SESSION['id']);

// Filters from GET (Client side filtering mostly, but keeping structure)
$search_name = $_GET['customer_name'] ?? '';
$search_orderid = $_GET['order_number'] ?? '';
// Note: Limiting to 3 days (Yesterday, Today, Tomorrow) by default for the main view
// but we will apply this in the WHERE clause, unless "Show Pending Only" is active.
$show_pending_only = isset($_GET['show_pending']) && $_GET['show_pending'] == '1';

// Build WHERE clause
$where = [];
$params = [$assigned_master_id];
$types = "i";

$where[] = "o.assigned_master = ?";

// Date Constraint: Yesterday, Today, Tomorrow
// Using delivery_date_inhouse as the primary date for masters
if ($show_pending_only) {
    // If pending only, show ALL pending orders regardless of date
    $where[] = "o.status = 'pending'";
} else {
    // Default view: 3 days window + exclude delivered
    $where[] = "o.delivery_date_inhouse BETWEEN DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
    $where[] = "o.status != 'delivered'"; 
}

// Optional filters
if (!empty($search_name)) {
    $where[] = "c.customer_name LIKE ?";
    $params[] = "%$search_name%";
    $types .= "s";
}

if (!empty($search_orderid)) {
    $where[] = "o.order_number LIKE ?";
    $params[] = "%$search_orderid%";
    $types .= "s";
}

// $where[] = "o.status != 'delivered'"; // Exclude delivered if needed, or keep them (Handled in if/else above)

$where_sql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

// Retrieve Data
try {
    // Check for store_color
    $check_column = $conn->query("SHOW COLUMNS FROM stores LIKE 'store_color'");
    $color_column_exists = ($check_column->num_rows > 0);
    
    $sql = "
    SELECT 
        o.order_id, 
        o.order_number, 
        s.store_name, 
        c.customer_name, 
        c.mobile,
        c.address,
        o.order_date, 
        o.delivery_date AS delivery_date_customer, 
        o.delivery_date_inhouse, 
        o.status, 
        o.notes," .
        ($color_column_exists ? "s.store_color" : "'#6c757d' as store_color") . ",
        DATE(o.delivery_date_inhouse) as group_date,
        CASE 
            WHEN DATE(o.delivery_date_inhouse) = CURDATE() THEN 0 
            WHEN DATE(o.delivery_date_inhouse) < CURDATE() THEN 1 
            ELSE 2 
        END as date_priority
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.customer_id
    LEFT JOIN stores s ON o.store_id = s.store_id
    $where_sql
    ORDER BY 
        date_priority ASC,
        o.delivery_date_inhouse ASC
    ";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    // Grouping
    $grouped_orders = [];
    while ($row = $result->fetch_assoc()) {
        $group_date = $row['group_date'];
        $date_priority = $row['date_priority'];
        
        // Label logic
        if ($date_priority == 0) {
            $group_label = "Today (" . date('M j, Y', strtotime($group_date)) . ")";
            $bg_class = "today";
        } elseif ($date_priority == 1) {
             $group_label = "Yesterday (" . date('M j, Y', strtotime($group_date)) . ")";
             $bg_class = "past";
        } else {
             $days_diff = (strtotime(date('Y-m-d')) - strtotime($group_date)) / (60 * 60 * 24);
             if ($days_diff > 1) {
                 $group_label = "Past (" . date('M j, Y', strtotime($group_date)) . ")";
             } else {
                 $group_label = "Future (" . date('M j, Y', strtotime($group_date)) . ")";
             }
             $bg_class = $date_priority == 1 ? "past" : "future"; 
        }
        
        $group_key = $date_priority . '_' . $group_date;
        
        if (!isset($grouped_orders[$group_key])) {
            $grouped_orders[$group_key] = [
                'label' => $group_label,
                'priority' => $date_priority,
                'bg_class' => $bg_class,
                'orders' => []
            ];
        }
        $grouped_orders[$group_key]['orders'][] = $row;
    }
    ksort($grouped_orders);
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Assigned Orders</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
    :root {
        --primary-color: #4361ee;
        --secondary-color: #3f37c9;
    }
    body {
        background-color: #f5f7fb;
        font-family: 'Inter', sans-serif;
    }
    .main-content {
        padding: 1rem;
    }
    .card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }
    .filter-card {
        background-color: white;
        border-radius: 10px;
        padding: 1rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.03);
    }
    .date-group-header {
        color: white;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    .date-group-header.today {
        background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
    }
    .date-group-header.past {
        background: linear-gradient(135deg, #a4b0be 0%, #747d8c 100%);
    }
    .date-group-header.future {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    .table thead th {
        background-color: #f1f5fd;
        color: #212529;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
    }
    .status-badge {
        padding: 0.35rem 0.65rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: capitalize;
    }
    /* Status Colors */
    .status-pending { background-color: #fff3cd; color: #856404; }
    .status-cutting { background-color: #e2d9ff; color: #5a32a3; }
    .status-stitching { background-color: #ffdce0; color: #a33241; }
    .status-in_progress { background-color: #cce5ff; color: #004085; }
    .status-completed { background-color: #d4edda; color: #155724; }
    .status-delivered { background-color: #d1ecf1; color: #0c5460; }
    .status-cancelled { background-color: #f8d7da; color: #721c24; }
    
    .editable-select {
        border: 1px solid transparent;
        background: transparent;
        padding: 0.25rem;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .editable-select:focus {
        border-color: #4361ee;
        background: white;
        outline: none;
    }
    
    .loading-indicator {
        display: none;
        margin-left: 5px;
    }

    /* Custom Switch Styling */
    .custom-switch-lg {
        padding-left: 0;
    }
    .custom-switch-lg .form-check-input {
        width: 3em;
        height: 1.5em;
        margin-top: 0;
        cursor: pointer;
        background-color: #e9ecef;
        border-color: #dee2e6;
        float: none; 
        margin-left: 0;
    }
    .custom-switch-lg .form-check-input:checked {
        background-color: #ffc107; /* Pending Color - Warning */
        border-color: #ffc107;
    }
    .custom-switch-lg .form-check-input:focus {
        box-shadow: 0 0 0 0.25rem rgba(255, 193, 7, 0.25);
        border-color: #ffc107;
    }
    .custom-switch-lg .form-check-label {
        font-weight: 600;
        color: #495057;
        margin-left: 10px;
        cursor: pointer;
    }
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
    }
</style>
</head>
<body>

<div class="container-fluid main-content">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold text-primary">
                    <i class="bi bi-person-workspace me-2"></i>My Workboard
                    <span class="text-muted fs-6 ms-2">(Yesterday, Today, Tomorrow)</span>
                </h4>
                
                <?php
                // Count cutting items
                $cutting_count_sql = "SELECT COUNT(*) as count FROM order_items WHERE status = 'cutting'";
                $cutting_count_result = $conn->query($cutting_count_sql);
                $cutting_count = 0;
                if ($cutting_count_result && $row_count = $cutting_count_result->fetch_assoc()) {
                    $cutting_count = $row_count['count'];
                }
                ?>
                <a href="view_cutting_orders.php" class="btn btn-danger position-relative me-3">
                    <i class="bi bi-scissors me-1"></i> Cutting Items
                    <?php if ($cutting_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark">
                        <?= $cutting_count ?>
                        <span class="visually-hidden">unread messages</span>
                    </span>
                    <?php endif; ?>
                </a>
                
                <div class="form-check form-switch custom-switch-lg d-flex align-items-center">
                    <input class="form-check-input" type="checkbox" role="switch" id="pendingFilterToggle" <?= $show_pending_only ? 'checked' : '' ?> onchange="window.location.href='?show_pending=' + (this.checked ? '1' : '0')">
                    <label class="form-check-label" for="pendingFilterToggle">
                        Show Pending Only
                    </label>
                </div>
            </div>

            <!-- Filter -->
            <div class="filter-card mb-4">
                 <form method="get" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small text-muted">Invoice Number</label>
                        <input type="text" name="order_number" class="form-control form-control-sm" value="<?=htmlspecialchars($search_orderid)?>" placeholder="Search Order...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small text-muted">Customer Name</label>
                        <input type="text" name="customer_name" class="form-control form-control-sm" value="<?=htmlspecialchars($search_name)?>" placeholder="Search Customer...">
                    </div>
                    <div class="col-md-4">
                         <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Search</button>
                            <a href="?" class="btn btn-light btn-sm w-100">Reset</a>
                         </div>
                    </div>
                 </form>
            </div>

            <!-- Table -->
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle" id="ordersTable">
                            <thead class="bg-light">
                                <tr>
                                    <th>Order</th>
                                    <th>Store</th>
                                    <th>Customer Details</th>
                                    <th>Order Date</th>
                                    <th>Delivery (Cust)</th>
                                    <th>Delivery (Inhouse)</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grouped_orders)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="bi bi-calendar-x display-4"></i>
                                            <p class="mt-3">No orders found for Yesterday, Today, or Tomorrow.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($grouped_orders as $group): ?>
                                        <tr class="date-group-row">
                                            <td colspan="8" class="p-0 border-0">
                                                <div class="date-group-header <?= $group['bg_class'] ?> m-2">
                                                    <i class="bi bi-calendar-event me-2"></i> <?= $group['label'] ?>
                                                    <span class="badge bg-white text-dark ms-2 pill group-count"><?= count($group['orders']) ?></span>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php foreach($group['orders'] as $row): 
                                            $statusClass = 'status-' . strtolower($row['status']);
                                        ?>
                                            <tr class="order-row" data-status="<?= strtolower($row['status']) ?>">
                                                <td class="fw-bold text-primary">#<?= htmlspecialchars($row['order_number']) ?></td>
                                                <td>
                                                    <span class="badge" style="background-color: <?= $row['store_color'] ?>">
                                                        <?= htmlspecialchars($row['store_name']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column">
                                                        <span class="fw-medium"><?= htmlspecialchars($row['customer_name']) ?></span>
                                                        <span class="small text-muted"><?= htmlspecialchars($row['mobile']) ?></span>
                                                        <span class="small text-muted text-wrap" style="max-width: 200px;"><?= htmlspecialchars($row['address']) ?></span>
                                                    </div>
                                                </td>
                                                <td class="small text-muted"><?= date('M j', strtotime($row['order_date'])) ?></td>
                                                <td class="small"><?= date('M j', strtotime($row['delivery_date_customer'])) ?></td>
                                                <td class="fw-bold text-dark"><?= date('M j', strtotime($row['delivery_date_inhouse'])) ?></td>
                                                <td>
                                                    <form method="post" class="d-inline form-status">
                                                        <input type="hidden" name="update_order" value="1">
                                                        <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                                                        <select name="status" class="editable-select status-badge <?= $statusClass ?>" onchange="this.form.submit()">
                                                            <?php
                                                            $statuses = ['pending', 'cutting', 'stitching', 'in_progress', 'completed', 'delivered', 'cancelled'];
                                                            foreach ($statuses as $st) {
                                                                $selected = ($st === $row['status']) ? 'selected' : '';
                                                                echo "<option value='$st' $selected>".ucwords(str_replace('_',' ',$st))."</option>";
                                                            }
                                                            ?>
                                                        </select>
                                                        <span class="loading-indicator spinner-border spinner-border-sm"></span>
                                                    </form>
                                                </td>
                                                <td>
                                                    <a href="master_view_order.php?id=<?= $row['order_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle Pending Filter Toggle
    // Handle Pending Filter Toggle - Server Side now, so JS filtering removed or simplified
    const pendingToggle = document.getElementById('pendingFilterToggle');
    // JS Logic removed as it is now handled by page reload


    // Handle status update AJAX
    document.querySelectorAll('.form-status').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            const loadingIndicator = form.querySelector('.loading-indicator');
            const selectElement = form.querySelector('select');
            
            selectElement.disabled = true;
            loadingIndicator.style.display = 'inline-block';
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                loadingIndicator.style.display = 'none';
                selectElement.disabled = false;
                if (data.success) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                loadingIndicator.style.display = 'none';
                selectElement.disabled = false;
                alert('Failed to update status');
            });
        });
    });
});
</script>
</body>
</html>
<?php
$conn->close();
?>