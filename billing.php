<?php
// Handle order updates via AJAX first, before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    include 'includes/db.php';
    header('Content-Type: application/json');
    $response = ['success' => false, 'redirect' => true];
    $order_id = intval($_POST['order_id']);

    if (isset($_POST['assigned_master'])) {
        $assigned_master = !empty($_POST['assigned_master']) ? intval($_POST['assigned_master']) : null;
        $stmt = $conn->prepare("UPDATE orders SET assigned_master = ? WHERE order_id = ?");
        $stmt->bind_param("ii", $assigned_master, $order_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['assigned_master'] = $assigned_master;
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
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $status, $order_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['status'] = $status;
            $response['status_text'] = ucwords(str_replace('_', ' ', $status));
        }
        $stmt->close();
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode($response);
        exit();
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    include 'includes/db.php';
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    $order_id = intval($_POST['order_id']);

    $check_stmt = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ?");
    $check_stmt->bind_param("i", $order_id);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $conn->begin_transaction();
        try {
            $conn->query("DELETE FROM measurements WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $order_id)");
            $photo_query = $conn->query("SELECT photo_path FROM photos WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $order_id)");
            while ($photo = $photo_query->fetch_assoc()) {
                if (file_exists($photo['photo_path'])) {
                    unlink($photo['photo_path']);
                }
            }
            $conn->query("DELETE FROM photos WHERE item_id IN (SELECT item_id FROM order_items WHERE order_id = $order_id)");
            $conn->query("DELETE FROM order_items WHERE order_id = $order_id");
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

include 'includes/db.php';
include 'includes/header.php';

// Fetch all stores for dropdown/cards
$stores = [];
$store_query = $conn->query("SELECT store_id, store_name FROM stores ORDER BY store_name");
while ($row = $store_query->fetch_assoc()) {
    $stores[$row['store_id']] = $row['store_name'];
}

// If store_id is not set or empty, show store selection cards and exit
if (!isset($_GET['store_id']) || trim($_GET['store_id']) === ''): ?>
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
        <div class="store-select-subtitle">Please choose a store to view billing data</div>
        <div class="card-container">
            <!-- All Stores Card -->
            <a href="?store_id=all" class="card text-decoration-none" tabindex="0">
                <i class="fas fa-th-large card-icon"></i>
                <span>All Stores</span>
                <div class="card-desc">View billing data from all stores</div>
            </a>
            <!-- Individual Store Cards -->
            <?php foreach ($stores as $id => $name): ?>
                <a href="?store_id=<?= $id ?>" class="card text-decoration-none" tabindex="0">
                    <i class="fas fa-store card-icon"></i>
                    <span><?= htmlspecialchars($name) ?></span>
                    <div class="card-desc">View billing data for this store</div>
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

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$order_number = $_GET['order_number'] ?? '';
$store_id = $_GET['store_id'] ?? '';
$status = $_GET['status'] ?? '';
$customer_name = $_GET['customer_name'] ?? '';
$mobile = $_GET['mobile'] ?? '';
$assigned_master = $_GET['assigned_master'] ?? '';
$order_date_from = $_GET['order_date_from'] ?? '';
$order_date_to = $_GET['order_date_to'] ?? '';
$delivery_date_from = $_GET['delivery_date_from'] ?? '';
$delivery_date_to = $_GET['delivery_date_to'] ?? '';

$where = [];
$params = [];
$types = '';
if ($order_number !== '') { $where[] = "o.order_number LIKE ?"; $params[] = "%$order_number%"; $types .= 's'; }
if ($store_id !== '' && $store_id !== 'all') { $where[] = "o.store_id = ?"; $params[] = $store_id; $types .= 'i'; }
if ($status !== '') { $where[] = "o.status = ?"; $params[] = $status; $types .= 's'; }
if ($customer_name !== '') { $where[] = "c.customer_name LIKE ?"; $params[] = "%$customer_name%"; $types .= 's'; }
if ($mobile !== '') { $where[] = "c.mobile LIKE ?"; $params[] = "%$mobile%"; $types .= 's'; }
if ($assigned_master !== '') { $where[] = "u2.name LIKE ?"; $params[] = "%$assigned_master%"; $types .= 's'; }
if ($order_date_from !== '') { $where[] = "o.order_date >= ?"; $params[] = $order_date_from; $types .= 's'; }
if ($order_date_to !== '') { $where[] = "o.order_date <= ?"; $params[] = $order_date_to; $types .= 's'; }
if ($delivery_date_from !== '') { $where[] = "o.delivery_date_customer >= ?"; $params[] = $delivery_date_from; $types .= 's'; }
if ($delivery_date_to !== '') { $where[] = "o.delivery_date_customer <= ?"; $params[] = $delivery_date_to; $types .= 's'; }

$where_sql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

$count_sql = "SELECT COUNT(*) FROM orders o LEFT JOIN customers c ON o.customer_id = c.customer_id LEFT JOIN users u2 ON o.assigned_master = u2.id $where_sql";
$stmt = $conn->prepare($count_sql);
if ($types !== '') { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$stmt->bind_result($total_records);
$stmt->fetch();
$stmt->close();

$total_pages = ceil($total_records / $limit);

$sql = "SELECT o.order_id, o.order_number, s.store_name, c.customer_name, c.mobile, c.address, o.assigned_master, u2.name AS assigned_master_name, o.order_date, o.delivery_date_customer, o.status, o.notes FROM orders o LEFT JOIN customers c ON o.customer_id = c.customer_id LEFT JOIN stores s ON o.store_id = s.store_id LEFT JOIN users u2 ON o.assigned_master = u2.id $where_sql ORDER BY o.order_date DESC LIMIT ? OFFSET ?";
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

$masters_query = $conn->query("SELECT id, name FROM users WHERE role = 'user' AND is_active = 1 ORDER BY name");
$masters = [];
while ($master = $masters_query->fetch_assoc()) {
    $masters[$master['id']] = $master['name'];
}
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<div class="container mt-4">
    <h3 class="mb-4 text-center">📦 Order Management</h3>

    <form class="row g-2 mb-4" method="GET">
        <div class="col-md-2"><input type="text" name="order_number" value="<?= htmlspecialchars($order_number) ?>" class="form-control" placeholder="Order ID"></div>
        <div class="col-md-2"><input type="text" name="customer_name" value="<?= htmlspecialchars($customer_name) ?>" class="form-control" placeholder="Customer Name"></div>
        <div class="col-md-2"><input type="text" name="mobile" value="<?= htmlspecialchars($mobile) ?>" class="form-control" placeholder="Mobile / WhatsApp"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </div>
        <div class="col-md-2"><input type="text" name="assigned_master" value="<?= htmlspecialchars($assigned_master) ?>" class="form-control" placeholder="Master Name"></div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary">🔍 Search</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Order #</th>
                    <th>Store</th>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Order Date</th>
                    <th>Delivery</th>
                    <th>Status</th>
                    <th>Print</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['order_number'] ?></td>
                    <td><?= $row['store_name'] ?></td>
                    <td><?= $row['customer_name'] ?></td>
                    <td><?= $row['mobile'] ?></td>
                    <td><?= $row['order_date'] ?></td>
                    <td><?= $row['delivery_date_customer'] ?></td>
                    <td><?= ucwords(str_replace('_', ' ', $row['status'])) ?></td>
                    <td><button class="btn btn-sm btn-outline-primary print-btn" data-order-id="<?= $row['order_id'] ?>">🖨</button></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <?php if ($total_pages > 1): ?>

                <!-- Previous -->
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page-1)])) ?>">&laquo;</a>
                </li>

                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);

                if ($start > 1) {
                     echo '<li class="page-item"><a class="page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a></li>';
                     if ($start > 2) {
                         echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                     }
                }

                for ($p = $start; $p <= $end; $p++) {
                    $active = ($p == $page) ? 'active' : '';
                    echo '<li class="page-item '.$active.'"><a class="page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $p])).'">'.$p.'</a></li>';
                }

                if ($end < $total_pages) {
                    if ($end < $total_pages - 1) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                    echo '<li class="page-item"><a class="page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $total_pages])).'">'.$total_pages.'</a></li>';
                }
                ?>

                <!-- Next -->
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => min($total_pages, $page+1)])) ?>">&raquo;</a>
                </li>

            <?php endif; ?>
        </ul>
    </nav>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.print-btn').forEach(button => {
        button.addEventListener('click', function () {
            const orderId = this.dataset.orderId;
            window.open(`print_receipt.php?order_id=${orderId}`, '_blank');
        });
    });
});
</script>
