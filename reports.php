<?php
include 'includes/db.php';
include 'includes/header.php';

// Set default date range (last 30 days)
$default_start = date('Y-m-d', strtotime('-30 days'));
$default_end = date('Y-m-d');

// Get filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : $default_start;
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : $default_end;
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$customer_filter = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

// Validate dates
if ($start_date > $end_date) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

// Build WHERE clause for filters
$where_clauses = ["o.order_date BETWEEN '$start_date' AND '$end_date'"];
if (!empty($status_filter)) {
    $status_list = implode("','", explode(',', $status_filter));
    $where_clauses[] = "o.status IN ('$status_list')";
}
if ($customer_filter > 0) {
    $where_clauses[] = "o.customer_id = $customer_filter";
}
$where_sql = implode(' AND ', $where_clauses);

// Get summary statistics
$summary_sql = "SELECT 
                COUNT(*) as total_orders,
                SUM(o.total_amount) as total_value,
                AVG(o.total_amount) as avg_order_value,
                MIN(o.total_amount) as min_order_value,
                MAX(o.total_amount) as max_order_value
                FROM orders o
                WHERE $where_sql";
$summary_result = $conn->query($summary_sql);
$summary = $summary_result->fetch_assoc();

// Get status distribution
$status_sql = "SELECT 
               o.status, 
               COUNT(*) as count,
               SUM(o.total_amount) as total_value
               FROM orders o
               WHERE $where_sql
               GROUP BY o.status
               ORDER BY count DESC";
$status_result = $conn->query($status_sql);
$status_data = [];
while ($row = $status_result->fetch_assoc()) {
    $status_data[$row['status']] = $row;
}

// Get customer list for filter dropdown
$customers_sql = "SELECT customer_id, customer_name FROM customers ORDER BY customer_name";
$customers_result = $conn->query($customers_sql);

// Get daily order trends
$daily_trend_sql = "SELECT 
                    DATE(o.order_date) as day,
                    COUNT(*) as order_count,
                    SUM(o.total_amount) as daily_value
                    FROM orders o
                    WHERE $where_sql
                    GROUP BY day
                    ORDER BY day";
$daily_trend_result = $conn->query($daily_trend_sql);
$daily_trend_labels = [];
$daily_trend_data = [];
$daily_value_data = [];
while ($row = $daily_trend_result->fetch_assoc()) {
    $daily_trend_labels[] = date('M j', strtotime($row['day']));
    $daily_trend_data[] = $row['order_count'];
    $daily_value_data[] = $row['daily_value'];
}

// Get top customers
$top_customers_sql = "SELECT 
                      c.customer_id,
                      c.customer_name,
                      COUNT(*) as order_count,
                      SUM(o.total_amount) as total_value
                      FROM orders o
                      JOIN customers c ON o.customer_id = c.customer_id
                      WHERE $where_sql
                      GROUP BY c.customer_id
                      ORDER BY total_value DESC
                      LIMIT 5";
$top_customers_result = $conn->query($top_customers_sql);

// Get order details for the report
$orders_sql = "SELECT 
               o.order_id,
               o.order_number,
               o.order_date,
               o.delivery_date,
               o.status,
               o.total_amount,
               c.customer_name,
               c.customer_email,
               c.customer_phone
               FROM orders o
               JOIN customers c ON o.customer_id = c.customer_id
               WHERE $where_sql
               ORDER BY o.order_date DESC";
