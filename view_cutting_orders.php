<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle item status updates via AJAX first
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item'])) {
    include 'includes/db.php';
    
    header('Content-Type: application/json');
    $response = ['success' => false, 'redirect' => true];
    
    $item_id = intval($_POST['item_id']);
    
    if (isset($_POST['status'])) {
        $status = trim($_POST['status']);
        
        $stmt = $conn->prepare("UPDATE order_items SET status = ? WHERE item_id = ?");
        $stmt->bind_param("si", $status, $item_id);
        if ($stmt->execute()) {
            // Also update parent order status
            $stmt_order = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE order_id = (SELECT order_id FROM order_items WHERE item_id = ? LIMIT 1)");
            $stmt_order->bind_param("si", $status, $item_id);
            $stmt_order->execute();
            $stmt_order->close();

            $response['success'] = true;
            $response['status'] = $status;
        }
        $stmt->close();
    }
    
    // For AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode($response);
        exit();
    }
    
    // For non-AJAX requests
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

// Filters from GET
$search_name = $_GET['customer_name'] ?? '';
$search_orderid = $_GET['order_number'] ?? '';

// Build WHERE clause
$where = [];
$params = [];
$types = "";

// Filter for cutting status in order_items
$where[] = "oi.status = 'cutting'";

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

$where_sql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

