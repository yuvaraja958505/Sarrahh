<?php
// Start session and include necessary files
session_start();
include 'includes/db.php';
include 'includes/header.php';

// Handle phone number submission
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['mobile'])) {
    $mobile = trim($_GET['mobile']);
    
    // Validate mobile number
    if (empty($mobile)) {
        die("Please enter a phone number");
    }

    // Store mobile in session for back button
    $_SESSION['search_mobile'] = $mobile;
    
    // Fetch customer details
    $customer_stmt = $conn->prepare("SELECT customer_name, mobile FROM customers WHERE mobile = ?");
    $customer_stmt->bind_param("s", $mobile);
    $customer_stmt->execute();
    $customer_result = $customer_stmt->get_result();
    
    if ($customer_result->num_rows === 0) {
        die("No customer found with this phone number");
    }
    
    $customer = $customer_result->fetch_assoc();
    $customer_name = $customer['customer_name'];
    $customer_mobile = $customer['mobile'];
    $customer_stmt->close();

    // Fetch orders for this mobile number
    $orders_sql = "SELECT 
                    o.order_id, 
                    o.order_number, 
                    s.store_name, 
                    o.order_date, 
                    o.delivery_date_customer, 
                    o.delivery_date_inhouse, 
                    o.status
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.customer_id
                LEFT JOIN stores s ON o.store_id = s.store_id
                WHERE c.mobile = ?
                ORDER BY o.order_date DESC";
    
    $orders_stmt = $conn->prepare($orders_sql);
    $orders_stmt->bind_param("s", $mobile);
    $orders_stmt->execute();
    $orders_result = $orders_stmt->get_result();
    
    // Display orders
    displayOrders($customer_name, $customer_mobile, $orders_result);
    exit;
}

// Display phone number input form if no mobile provided
displayPhoneInput();

function displayPhoneInput() {
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .phone-input-container {
            max-width: 500px;
            margin: 10vh auto 0 auto;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .phone-input-title {
            font-size: 1.8rem;
            color: #333;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .phone-input-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .phone-input-field {
            padding: 12px 15px;
            font-size: 1.2rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-align: center;
        }
        .phone-submit-btn {
            background: #4361ee;
            color: white;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .phone-submit-btn:hover {
            background: #3a56d4;
        }
    </style>
    </head>
    <body>
    <div class="phone-input-container">
        <div class="phone-input-title">Enter Customer Phone Number</div>
        <form method="get" class="phone-input-form">
            <input type="tel" name="mobile" class="phone-input-field" placeholder="Enter phone number" required autofocus>
            <button type="submit" class="phone-submit-btn">Search Orders</button>
        </form>
    </div>
    </body>
    </html>
HTML;
}

function displayOrders($customer_name, $customer_mobile, $orders_result) {
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
    body {
        background-color: #f8f9fa;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }
    .orders-container {
        max-width: 1000px;
        margin: 2rem auto;
        padding: 0 15px;
    }
    .customer-header {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 1.5rem;
    }
    .customer-name {
        font-size: 1.8rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    .customer-mobile {
        font-size: 1.2rem;
        color: #6c757d;
    }
    .orders-table {
        background: white;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .table {
        margin-bottom: 0;
    }
    .table thead th {
        background-color: #f1f5fd;
        color: #212529;
        font-weight: 600;
        padding: 1rem;
    }
    .table tbody td {
        padding: 1rem;
        vertical-align: middle;
    }
    .status-badge {
        padding: 0.35rem 0.65rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: capitalize;
    }
    .status-pending { background-color: #fff3cd; color: #856404; }
    .status-in_progress { background-color: #cce5ff; color: #004085; }
    .status-completed { background-color: #d4edda; color: #155724; }
    .status-delivered { background-color: #d1ecf1; color: #0c5460; }
    .status-cancelled { background-color: #f8d7da; color: #721c24; }
    .view-btn {
        padding: 0.35rem 0.75rem;
        font-size: 0.85rem;
    }
    .empty-state {
        padding: 3rem 1rem;
        text-align: center;
    }
    .empty-state i {
        font-size: 3rem;
        color: #dee2e6;
        margin-bottom: 1rem;
    }
    .back-btn {
        margin-bottom: 1.5rem;
    }
    </style>
    </head>
    <body>
    <div class="orders-container">
        <a href="searchbynumber.php" class="btn btn-outline-secondary back-btn">
            <i class="bi bi-arrow-left"></i> Back to Phone Search
        </a>
        
        <div class="customer-header">
            <div class="customer-name">{$customer_name}</div>
            <div class="customer-mobile">{$customer_mobile}</div>
        </div>
        
        <div class="orders-table">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Store</th>
                        <th>Order Date</th>
                        <th>Delivery Date (Customer)</th>
                        <th>Delivery Date (Inhouse)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
HTML;

    if ($orders_result->num_rows === 0) {
        echo <<<HTML
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>No orders found</h5>
                            <p>No orders found for this phone number</p>
                        </div>
                    </td>
                </tr>
HTML;
    } else {
        while ($order = $orders_result->fetch_assoc()) {
            $statusClass = 'status-' . $order['status'];
            $order_date = date('M j, Y', strtotime($order['order_date']));
            $delivery_customer = $order['delivery_date_customer'] ? date('M j, Y', strtotime($order['delivery_date_customer'])) : '-';
            $delivery_inhouse = $order['delivery_date_inhouse'] ? date('M j, Y', strtotime($order['delivery_date_inhouse'])) : '-';
            
            echo <<<HTML
                <tr>
                    <td>{$order['order_number']}</td>
                    <td>{$order['store_name']}</td>
                    <td>{$order_date}</td>
                    <td>{$delivery_customer}</td>
                    <td>{$delivery_inhouse}</td>
                    <td><span class="status-badge {$statusClass}">{$order['status']}</span></td>
                    <td>
                        <a href="view_order.php?id={$order['order_id']}" class="btn btn-primary btn-sm view-btn">
                            <i class="bi bi-eye"></i> View
                        </a>
                    </td>
                </tr>
HTML;
        }
    }

    echo <<<HTML
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
HTML;
}

// Close connection
$conn->close();
?>