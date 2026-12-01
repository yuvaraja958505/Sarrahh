<?php
// Set error reporting and logging configuration at the very top
ini_set('display_errors', 1); // Enable during development
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/user_management_errors.log');
error_reporting(E_ALL);

// Start output buffering
ob_start();

// Define a function for logging debug information
function debug_log($message, $context = []) {
    $log_file = __DIR__ . '/user_management_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] DEBUG: $message";
    
    if (!empty($context)) {
        $log_message .= " - Context: " . json_encode($context, JSON_PRETTY_PRINT);
    }
    
    $log_message .= PHP_EOL;
    
    file_put_contents($log_file, $log_message, FILE_APPEND);
}

try {
    debug_log("Script started", ['session' => session_id() ?? 'none']);

    require_once 'includes/db.php';
    include 'includes/header.php';

    // Check if session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        debug_log("Session started");
    }

    // Only admin can access this page
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        debug_log("Unauthorized access attempt", ['session_role' => $_SESSION['role'] ?? 'none']);
        header('Location: unauthorized.php');
        exit();
    }

    // Initialize variables
    $username = $name = $phone_number = $aadhar = $password = $confirm_password = '';
    $store_id = '';
    $role = 'user';
    $is_active = 1;
    $error = '';
    $success = '';

    debug_log("Variables initialized");

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        debug_log("POST request received", $_POST);

        if (isset($_POST['add_user'])) {
            debug_log("Add user form submitted");
            
            $username = trim($_POST['username'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $phone_number = trim($_POST['phone_number'] ?? '');
            $aadhar = trim($_POST['aadhar'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $confirm_password = trim($_POST['confirm_password'] ?? '');
            $role = $_POST['role'] ?? 'user';
            $store_id = $_POST['store_id'] ?? '';
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            debug_log("Form data processed", [
                'username' => $username,
                'name' => $name,
                'phone_number' => $phone_number,
                'aadhar' => $aadhar,
                'role' => $role,
                'store_id' => $store_id,
                'is_active' => $is_active
            ]);

            // Validate role
            if (!in_array($role, ['admin', 'staff', 'user'])) {
                $error = "Invalid role selected!";
                debug_log("Validation failed - invalid role", ['error' => $error]);
            }
            elseif (empty($username) || empty($name) || empty($phone_number) || empty($aadhar) || empty($password)) {
                $error = "All fields are required except store assignment!";
                debug_log("Validation failed - empty fields", ['error' => $error]);
            } elseif ($password !== $confirm_password) {
                $error = "Passwords do not match!";
                debug_log("Validation failed - password mismatch", ['error' => $error]);
            } elseif (strlen($password) < 6) {
                $error = "Password must be at least 6 characters long!";
                debug_log("Validation failed - password too short", ['error' => $error]);
            } else {
                // Check if username or aadhar already exists
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR aadhar = ?");
                if (!$check_stmt) {
                    $error = "Database error: " . $conn->error;
                    debug_log("Prepare statement failed", ['error' => $conn->error]);
                } else {
                    $check_stmt->bind_param("ss", $username, $aadhar);
                    $check_stmt->execute();
                    $check_stmt->store_result();

                    if ($check_stmt->num_rows > 0) {
                        $error = "Username or Aadhar number already exists!";
                        debug_log("Validation failed - duplicate user", ['error' => $error]);
                    } else {
                        $hashed_password = md5($password);
                        debug_log("Password hashed");

                        $stmt = $conn->prepare("INSERT INTO users (username, name, phone_number, aadhar, password, role, store_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        if (!$stmt) {
                            $error = "Database error: " . $conn->error;
                            debug_log("Prepare statement failed", ['error' => $conn->error]);
                        } else {
                            $stmt->bind_param("ssssssii", $username, $name, $phone_number, $aadhar, $hashed_password, $role, $store_id, $is_active);

                            if ($stmt->execute()) {
                                debug_log("User added successfully", ['username' => $username]);
                                header("Location: add_masters.php?success=User+added+successfully");
                                exit();
                            } else {
                                $error = "Error adding user: " . $conn->error;
                                debug_log("User addition failed", ['error' => $conn->error]);
                            }
                        }
                    }
                }
            }
        } elseif (isset($_POST['update_user'])) {
            debug_log("Update user form submitted");
            
            $id = $_POST['id'] ?? 0;
            $username = trim($_POST['username'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $phone_number = trim($_POST['phone_number'] ?? '');
            $aadhar = trim($_POST['aadhar'] ?? '');
            $role = $_POST['role'] ?? 'user';
            $store_id = $_POST['store_id'] ?? '';
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            debug_log("Update form data processed", [
                'id' => $id,
                'username' => $username,
                'name' => $name,
                'phone_number' => $phone_number,
                'aadhar' => $aadhar,
                'role' => $role,
                'store_id' => $store_id,
                'is_active' => $is_active
            ]);

            // Validate role
            if (!in_array($role, ['admin', 'staff', 'user'])) {
                $error = "Invalid role selected!";
                debug_log("Validation failed - invalid role", ['error' => $error]);
            }
            elseif (empty($username) || empty($name) || empty($phone_number) || empty($aadhar)) {
                $error = "All fields are required except store assignment!";
                debug_log("Validation failed - empty fields", ['error' => $error]);
            } else {
                // Check if username or aadhar already exists for another user
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR aadhar = ?) AND id != ?");
                if (!$check_stmt) {
                    $error = "Database error: " . $conn->error;
                    debug_log("Prepare statement failed", ['error' => $conn->error]);
                } else {
                    $check_stmt->bind_param("ssi", $username, $aadhar, $id);
                    $check_stmt->execute();
                    $check_stmt->store_result();

                    if ($check_stmt->num_rows > 0) {
                        $error = "Username or Aadhar number already exists for another user!";
                        debug_log("Validation failed - duplicate user", ['error' => $error]);
                    } else {
                        $stmt = $conn->prepare("UPDATE users SET username = ?, name = ?, phone_number = ?, aadhar = ?, role = ?, store_id = ?, is_active = ? WHERE id = ?");
                        if (!$stmt) {
                            $error = "Database error: " . $conn->error;
                            debug_log("Prepare statement failed", ['error' => $conn->error]);
                        } else {
                            $stmt->bind_param("ssssssii", $username, $name, $phone_number, $aadhar, $role, $store_id, $is_active, $id);

                            if ($stmt->execute()) {
                                debug_log("User updated successfully", ['id' => $id]);
                                header("Location: add_masters.php?success=User+updated+successfully");
                                exit();
                            } else {
                                $error = "Error updating user: " . $conn->error;
                                debug_log("User update failed", ['error' => $conn->error]);
                            }
                        }
                    }
                }
            }
        } elseif (isset($_POST['reset_password'])) {
            debug_log("Reset password form submitted");
            
            $id = $_POST['id'] ?? 0;
            $password = trim($_POST['password'] ?? '');
            $confirm_password = trim($_POST['confirm_password'] ?? '');

            debug_log("Password reset data", ['id' => $id]);

            if (empty($password)) {
                $error = "Password field is required!";
                debug_log("Validation failed - empty password", ['error' => $error]);
            } elseif ($password !== $confirm_password) {
                $error = "Passwords do not match!";
                debug_log("Validation failed - password mismatch", ['error' => $error]);
            } elseif (strlen($password) < 6) {
                $error = "Password must be at least 6 characters long!";
                debug_log("Validation failed - password too short", ['error' => $error]);
            } else {
                $hashed_password = md5($password);
                debug_log("Password hashed");

                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if (!$stmt) {
                    $error = "Database error: " . $conn->error;
                    debug_log("Prepare statement failed", ['error' => $conn->error]);
                } else {
                    $stmt->bind_param("si", $hashed_password, $id);

                    if ($stmt->execute()) {
                        debug_log("Password reset successfully", ['id' => $id]);
                        header("Location: add_masters.php?success=Password+reset+successfully");
                        exit();
                    } else {
                        $error = "Error resetting password: " . $conn->error;
                        debug_log("Password reset failed", ['error' => $conn->error]);
                    }
                }
            }
        }
    }

    if (isset($_GET['delete'])) {
        $id = $_GET['delete'];
        debug_log("Delete request received", ['id' => $id]);
        
        // Prevent deleting own account
        if ($id == $_SESSION['id']) {
            $error = "You cannot delete your own account!";
            debug_log("Delete attempt on own account prevented", ['error' => $error]);
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            if (!$stmt) {
                $error = "Database error: " . $conn->error;
                debug_log("Prepare statement failed", ['error' => $conn->error]);
            } else {
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    debug_log("User deleted successfully", ['id' => $id]);
                    header("Location: add_masters.php?success=User+deleted+successfully");
                    exit();
                } else {
                    $error = "Error deleting user: " . $conn->error;
                    debug_log("User deletion failed", ['error' => $conn->error]);
                }
            }
        }
    }

    // Check for success message in URL
    if (isset($_GET['success'])) {
        $success = urldecode($_GET['success']);
        debug_log("Success message received", ['message' => $success]);
    }

    $edit_mode = false;
    $current_user = null;
    if (isset($_GET['edit'])) {
        $id = $_GET['edit'];
        debug_log("Edit request received", ['id' => $id]);
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        if (!$stmt) {
            $error = "Database error: " . $conn->error;
            debug_log("Prepare statement failed", ['error' => $conn->error]);
        } else {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $current_user = $result->fetch_assoc();
            $edit_mode = true;
            
            if ($current_user) {
                debug_log("User data retrieved for editing", ['username' => $current_user['username']]);
            } else {
                debug_log("No user found with ID", ['id' => $id]);
            }
        }
    }

    // Get all users
    $users = [];
    $result = $conn->query("SELECT u.*, s.store_name FROM users u LEFT JOIN stores s ON u.store_id = s.store_id ORDER BY u.name");
    if ($result) {
        $users = $result->fetch_all(MYSQLI_ASSOC);
        debug_log("Retrieved users list", ['count' => count($users)]);
    } else {
        $error = "Error fetching users: " . $conn->error;
        debug_log("Error fetching users", ['error' => $conn->error]);
    }

    // Get all stores for dropdown
    $stores = [];
    $result = $conn->query("SELECT store_id, store_name FROM stores WHERE is_active = 1 ORDER BY store_name");
    if ($result) {
        $stores = $result->fetch_all(MYSQLI_ASSOC);
        debug_log("Retrieved stores list", ['count' => count($stores)]);
    } else {
        $error = "Error fetching stores: " . $conn->error;
        debug_log("Error fetching stores", ['error' => $conn->error]);
    }

} catch (Exception $e) {
    // Log any uncaught exceptions
    error_log("Uncaught exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    debug_log("Uncaught exception", [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    
    // Display a generic error message to the user
    $error = "A system error occurred. Please try again later. Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management</title>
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
.status-admin { background-color: #cfe2ff; color: #084298; }
.status-staff { background-color: #fff3cd; color: #856404; }
.status-user { background-color: #e2e3e5; color: #41464b; }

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

.password-toggle {
    cursor: pointer;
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
                <h5 class="mb-0"><i class="bi bi-people me-2"></i> User Management</h5>
                <div>
                    <span class="badge bg-light text-dark"><?php echo count($users); ?> Users</span>
                </div>
            </div>
            
            <div class="card-body">
                <!-- Form Section -->
                <div class="form-section">
                    <h5 class="mb-3"><i class="bi bi-funnel me-2"></i><?php echo $edit_mode ? 'Edit User' : 'Add New User'; ?></h5>
                    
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
                            <input type="hidden" name="id" value="<?php echo $current_user['id']; ?>">
                        <?php endif; ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Username*</label>
                                <input type="text" name="username" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_user['username']) : htmlspecialchars($username); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full Name*</label>
                                <input type="text" name="name" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_user['name']) : htmlspecialchars($name); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number*</label>
                                <input type="text" name="phone_number" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_user['phone_number']) : htmlspecialchars($phone_number); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Aadhar Number*</label>
                                <input type="text" name="aadhar" class="form-control"
                                       value="<?php echo $edit_mode ? htmlspecialchars($current_user['aadhar']) : htmlspecialchars($aadhar); ?>" required>
                            </div>
                            
                            <?php if (!$edit_mode): ?>
                            <div class="col-md-6">
                                <label class="form-label">Password*</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="password" class="form-control" value="<?php echo htmlspecialchars($password); ?>" required>
                                    <span class="input-group-text password-toggle">
                                        <i class="bi bi-eye"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password*</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" value="<?php echo htmlspecialchars($confirm_password); ?>" required>
                                    <span class="input-group-text password-toggle">
                                        <i class="bi bi-eye"></i>
                                    </span>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-md-6">
                                <label class="form-label">Role*</label>
                                <select name="role" class="form-select" required>
                                    <option value="user" <?php echo ($edit_mode && $current_user['role'] == 'user') || !$edit_mode ? 'selected' : ''; ?>>User</option>
                                    <option value="staff" <?php echo ($edit_mode && $current_user['role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                                    <option value="admin" <?php echo ($edit_mode && $current_user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Assigned Store*</label>
                                <select name="store_id" class="form-select">
                                    <option value="">-- No Store --</option>
                                    <?php foreach ($stores as $store): ?>
                                        <option value="<?php echo $store['store_id']; ?>"
                                            <?php echo ($edit_mode && $current_user['store_id'] == $store['store_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($store['store_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-block">Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                        <?php echo ($edit_mode && $current_user['is_active']) || !$edit_mode ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <?php if ($edit_mode): ?>
                                    <button type="submit" name="update_user" class="btn btn-warning"><i class="bi bi-save me-1"></i> Update</button>
                                    <a href="add_masters.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-1"></i> Cancel</a>
                                    <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                                        <i class="bi bi-key me-1"></i> Reset Password
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="add_user" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> Add User</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Reset Password Modal -->
                <?php if ($edit_mode): ?>
                <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="resetPasswordModalLabel">Reset Password</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST" action="">
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="<?php echo $current_user['id']; ?>">
                                    <div class="mb-3">
                                        <label class="form-label">New Password*</label>
                                        <div class="input-group">
                                            <input type="password" name="password" id="modal_password" class="form-control" required>
                                            <span class="input-group-text password-toggle">
                                                <i class="bi bi-eye"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm Password*</label>
                                        <div class="input-group">
                                            <input type="password" name="confirm_password" id="modal_confirm_password" class="form-control" required>
                                            <span class="input-group-text password-toggle">
                                                <i class="bi bi-eye"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" name="reset_password" class="btn btn-primary">Reset Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Users Table -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-list-check me-2"></i> All Users</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="usersTable" class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Role</th>
                                        <th>Store</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <h5>No users found</h5>
                                                <p>Add your first user using the form above</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                                            <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                                            <td>
                                                <span class="status-badge <?php 
                                                    echo $user['role'] == 'admin' ? 'status-admin' : 
                                                         ($user['role'] == 'staff' ? 'status-staff' : 'status-user'); ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $user['store_name'] ? htmlspecialchars($user['store_name']) : '--'; ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <a href="add_masters.php?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-warning me-1" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($user['id'] != $_SESSION['id']): ?>
                                                    <a href="add_masters.php?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this user?');" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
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
    $('#usersTable').DataTable({
        responsive: true
    });
    
    // Auto-close success alert after 5 seconds
    setTimeout(function() {
        $('.alert-success').fadeTo(500, 0).slideUp(500, function(){
            $(this).remove(); 
        });
    }, 5000);

    // Password toggle functionality
    $(document).on('click', '.password-toggle', function() {
        const inputGroup = $(this).closest('.input-group');
        const input = inputGroup.find('input');
        const icon = $(this).find('i');
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('bi-eye').addClass('bi-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('bi-eye-slash').addClass('bi-eye');
        }
    });
});
</script>
</body>
</html>
<?php
if (isset($conn)) {
    $conn->close();
    debug_log("Database connection closed");
}
ob_end_flush();
?>