// Retrieve Data
try {
    // Check for store_color
    $check_column = $conn->query("SHOW COLUMNS FROM stores LIKE 'store_color'");
    $color_column_exists = ($check_column->num_rows > 0);
    
    $sql = "
    SELECT 
        oi.item_id,
        oi.item_name,
        oi.item_type,
        oi.image,
        oi.status as item_status,
        o.order_id, 
        o.order_number, 
        s.store_name, 
        c.customer_name, 
        c.mobile,
        o.order_date,
        o.delivery_date as delivery_date_customer,
        o.delivery_date_inhouse," .
        ($color_column_exists ? "s.store_color" : "'#6c757d' as store_color") . ",
        DATE(o.delivery_date_inhouse) as group_date,
        CASE 
            WHEN DATE(o.delivery_date_inhouse) = CURDATE() THEN 0 
            WHEN DATE(o.delivery_date_inhouse) = DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1
            WHEN DATE(o.delivery_date_inhouse) < CURDATE() THEN -1
            ELSE 2 
        END as date_priority
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    LEFT JOIN customers c ON o.customer_id = c.customer_id
    LEFT JOIN stores s ON o.store_id = s.store_id
    $where_sql
    ORDER BY date_priority ASC, o.delivery_date_inhouse ASC, o.order_id DESC
    ";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $total_count = $result->num_rows;
    
    // Grouping
    $grouped_items = [];
    while ($row = $result->fetch_assoc()) {
        $group_date = $row['group_date'];
        $priority = $row['date_priority'];
        
        if ($priority == 0) {
            $label = "Today (" . date('M j, Y', strtotime($group_date)) . ")";
            $bg_class = "today";
        } elseif ($priority == 1) {
            $label = "Tomorrow (" . date('M j, Y', strtotime($group_date)) . ")";
            $bg_class = "tomorrow";
        } elseif ($priority == -1) {
            $label = "Past (" . date('M j, Y', strtotime($group_date)) . ")";
            $bg_class = "past";
        } else {
            $label = "Future (" . date('M j, Y', strtotime($group_date)) . ")";
            $bg_class = "future";
        }
        
        $key = $priority . '_' . $group_date;
        if (!isset($grouped_items[$key])) {
            $grouped_items[$key] = [
                'label' => $label,
                'bg_class' => $bg_class,
                'items' => []
            ];
        }
        $grouped_items[$key]['items'][] = $row;
    }
    ksort($grouped_items);

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cutting Items</title>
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
    .date-group-header.tomorrow {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    .date-group-header.past {
        background: linear-gradient(135deg, #a4b0be 0%, #747d8c 100%);
    }
    .date-group-header.future {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
    .status-cutting { background-color: #f8d7da; color: #721c24; }
    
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
    .item-thumbnail {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #dee2e6;
    }
    @media screen and (min-width: 768px) and (max-width: 1024px) {
        .container-fluid { padding: 0.5rem; }
        .card-body { padding: 0.5rem; }
        .table { font-size: 0.75rem; }
        .table th, .table td { padding: 0.25rem 0.4rem; white-space: normal; }
        .btn-sm { font-size: 0.7rem; padding: 0.2rem 0.4rem; }
    }
</style>
</head>
<body>

<div class="container-fluid main-content">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold text-danger">
                    <i class="bi bi-scissors me-2"></i>Cutting Items 
                    <span class="badge bg-danger ms-2" style="font-size: 0.6em; vertical-align: middle;"><?= $total_count ?></span>
                </h4>
                <a href="view_masters.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Workboard
                </a>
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
                        <table class="table table-hover mb-0 align-middle" id="itemsTable">
                            <thead class="bg-light">
                                <tr>
                                    <th>Image</th>
                                    <th>Item Details</th>
                                    <th>Order Info</th>
                                    <th>Customer</th>
                                    <th>Dates</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grouped_items)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-clipboard-x display-4"></i>
                                            <p class="mt-3">No items in cutting found.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($grouped_items as $group): ?>
                                        <tr class="date-group-row">
                                            <td colspan="7" class="p-0 border-0">
                                                <div class="date-group-header <?= $group['bg_class'] ?> m-2">
                                                    <i class="bi bi-calendar-event me-2"></i> <?= $group['label'] ?>
                                                    <span class="badge bg-white text-dark ms-2 pill group-count"><?= count($group['items']) ?></span>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php foreach($group['items'] as $row): 
                                            $statusClass = 'status-' . strtolower($row['item_status']);
                                            $imagePath = !empty($row['image']) ? $row['image'] : 'assets/images/no-image.png';
                                        ?>
                                            <tr class="item-row">
                                                <td>
                                                    <?php if(!empty($row['image'])): ?>
                                                        <img src="<?= htmlspecialchars($imagePath) ?>" alt="Item" class="item-thumbnail">
                                                    <?php else: ?>
                                                        <div class="item-thumbnail bg-light d-flex align-items-center justify-content-center text-muted">
                                                            <i class="bi bi-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-bold"><?= htmlspecialchars($row['item_name']) ?></div>
                                                    <div class="small text-muted text-uppercase"><?= htmlspecialchars($row['item_type']) ?></div>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-primary">#<?= htmlspecialchars($row['order_number']) ?></div>
                                                    <span class="badge" style="background-color: <?= $row['store_color'] ?>">
                                                        <?= htmlspecialchars($row['store_name']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="fw-medium"><?= htmlspecialchars($row['customer_name']) ?></div>
                                                    <div class="small text-muted"><?= htmlspecialchars($row['mobile']) ?></div>
                                                </td>
                                                <td class="small">
                                                    <div class="text-muted">Order: <?= date('M j', strtotime($row['order_date'])) ?></div>
                                                    <div class="fw-bold text-dark">Inhouse: <?= date('M j', strtotime($row['delivery_date_inhouse'])) ?></div>
                                                </td>
                                                <td>
                                                    <form method="post" class="d-inline form-status">
                                                        <input type="hidden" name="update_item" value="1">
                                                        <input type="hidden" name="item_id" value="<?= $row['item_id'] ?>">
                                                        <select name="status" class="editable-select status-badge <?= $statusClass ?>" onchange="this.form.submit()">
                                                            <?php
                                                            $statuses = ['pending', 'ordered', 'cutting', 'stitching', 'embroidery', 'completed', 'cancelled'];
                                                            foreach ($statuses as $st) {
                                                                $selected = ($st === $row['item_status']) ? 'selected' : '';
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
                    if (data.status !== 'cutting') {
                        const row = form.closest('tr');
                        row.style.transition = 'opacity 0.5s';
                        row.style.opacity = '0';
                        setTimeout(() => row.remove(), 500);
                    }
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
