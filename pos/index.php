<?php
session_start();
require "config/db.php";

$error = "";

if (isset($_POST['login'])) {

    $u = trim($_POST['username']);
    $p = trim($_POST['password']);

    if ($u !== '' && $p !== '') {

        $u_esc = mysqli_real_escape_string($conn, $u);
        $p_esc = mysqli_real_escape_string($conn, $p);

        $q = mysqli_query(
            $conn,
            "SELECT id, username 
             FROM admins 
             WHERE username='$u_esc' AND password='$p_esc'
             LIMIT 1"
        );

        if ($row = mysqli_fetch_assoc($q)) {

            $_SESSION['admin_id']       = (int)$row['id'];
            $_SESSION['admin_username'] = $row['username'];

            header("Location: admin/products.php");
            exit;

        } else {
            $error = "Invalid username or password";
        }
    } else {
        $error = "All fields required";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SARRAHH POS Login</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
html, body {
    height: 100%;
    margin: 0;
    font-family: system-ui, -apple-system, sans-serif;
    background: #1f2d3d;
    overflow: hidden;
}

/* ===== FULL SCREEN LAYOUT ===== */
.login-layout {
    height: 100vh;
    display: grid;
    grid-template-columns: 1fr 420px;
}

/* ===== LEFT SIDE ===== */
.login-left {
    background: linear-gradient(135deg, #243b55, #141e30);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 34px;
    font-weight: 800;
    letter-spacing: 2px;
}

/* ===== RIGHT SIDE ===== */
.login-right {
    background: #f4f6f9;
    padding: 60px 46px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

/* ===== CONTENT ===== */
.login-right img {
    max-width: 140px;
    margin-bottom: 20px;
}

.login-right h2 {
    font-weight: 700;
}

.login-right p {
    font-size: 14px;
    color: #666;
    margin-bottom: 30px;
}

/* ===== FORM ===== */
.form-group {
    margin-bottom: 20px;
}

.input-group-text {
    background: #e9edf5;
    border: none;
}

.form-control {
    height: 48px;
    background: #e9edf5;
    border: none;
}

.form-control:focus {
    box-shadow: none;
    background: #e9edf5;
}

.login-btn {
    height: 50px;
    width: 100%;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    color: #fff;
    background: linear-gradient(90deg, #1abc9c, #16a085);
}
</style>
</head>

<body>

<div class="login-layout">

    <!-- LEFT FULL AREA -->
    <div class="login-left">
        SARRAHH POS
    </div>

    <!-- RIGHT FULL AREA -->
    <div class="login-right">

        <img src="Slogo.png" alt="Sarrchh Boutique">

       

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= $error ?></div>
        <?php endif; ?>

        <form method="post">

            <div class="form-group">
                <label>Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-user"></i></span>
                    <input type="text" name="username" class="form-control" required>
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" required>
                </div>
            </div>

            <button type="submit" name="login" class="login-btn mt-2">
                Login
            </button>

        </form>

    </div>

</div>

</body>
</html>
