<?php
ob_start(); // Start output buffering at the very top
require_once 'includes/db.php';
include 'includes/header.php';

$store_name = $store_address = $contact_number = $store_code = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_store'])) {
        $store_name = trim($_POST['store_name']);
        $store_address = trim($_POST['store_address']);
        $contact_number = trim($_POST['contact_number']);
        $store_code = trim($_POST['store_code']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($store_name) || empty($store_code)) {
            $error = "Store name and code are required!";
        } else {
            $check_stmt = $conn->prepare("SELECT store_id FROM stores WHERE store_code = ?");
            $check_stmt->bind_param("s", $store_code);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                $error = "Store code already exists!";
            } else {
                $stmt = $conn->prepare("INSERT INTO stores (store_name, store_address, contact_number, store_code, is_active) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $store_name, $store_address, $contact_number, $store_code, $is_active);

                if ($stmt->execute()) {
                    ob_end_clean(); // Clean the buffer before redirect
                    header("Location: add_stores.php?success=Store+added+successfully");
                    exit();
                } else {
                    $error = "Error adding store: " . $conn->error;
                }
            }
        }
    } elseif (isset($_POST['update_store'])) {
        $store_id = $_POST['store_id'];
        $store_name = trim($_POST['store_name']);
        $store_address = trim($_POST['store_address']);
        $contact_number = trim($_POST['contact_number']);
        $store_code = trim($_POST['store_code']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($store_name)) {
            $error = "Store name is required!";
        } else {
            $check_stmt = $conn->prepare("SELECT store_id FROM stores WHERE store_code = ? AND store_id != ?");
            $check_stmt->bind_param("si", $store_code, $store_id);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                $error = "Another store with this code already exists!";
            } else {
                $stmt = $conn->prepare("UPDATE stores SET store_name = ?, store_address = ?, contact_number = ?, store_code = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE store_id = ?");
                $stmt->bind_param("ssssii", $store_name, $store_address, $contact_number, $store_code, $is_active, $store_id);

                if ($stmt->execute()) {
                    ob_end_clean(); // Clean the buffer before redirect
                    header("Location: add_stores.php?success=Store+updated+successfully");
                    exit();
                } else {
                    $error = "Error updating store: " . $conn->error;
                }
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $store_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM stores WHERE store_id = ?");
    $stmt->bind_param("i", $store_id);
    if ($stmt->execute()) {
        ob_end_clean(); // Clean the buffer before redirect
        header("Location: add_stores.php?success=Store+deleted+successfully");
        exit();
    } else {
        $error = "Error deleting store: " . $conn->error;
    }
}

// Check for success message in URL
if (isset($_GET['success'])) {
    $success = urldecode($_GET['success']);
}

$edit_mode = false;
$current_store = null;
if (isset($_GET['edit'])) {
    $store_id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM stores WHERE store_id = ?");
    $stmt->bind_param("i", $store_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $current_store = $result->fetch_assoc();
    $edit_mode = true;
}

$stores = [];
$result = $conn->query("SELECT * FROM stores ORDER BY store_name");
if ($result) {
    $stores = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Store Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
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

.status-active { background-color: #d4edda; color: #155724; }
.status-inactive { background-color: #f8d7da; color: #721c24; }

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

.address-cell {
    max-width: 150px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.address-cell:hover {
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

.form-section {
    background-color: white;
    border-radius: 10px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
}

/* Mobile specific styles */
@media (max-width: 767.98px) {
    .card-header {
        padding: 0.75rem;
    }
    
    .form-section .col-md-6 {
        margin-bottom: 0.75rem;
    }
    
    .table-responsive {
        border: 1px solid #dee2e6;
        border-radius: 8px;
    }
}

/* Desktop specific styles */
@media (min-width: 992px) {
    .main-content {
        padding: 1.5rem;
    }
}
</style>
</head>
<body>
<div class="container-fluid">
    <div class="main-content">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-shop me-2"></i> Store Management</h5>
                <div>
                    <span class="badge bg-light text-dark"><?php echo count($stores); ?> Stores</span>
                </div>
            </div>
            
            <div class="card-body">
                <!-- Form Section -->
                <div class="form-section">
                    <h5 class="mb-3"><i class="bi bi-funnel me-2"></i><?php echo $edit_mode ? 'Edit Store' : 'Add New Store'; ?></h5>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="store_id" value="<?php echo $current_store['store_id']; ?>">
                        <?php endif; ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Store Name*</label>
                                <input type="text" name="store_name" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_store['store_name']) : htmlspecialchars($store_name); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Store Code*</label>
                                <input type="text" name="store_code" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_store['store_code']) : htmlspecialchars($store_code); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_store['contact_number']) : htmlspecialchars($contact_number); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-block">Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active"
                                        <?php echo ($edit_mode && $current_store['is_active']) || !$edit_mode ? 'checked' : ''; ?>>
                                    <label class="form-check-label">Active</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="store_address" class="form-control" rows="2"><?php 
                                    echo $edit_mode ? htmlspecialchars($current_store['store_address']) : htmlspecialchars($store_address); 
                                ?></textarea>
                            </div>
                            <div class="col-12">
                                <?php if ($edit_mode): ?>
                                    <button type="submit" name="update_store" class="btn btn-warning"><i class="bi bi-save me-1"></i> Update</button>
                                    <a href="add_stores.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-1"></i> Cancel</a>
                                <?php else: ?>
                                    <button type="submit" name="add_store" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> Add Store</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Stores Table -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-list-check me-2"></i> All Stores</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="storesTable" class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Contact</th>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($stores)): ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <h5>No stores found</h5>
                                                <p>Add your first store using the form above</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($stores as $store): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($store['store_code']); ?></td>
                                            <td><?php echo htmlspecialchars($store['store_name']); ?></td>
                                            <td><?php echo htmlspecialchars($store['contact_number']); ?></td>
                                            <td class="address-cell" title="<?php echo htmlspecialchars($store['store_address']); ?>">
                                                <?php echo htmlspecialchars(substr($store['store_address'], 0, 30)) . (strlen($store['store_address']) > 30 ? '...' : ''); ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo $store['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                                    <?php echo $store['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <a href="add_stores.php?edit=<?php echo $store['store_id']; ?>" class="btn btn-sm btn-outline-warning me-1" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="add_stores.php?delete=<?php echo $store['store_id']; ?>" class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this store?');" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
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
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function () {
    $('#storesTable').DataTable({
        responsive: true
    });
    
    // Initialize tooltips for address cells
    var addressCells = document.querySelectorAll('.address-cell');
    addressCells.forEach(function(cell) {
        cell.addEventListener('mouseenter', function() {
            if (this.scrollWidth > this.clientWidth) {
                this.classList.add('show-tooltip');
            }
        });
        cell.addEventListener('mouseleave', function() {
            this.classList.remove('show-tooltip');
        });
    });
    
    // Auto-close success alert after 5 seconds
    setTimeout(function() {
        $('.alert-success').fadeTo(500, 0).slideUp(500, function(){
            $(this).remove(); 
        });
    }, 5000);
});
</script>
</body>
</html>
<?php
$conn->close();
ob_end_flush(); // Send the output and turn off buffering
?>