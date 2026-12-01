<?php
session_start();
include_once "includes/functions.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($_SESSION['username'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'admin_dashboard.php' : 'view_masters.php'));
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = checkLogin($username, $password);

    if ($user) {
        $_SESSION['id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        // Show success message
        $redirectUrl = $user['role'] === 'admin' ? 'admin_dashboard.php' : 'view_masters.php';
        include "includes/login_success.php";
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login - Tailor Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="assets/css/style.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
</head>
<body class="login-bg">
  <div class="container d-flex justify-content-center align-items-center min-vh-100">
    <div class="row w-100 justify-content-center">
      <div class="col-md-8 col-lg-6">
        <?php if ($error): ?>
          <div class="alert alert-danger alert-container animate__animated animate__shakeX" role="alert">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <div class="login-card animate__animated animate__fadeIn">
          <div class="gradient-bar"></div>
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <img src="assets/logo/Slogo.png" alt="Logo" class="logo-img" />
              <h3 class="mt-3 mb-2">Welcome Back</h3>
              <p class="text-muted">Please enter your credentials to login</p>
            </div>

            <form action="" method="POST" autocomplete="off" class="needs-validation" novalidate>
              <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                  <input type="text" name="username" class="form-control" id="username" required
                    value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" />
                  <div class="invalid-feedback">Please enter your username</div>
                </div>
              </div>

              <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                  <input type="password" name="password" class="form-control" id="password" required />
                  <button class="input-group-text toggle-password" type="button">
                    <i class="bi bi-eye-fill"></i>
                  </button>
                  <div class="invalid-feedback">Please enter your password</div>
                </div>
              </div>

              <button type="submit" class="btn btn-gradient w-100 py-2 fw-bold">
                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                Login
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <!-- Bootstrap JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/script.js"></script>
</body>
</html>