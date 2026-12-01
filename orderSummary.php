<?php
include 'includes/db.php';
include 'includes/header.php';

// Handle date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate dates
if (!strtotime($start_date)) $start_date = date('Y-m-d', strtotime('-7 days'));
if (!strtotime($end_date)) $end_date = date('Y-m-d');
if ($start_date > $end_date) {
    // Swap dates if start is after end
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

// Calculate other date ranges
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$last_week_start = date('Y-m-d', strtotime('-7 days'));
$last_month_start = date('Y-m-d', strtotime('-30 days'));

// Function to get count of orders
function getOrderCount($conn, $where = '') {
    $sql = "SELECT COUNT(*) FROM orders";
    if ($where) {
        $sql .= " WHERE $where";
    }
    $result = $conn->query($sql);
    return $result->fetch_row()[0];
}

// Function to get sum of order values
function getOrderValue($conn, $where = '') {
    $sql = "SELECT SUM(total_amount) FROM orders";
    if ($where) {
        $sql .= " WHERE $where";
    }
    $result = $conn->query($sql);
    return $result->fetch_row()[0] ?: 0;
}

// Get statistics - using created_at for accurate entry tracking
$stats = [
    'today' => [
        'orders' => getOrderCount($conn, "DATE(created_at) = '$today'"),
        'value' => getOrderValue($conn, "DATE(created_at) = '$today'")
    ],
    'yesterday' => [
        'orders' => getOrderCount($conn, "DATE(created_at) = '$yesterday'"),
        'value' => getOrderValue($conn, "DATE(created_at) = '$yesterday'")
    ],
    'last_week' => [
        'orders' => getOrderCount($conn, "created_at BETWEEN '$last_week_start' AND '$today'"),
        'value' => getOrderValue($conn, "created_at BETWEEN '$last_week_start' AND '$today'")
    ],
    'last_month' => [
        'orders' => getOrderCount($conn, "created_at BETWEEN '$last_month_start' AND '$today'"),
        'value' => getOrderValue($conn, "created_at BETWEEN '$last_month_start' AND '$today'")
    ],
    'custom_range' => [
        'orders' => getOrderCount($conn, "DATE(created_at) BETWEEN '$start_date' AND '$end_date'"),
        'value' => getOrderValue($conn, "DATE(created_at) BETWEEN '$start_date' AND '$end_date'")
    ],
    'pending' => getOrderCount($conn, "status = 'pending' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'"),
    'in_progress' => getOrderCount($conn, "status = 'in_progress' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'"),
    'completed' => getOrderCount($conn, "status = 'completed' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'"),
    'delivered' => getOrderCount($conn, "status = 'delivered' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'"),
    'cancelled' => getOrderCount($conn, "status = 'cancelled' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'"),
    'due_today' => getOrderCount($conn, "delivery_date = '$today' AND status NOT IN ('delivered', 'cancelled')"),
    'overdue' => getOrderCount($conn, "delivery_date < '$today' AND status NOT IN ('delivered', 'cancelled')")
];

// Get recent orders (using created_at)
$recent_orders_sql = "SELECT o.order_id, o.order_number, c.customer_name, o.order_date, o.delivery_date, o.status, o.total_amount 
                      FROM orders o
                      JOIN customers c ON o.customer_id = c.customer_id
                      WHERE DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
                      ORDER BY o.created_at DESC LIMIT 5";
$recent_orders = $conn->query($recent_orders_sql);

// Get due orders
$due_orders_sql = "SELECT o.order_id, o.order_number, c.customer_name, o.delivery_date, o.status, o.total_amount 
                   FROM orders o
                   JOIN customers c ON o.customer_id = c.customer_id
                   WHERE o.delivery_date <= '$today' AND o.status NOT IN ('delivered', 'cancelled')
                   AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
                   ORDER BY o.delivery_date ASC, o.created_at DESC LIMIT 5";
$due_orders = $conn->query($due_orders_sql);

// Data for charts
$status_data = [
    'pending' => $stats['pending'],
    'in_progress' => $stats['in_progress'],
    'completed' => $stats['completed'],
    'delivered' => $stats['delivered'],
    'cancelled' => $stats['cancelled']
];

$time_period_data = [
    'today' => $stats['today']['orders'],
    'yesterday' => $stats['yesterday']['orders'],
    'last_week' => $stats['last_week']['orders'],
    'last_month' => $stats['last_month']['orders'],
    'custom_range' => $stats['custom_range']['orders']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Summary Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #e6e9ff;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --success-light: #e6f7fd;
            --danger: #f72585;
            --danger-light: #fde6f0;
            --warning: #f8961e;
            --warning-light: #fff3e6;
            --info: #4895ef;
            --info-light: #e6f0fd;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #f1f3f9;
        }
        
        body {
            background-color: var(--light-gray);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        .dashboard-header {
            background: white;
            border-radius: 12px;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
        }
        
        .stat-card {
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background-color: rgba(255,255,255,0.3);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stat-card .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
            font-weight: 500;
        }
        
        .stat-card .stat-icon {
            font-size: 2.5rem;
            opacity: 0.15;
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
        }
        
        .stat-card .stat-trend {
            font-size: 0.8rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: white;
            color: var(--dark);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            border-radius: 12px 12px 0 0 !important;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header .bi {
            color: var(--primary);
            font-size: 1.2rem;
            margin-right: 0.5rem;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            color: var(--gray);
            padding: 1rem 1.5rem;
            background-color: var(--light-gray);
        }
        
        .table td {
            padding: 1rem 1.5rem;
            vertical-align: middle;
            border-top: 1px solid rgba(0,0,0,0.03);
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
            white-space: nowrap;
            display: inline-block;
        }
        
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-in_progress { background-color: #cce5ff; color: #004085; }
        .status-completed { background-color: #d4edda; color: #155724; }
        .status-delivered { background-color: #d1ecf1; color: #0c5460; }
        .status-cancelled { background-color: #f8d7da; color: #721c24; }
        
        .due-badge {
            background-color: #f8d7da;
            color: #721c24;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        
        .quick-actions {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }
        
        .quick-action-btn {
            flex: 1;
            background: white;
            border: none;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            color: var(--dark);
            font-weight: 500;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            color: var(--primary);
        }
        
        .quick-action-btn .bi {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--primary);
        }
        
        .chart-container {
            position: relative;
            height: 250px;
            padding: 1rem;
        }
        
        .progress-card {
            padding: 1.5rem;
            background: white;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .progress-card .progress {
            height: 8px;
            margin-top: 0.5rem;
        }
        
        .progress-card .progress-bar {
            border-radius: 4px;
        }
        
        .order-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .date-range-filter {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .date-range-filter label {
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .stat-card {
                padding: 1.25rem;
            }
            
            .stat-card .stat-value {
                font-size: 1.75rem;
            }
            
            .stat-card .stat-icon {
                font-size: 2rem;
                right: 1rem;
                top: 1rem;
            }
            
            .quick-actions {
                flex-wrap: wrap;
            }
            
            .quick-action-btn {
                flex: 0 0 calc(50% - 0.375rem);
            }
        }
        
        @media (max-width: 576px) {
            .quick-action-btn {
                flex: 0 0 100%;
            }
        }
        
        /* Tooltip styles */
        .tooltip-inner {
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="dashboard-header">
            <div>
                <h1 class="mb-2"><i class="bi bi-speedometer2 me-2"></i> Order Summary Dashboard</h1>
                <p class="text-muted mb-0">Overview of your orders and key metrics.</p>
            </div>
            <div class="d-none d-md-block">
                <span class="badge bg-primary">Today: <?= date('F j, Y') ?></span>
            </div>
        </div>
        
        <!-- Date Range Filter -->
        <div class="date-range-filter">
            <form method="get" class="row g-3">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">From Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" 
                           value="<?= htmlspecialchars($start_date) ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">To Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" 
                           value="<?= htmlspecialchars($end_date) ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">Apply Filter</button>
                </div>
                <div class="col-md-3 d-flex align-items-end justify-content-end">
                    <span class="badge bg-info">Showing: <?= date('M j, Y', strtotime($start_date)) ?> to <?= date('M j, Y', strtotime($end_date)) ?></span>
                </div>
            </form>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="add_purchases.php" class="quick-action-btn">
                <i class="bi bi-plus-circle"></i>
                <span>New Order</span>
            </a>
            <a href="view_pending_purchases.php" class="quick-action-btn">
                <i class="bi bi-hourglass"></i>
                <span>Pending Orders</span>
            </a>
            <a href="delivered_purchases.php" class="quick-action-btn">
                <i class="bi bi-exclamation-triangle"></i>
                <span>Delivered Orders</span>
            </a>
            <a href="?start_date=<?= date('Y-m-01') ?>&end_date=<?= date('Y-m-t') ?>" class="quick-action-btn">
                <i class="bi bi-calendar-month"></i>
                <span>This Month</span>
            </a>
        </div>
        
        <div class="row">
            <!-- Summary Cards -->
            <div class="col-md-6 col-lg-3">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
                    <div class="stat-value"><?= $stats['custom_range']['orders'] ?></div>
                    <div class="stat-label">Selected Range Orders</div>
                    <div class="stat-trend">
                        <i class="bi bi-calendar-range me-1"></i>
                        <span><?= date('M j', strtotime($start_date)) ?> - <?= date('M j', strtotime($end_date)) ?></span>
                    </div>
                    <div class="stat-icon"><i class="bi bi-cart"></i></div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--success), #3aa8d5);">
                    <div class="stat-value">₹<?= number_format($stats['custom_range']['value'], 2) ?></div>
                    <div class="stat-label">Selected Range Value</div>
                    <div class="stat-trend">
                        <i class="bi bi-currency-rupee me-1"></i>
                        <span>Total order value</span>
                    </div>
                    <div class="stat-icon"><i class="bi bi-currency-rupee"></i></div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--warning), #e07b00);">
                    <div class="stat-value"><?= $stats['due_today'] ?></div>
                    <div class="stat-label">Due Today</div>
                    <div class="stat-trend">
                        <i class="bi bi-calendar-check me-1"></i>
                        <span>To be delivered today</span>
                    </div>
                    <div class="stat-icon"><i class="bi bi-clock"></i></div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3">
                <div class="stat-card" style="background: linear-gradient(135deg, var(--danger), #d41c6a);">
                    <div class="stat-value"><?= $stats['overdue'] ?></div>
                    <div class="stat-label">Overdue Orders</div>
                    <div class="stat-trend">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        <span>Past delivery date</span>
                    </div>
                    <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list-ul"></i> Recent Orders</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Value</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $recent_orders->fetch_assoc()): ?>
                                        <?php 
                                        $statusClass = 'status-' . $order['status'];
                                        $isNew = date('Y-m-d', strtotime($order['order_date'])) == $today;
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="view_order.php?id=<?= $order['order_id'] ?>" class="fw-bold"><?= $order['order_number'] ?></a>
                                                <?php if($isNew): ?>
                                                    <span class="badge bg-success ms-1">New</span>
                                                <?php endif; ?>
                                                <div class="text-muted small"><?= date('M j, Y', strtotime($order['order_date'])) ?></div>
                                            </td>
                                            <td><?= $order['customer_name'] ?></td>
                                            <td class="order-value">₹<?= number_format($order['total_amount'], 2) ?></td>
                                            <td><span class="status-badge <?= $statusClass ?>"><?= ucwords(str_replace('_', ' ', $order['status'])) ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Due Orders -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-exclamation-circle"></i> Due & Overdue Orders</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $due_orders->fetch_assoc()): ?>
                                        <?php 
                                        $statusClass = 'status-' . $order['status'];
                                        $isOverdue = $order['delivery_date'] < $today;
                                        $isToday = $order['delivery_date'] == $today;
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="view_order.php?id=<?= $order['order_id'] ?>" class="fw-bold"><?= $order['order_number'] ?></a>
                                                <div class="text-muted small">₹<?= number_format($order['total_amount'], 2) ?></div>
                                            </td>
                                            <td><?= $order['customer_name'] ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?= date('M j, Y', strtotime($order['delivery_date'])) ?>
                                                    <?php if($isOverdue): ?>
                                                        <span class="due-badge">Overdue</span>
                                                    <?php elseif($isToday): ?>
                                                        <span class="badge bg-warning text-dark ms-2">Due Today</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td><span class="status-badge <?= $statusClass ?>"><?= ucwords(str_replace('_', ' ', $order['status'])) ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Order Status Summary -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Order Status Distribution</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Time Period Summary -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Orders by Time Period</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="timePeriodChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Order Status Progress -->
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list-check"></i> Order Status Progress</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="progress-card">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-bold">Pending</span>
                                        <span><?= $stats['pending'] ?> orders</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-warning" role="progressbar" 
                                             style="width: <?= $stats['pending']/($stats['pending']+$stats['in_progress']+$stats['completed']+$stats['delivered'])*100 ?>%" 
                                             aria-valuenow="<?= $stats['pending'] ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="<?= $stats['pending']+$stats['in_progress']+$stats['completed']+$stats['delivered'] ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="progress-card">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-bold">In Progress</span>
                                        <span><?= $stats['in_progress'] ?> orders</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-info" role="progressbar" 
                                             style="width: <?= $stats['in_progress']/($stats['pending']+$stats['in_progress']+$stats['completed']+$stats['delivered'])*100 ?>%" 
                                             aria-valuenow="<?= $stats['in_progress'] ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="<?= $stats['pending']+$stats['in_progress']+$stats['completed']+$stats['delivered'] ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="progress-card">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-bold">Completed</span>
                                        <span><?= $stats['completed'] ?> orders</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: <?= $stats['completed']/($stats['pending']+$stats['in_progress']+$stats['completed']+$stats['delivered'])*100 ?>%" 
                                             aria-valuenow="<?= $stats['completed'] ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="<?= $stats['pending']+$stats['in_progress']+$stats['completed']+$stats['delivered'] ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <script>
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
    
    // Status Distribution Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'In Progress', 'Completed', 'Delivered', 'Cancelled'],
            datasets: [{
                data: [<?= $status_data['pending'] ?>, <?= $status_data['in_progress'] ?>, <?= $status_data['completed'] ?>, <?= $status_data['delivered'] ?>, <?= $status_data['cancelled'] ?>],
                backgroundColor: [
                    '#fff3cd',
                    '#cce5ff',
                    '#d4edda',
                    '#d1ecf1',
                    '#f8d7da'
                ],
                borderColor: [
                    '#856404',
                    '#004085',
                    '#155724',
                    '#0c5460',
                    '#721c24'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });
    
    // Time Period Chart - Updated to include custom range
    const timePeriodCtx = document.getElementById('timePeriodChart').getContext('2d');
    const timePeriodChart = new Chart(timePeriodCtx, {
        type: 'bar',
        data: {
            labels: ['Today', 'Yesterday', 'Last 7 Days', 'Last 30 Days', 'Selected Range'],
            datasets: [{
                label: 'Number of Orders',
                data: [<?= $time_period_data['today'] ?>, <?= $time_period_data['yesterday'] ?>, <?= $time_period_data['last_week'] ?>, <?= $time_period_data['last_month'] ?>, <?= $time_period_data['custom_range'] ?>],
                backgroundColor: [
                    'rgba(67, 97, 238, 0.7)',
                    'rgba(67, 97, 238, 0.5)',
                    'rgba(67, 97, 238, 0.3)',
                    'rgba(67, 97, 238, 0.1)',
                    'rgba(255, 159, 64, 0.7)'
                ],
                borderColor: [
                    'rgba(67, 97, 238, 1)',
                    'rgba(67, 97, 238, 1)',
                    'rgba(67, 97, 238, 1)',
                    'rgba(67, 97, 238, 1)',
                    'rgba(255, 159, 64, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Orders: ${context.raw}`;
                        }
                    }
                }
            }
        }
    });
    </script>
</body>
</html>

<?php
$conn->close();
?>