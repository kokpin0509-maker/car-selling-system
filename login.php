<?php
include 'db.php';          
session_start();
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST["reset_specific_user"])) {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user["password"])) {
            session_regenerate_id(true);
            $_SESSION["id"]       = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"]     = $user["role"];

            echo "<script>
                    alert('✅ Login Successfully');
                    window.location.href = '" . (
                        $user["role"] == "admin"  ? "admin_dashboard.php"  :
                        ($user["role"] == "seller" ? "seller_dashboard.php" : "buyer_dashboard.php")
                    ) . "';
                  </script>";
            exit();
        } else {
            $message = "❌ Incorrect password!";
        }
    } else {
        $message = "⚠️ Username not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Car Selling System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #0d47a1 0%, #1a237e 100%);
      min-height: 100vh;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      overflow-x: hidden;
    }

    .main-container {
      width: 100%;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 20px;
    }

    .login-card {
      background: #ffffff;
      padding: 60px 50px;
      border-radius: 16px;
      width: 100%;
      max-width: 520px;
      border: none;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
      margin: 20px;
    }

    .login-card h2 {
      text-align: center;
      font-weight: 800;
      margin-bottom: 45px;
      color: #0d47a1;
      font-size: 2.4rem;
    }

    .form-label {
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 10px;
      font-size: 1.05rem;
    }

    .form-control {
      border-radius: 10px;
      padding: 16px 20px;
      border: 2px solid #d1d5db;
      background-color: #f8fafc;
      font-size: 1rem;
      color: #1f2937;
      width: 100%;
    }

    .form-control:focus {
      border-color: #0d47a1;
      box-shadow: 0 0 0 3px rgba(13, 71, 161, 0.1);
      background-color: #ffffff;
      outline: none;
    }

    .input-group {
      border-radius: 10px;
      overflow: hidden;
      border: 2px solid #d1d5db;
    }

    .input-group .form-control {
      border: none;
      background-color: transparent;
    }

    .btn {
      font-weight: 700;
      padding: 16px 30px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      border: none;
      font-size: 1.1rem;
      text-decoration: none;
      cursor: pointer;
    }

    .btn-login {
      background: linear-gradient(135deg, #d81b60 0%, #c2185b 100%);
      color: #ffffff;
      width: 100%;
      margin-bottom: 25px;
    }

    .btn-login:hover {
      background: linear-gradient(135deg, #c2185b 0%, #ad1457 100%);
    }

    .alert {
      font-size: 1rem;
      padding: 14px 20px;
      border-radius: 10px;
      margin-bottom: 25px;
      border: none;
      background: #ffeef0;
      color: #c62828;
      border-left: 4px solid #c62828;
    }

    .text-center a {
      font-weight: 600;
      color: #0d47a1;
      text-decoration: none;
      font-size: 1rem;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 0;
    }

    .text-center a:hover {
      color: #1a237e;
      text-decoration: underline;
    }

    .password-toggle-btn {
      background: #f8fafc;
      color: #6b7280;
      border: none;
      padding: 0 20px;
      font-size: 1.1rem;
      cursor: pointer;
    }

    .password-toggle-btn:hover {
      background: #f1f5f9;
      color: #4b5563;
    }

    .reset-btn {
      background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
      color: white;
      margin-top: 15px;
      width: 100%;
    }

    .reset-btn:hover {
      background: linear-gradient(135deg, #f57c00 0%, #ef6c00 100%);
    }

    .register-btn {
      background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
      color: white;
      margin-top: 10px;
      width: 100%;
    }

    .register-btn:hover {
      background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
    }

    @media (max-width: 768px) {
      .main-container {
        padding: 30px 15px;
      }

      .login-card {
        padding: 50px 40px;
        border-radius: 14px;
        margin: 15px;
      }

      .login-card h2 {
        font-size: 2rem;
        margin-bottom: 40px;
      }

      .form-label {
        font-size: 1rem;
      }

      .form-control {
        font-size: 0.95rem;
        padding: 14px 18px;
      }

      .btn {
        font-size: 1rem;
        padding: 14px 25px;
      }
    }

    @media (max-width: 480px) {
      .main-container {
        padding: 20px 10px;
      }

      .login-card {
        padding: 40px 30px;
        border-radius: 12px;
        margin: 10px;
      }

      .login-card h2 {
        font-size: 1.7rem;
        margin-bottom: 35px;
      }

      .form-control {
        padding: 12px 16px;
      }

      .btn {
        padding: 12px 20px;
        font-size: 0.95rem;
      }
    }

    @media (max-width: 360px) {
      .login-card {
        padding: 35px 25px;
      }

      .login-card h2 {
        font-size: 1.5rem;
        margin-bottom: 30px;
      }

      .form-control {
        padding: 10px 14px;
      }
    }
  </style>
</head>
<body>

<div class="main-container">
  <div class="login-card">
    <h2><i class="bi bi-box-arrow-in-right"></i> LOGIN</h2>

    <?php if ($message): ?>
      <div class="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($message); ?>
      </div>
    <?php endif; ?>

    <form action="login.php" method="post">
      <div class="mb-4">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-group">
          <input type="password" name="password" id="loginPassword" class="form-control" placeholder="Enter your password" required>
          <button type="button" class="password-toggle-btn" id="toggleLoginPassword">
            <i class="bi bi-eye-slash" id="loginEyeIcon"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-login">
        <i class="bi bi-shield-lock-fill"></i> LOGIN
      </button>
    </form>

    <div class="text-center">
      <a href="reset_password.php" class="btn reset-btn">
        <i class="bi bi-arrow-clockwise"></i> Reset Password
      </a>
    </div>
    
    <div class="text-center mt-3">
      <a href="register.php" class="btn register-btn">
        <i class="bi bi-person-plus-fill"></i> Don't have an account? Register
      </a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  document.getElementById('toggleLoginPassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('loginPassword');
    const eyeIcon = document.getElementById('loginEyeIcon');
    
    if (passwordInput.type === 'password') {
      passwordInput.type = 'text';
      eyeIcon.classList.remove('bi-eye-slash');
      eyeIcon.classList.add('bi-eye');
    } else {
      passwordInput.type = 'password';
      eyeIcon.classList.remove('bi-eye');
      eyeIcon.classList.add('bi-eye-slash');
    }
  });
</script>
</body>
</html>