$orders_result = $conn->query($orders_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Reports</title>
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
            background: white;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: none;
            position: relative;
            overflow: hidden;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--primary);
        }
        
        .stat-card .stat-label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }
        
        .stat-card .stat-icon {
            font-size: 2rem;
            opacity: 0.2;
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
            color: var(--primary);
        }
        
        .filter-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background-color: white;
            color: var(--dark);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            border-radius: 12px 12px 0 0 !important;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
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
        
        .chart-container {
            position: relative;
            height: 300px;
            padding: 1rem;
        }
        
        .badge-filter {
            cursor: pointer;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .badge-filter.active {
            background-color: var(--primary) !important;
        }
        
        .export-btn {
            margin-left: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .stat-card {
                padding: 1.25rem;
            }
            
            .stat-card .stat-value {
                font-size: 1.5rem;
            }
            
            .stat-card .stat-icon {
                font-size: 1.75rem;
                right: 1rem;
                top: 1rem;
            }
            
            .chart-container {
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="dashboard-header">
            <div>
                <h1 class="mb-2"><i class="bi bi-graph-up me-2"></i> Order Analytics & Reports</h1>
                <p class="text-muted mb-0">Detailed order analytics and reporting. Data from <?= date('M j, Y', strtotime($start_date)) ?> to <?= date('M j, Y', strtotime($end_date)) ?></p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filter-card">
            <form method="get" action="reports.php">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="start_date" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?= $start_date ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="end_date" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?= $end_date ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="customer_id" class="form-label">Customer</label>
                        <select class="form-select" id="customer_id" name="customer_id">
                            <option value="0">All Customers</option>
                            <?php while($customer = $customers_result->fetch_assoc()): ?>
                                <option value="<?= $customer['customer_id'] ?>" <?= $customer_filter == $customer['customer_id'] ? 'selected' : '' ?>>
                                    <?= $customer['customer_name'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <label class="form-label">Order Status</label>
                        <div>
                            <span class="badge badge-filter rounded-pill <?= empty($status_filter) || strpos($status_filter, 'pending') !== false ? 'bg-primary active' : 'bg-light text-dark' ?>" 
                                  data-status="pending">Pending</span>
                            <span class="badge badge-filter rounded-pill <?= empty($status_filter) || strpos($status_filter, 'in_progress') !== false ? 'bg-primary active' : 'bg-light text-dark' ?>" 
                                  data-status="in_progress">In Progress</span>
                            <span class="badge badge-filter rounded-pill <?= empty($status_filter) || strpos($status_filter, 'completed') !== false ? 'bg-primary active' : 'bg-light text-dark' ?>" 
                                  data-status="completed">Completed</span>
                            <span class="badge badge-filter rounded-pill <?= empty($status_filter) || strpos($status_filter, 'delivered') !== false ? 'bg-primary active' : 'bg-light text-dark' ?>" 
                                  data-status="delivered">Delivered</span>
                            <span class="badge badge-filter rounded-pill <?= empty($status_filter) || strpos($status_filter, 'cancelled') !== false ? 'bg-primary active' : 'bg-light text-dark' ?>" 
                                  data-status="cancelled">Cancelled</span>
                            <input type="hidden" id="status" name="status" value="<?= $status_filter ?>">
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Summary Stats -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value"><?= $summary['total_orders'] ?></div>
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-icon"><i class="bi bi-cart"></i></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">₹<?= number_format($summary['total_value'], 2) ?></div>
                    <div class="stat-label">Total Value</div>
                    <div class="stat-icon"><i class="bi bi-currency-rupee"></i></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">₹<?= number_format($summary['avg_order_value'], 2) ?></div>
                    <div class="stat-label">Avg. Order Value</div>
                    <div class="stat-icon"><i class="bi bi-graph-up"></i></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">₹<?= number_format($summary['max_order_value'], 2) ?></div>
                    <div class="stat-label">Max Order Value</div>
                    <div class="stat-icon"><i class="bi bi-arrow-up"></i></div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row -->
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i> Order Status Distribution</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-primary export-btn" data-chart="statusChart" data-filename="status-distribution">
                                <i class="bi bi-download"></i> Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i> Daily Order Trends</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-primary export-btn" data-chart="trendChart" data-filename="daily-trends">
                                <i class="bi bi-download"></i> Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Data Tables Row -->
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-people me-2"></i> Top Customers by Value</h5>
                        <a href="customers.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Orders</th>
                                        <th>Total Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($customer = $top_customers_result->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <a href="customer_details.php?id=<?= $customer['customer_id'] ?>"><?= $customer['customer_name'] ?></a>
                                            </td>
                                            <td><?= $customer['order_count'] ?></td>
                                            <td>₹<?= number_format($customer['total_value'], 2) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-check me-2"></i> Status Summary</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-primary" onclick="exportStatusData()">
                                <i class="bi bi-download"></i> Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Orders</th>
                                        <th>Total Value</th>
                                        <th>Avg. Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($status_data as $status => $data): ?>
                                        <?php $statusClass = 'status-' . $status; ?>
                                        <tr>
                                            <td><span class="status-badge <?= $statusClass ?>"><?= ucwords(str_replace('_', ' ', $status)) ?></span></td>
                                            <td><?= $data['count'] ?></td>
                                            <td>₹<?= number_format($data['total_value'], 2) ?></td>
                                            <td>₹<?= number_format($data['total_value']/$data['count'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Details Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-table me-2"></i> Order Details</h5>
                <div>
                    <a href="export_orders.php?<?= http_build_query($_GET) ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-download"></i> Export to Excel
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Order Date</th>
                                <th>Delivery Date</th>
                                <th>Status</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = $orders_result->fetch_assoc()): ?>
                                <?php $statusClass = 'status-' . $order['status']; ?>
                                <tr>
                                    <td><a href="view_order.php?id=<?= $order['order_id'] ?>"><?= $order['order_number'] ?></a></td>
                                    <td>
                                        <div><?= $order['customer_name'] ?></div>
                                        <div class="small text-muted"><?= $order['customer_email'] ?></div>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($order['order_date'])) ?></td>
                                    <td><?= date('M j, Y', strtotime($order['delivery_date'])) ?></td>
                                    <td><span class="status-badge <?= $statusClass ?>"><?= ucwords(str_replace('_', ' ', $order['status'])) ?></span></td>
                                    <td>₹<?= number_format($order['total_amount'], 2) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@1.2.1/dist/chartjs-plugin-zoom.min.js"></script>
    <script>
    // Status filter badges
    document.querySelectorAll('.badge-filter').forEach(badge => {
        badge.addEventListener('click', function() {
            const status = this.getAttribute('data-status');
            const statusInput = document.getElementById('status');
            let currentStatuses = statusInput.value ? statusInput.value.split(',') : [];
            
            if (this.classList.contains('active')) {
                // Remove status from filter
                currentStatuses = currentStatuses.filter(s => s !== status);
                this.classList.remove('active');
                this.classList.remove('bg-primary');
                this.classList.add('bg-light');
                this.classList.add('text-dark');
            } else {
                // Add status to filter
                currentStatuses.push(status);
                this.classList.add('active');
                this.classList.add('bg-primary');
                this.classList.remove('bg-light');
                this.classList.remove('text-dark');
            }
            
            statusInput.value = currentStatuses.join(',');
        });
    });
    
    // Status Distribution Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: [
                'Pending (<?= $status_data['pending']['count'] ?? 0 ?>)', 
                'In Progress (<?= $status_data['in_progress']['count'] ?? 0 ?>)', 
                'Completed (<?= $status_data['completed']['count'] ?? 0 ?>)', 
                'Delivered (<?= $status_data['delivered']['count'] ?? 0 ?>)', 
                'Cancelled (<?= $status_data['cancelled']['count'] ?? 0 ?>)'
            ],
            datasets: [{
                data: [
                    <?= $status_data['pending']['count'] ?? 0 ?>, 
                    <?= $status_data['in_progress']['count'] ?? 0 ?>, 
                    <?= $status_data['completed']['count'] ?? 0 ?>, 
                    <?= $status_data['delivered']['count'] ?? 0 ?>, 
                    <?= $status_data['cancelled']['count'] ?? 0 ?>
                ],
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
                },
                zoom: {
                    zoom: {
                        wheel: {
                            enabled: true,
                        },
                        pinch: {
                            enabled: true
                        },
                        mode: 'xy',
                    }
                }
            },
            cutout: '65%'
        }
    });
    
    // Daily Trend Chart
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    const trendChart = new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($daily_trend_labels) ?>,
            datasets: [
                {
                    label: 'Number of Orders',
                    data: <?= json_encode($daily_trend_data) ?>,
                    backgroundColor: 'rgba(67, 97, 238, 0.7)',
                    borderColor: 'rgba(67, 97, 238, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Daily Value (₹)',
                    data: <?= json_encode($daily_value_data) ?>,
                    backgroundColor: 'rgba(76, 201, 240, 0.7)',
                    borderColor: 'rgba(76, 201, 240, 1)',
                    borderWidth: 1,
                    type: 'line',
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Number of Orders'
                    },
                    ticks: {
                        precision: 0
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Daily Value (₹)'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label === 'Daily Value (₹)') {
                                return `${label}: ₹${context.raw.toLocaleString()}`;
                            }
                            return `${label}: ${context.raw}`;
                        }
                    }
                },
                zoom: {
                    zoom: {
                        wheel: {
                            enabled: true,
                        },
                        pinch: {
                            enabled: true
                        },
                        mode: 'xy',
                    }
                }
            }
        }
    });
    
    // Export chart as image
    document.querySelectorAll('.export-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const chartId = this.getAttribute('data-chart');
            const filename = this.getAttribute('data-filename');
            const chart = Chart.getChart(chartId);
            
            if (chart) {
                const link = document.createElement('a');
                link.download = `${filename}-${new Date().toISOString().slice(0,10)}.png`;
                link.href = chart.toBase64Image('image/png', 1);
                link.click();
            }
        });
    });
    
    // Export status data as CSV
    function exportStatusData() {
        let csv = 'Status,Orders,Total Value,Avg. Value\n';
        
        <?php foreach($status_data as $status => $data): ?>
            csv += `"<?= ucwords(str_replace('_', ' ', $status)) ?>",<?= $data['count'] ?>,<?= $data['total_value'] ?>,<?= number_format($data['total_value']/$data['count'], 2) ?>\n`;
        <?php endforeach; ?>
        
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', `order-status-${new Date().toISOString().slice(0,10)}.csv`);
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    </script>
</body>
</html>

<?php
$conn->close();
?>