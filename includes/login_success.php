<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login Successful - Tailor Management</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      background: linear-gradient(to bottom right, #eef1f6, #d2dfff);
    }
    .logo-container {
      text-align: center;
      animation: pulse 2s infinite;
    }
    .logo {
      height: 120px;
      width: auto;
    }
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
  </style>
</head>
<body>
  <div class="logo-container">
    <img src="assets/logo/Slogo.png" alt="Logo" class="logo" />
  </div>

  <script>
    setTimeout(function() {
      window.location.href = "<?= $redirectUrl ?>";
    }, 3000);
  </script>
</body>
</html>