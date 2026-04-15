<?php
include 'db.php';
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reset_username = trim($_POST["reset_username"]);
    $reset_password = trim($_POST["reset_password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    
    // Validate inputs
    if (empty($reset_username)) {
        $message = "❌ Username is required!";
    } elseif ($reset_password !== $confirm_password) {
        $message = "❌ Passwords do not match!";
    } elseif (strlen($reset_password) < 6) {
        $message = "❌ Password must be at least 6 characters long!";
    } else {
        // Check if user exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $reset_username);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows === 0) {
            $message = "❌ User does not exist!";
        } else {
            $hashed_password = password_hash($reset_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
            $stmt->bind_param("ss", $hashed_password, $reset_username);
            
            if ($stmt->execute()) {
                $message = "✅ Password for user '{$reset_username}' has been reset successfully!";
            } else {
                $message = "❌ Failed to reset password. Please try again.";
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Reset Password | Car Selling System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Bootstrap + Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(135deg, #43cea2, #185a9d);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
    }

    .reset-card {
      background: rgba(255, 255, 255, 0.95);
      padding: 40px 35px;
      border-radius: 16px;
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
      width: 100%;
      max-width: 420px;
      backdrop-filter: blur(10px);
    }

    .reset-card h2 {
      text-align: center;
      font-weight: 700;
      margin-bottom: 30px;
      color: #2c3e50;
      font-size: 28px;
    }

    .form-label {
      font-weight: 600;
      color: #34495e;
      margin-bottom: 8px;
    }

    .form-control {
      border-radius: 10px;
      padding: 14px;
      border: 2px solid #e0e0e0;
      background-color: #f8f9fa;
      transition: none;
    }

    .form-control:focus {
      border-color: #e67e22;
      box-shadow: none;
      background-color: #fff;
    }

    .input-group {
      border-radius: 10px;
      overflow: hidden;
      border: 2px solid #e0e0e0;
    }

    .input-group .form-control {
      border: none;
      background-color: transparent;
    }

    .btn {
      font-weight: 600;
      padding: 14px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      border: none;
      transition: none;
      font-size: 16px;
    }

    .btn-reset {
      background: #e74c3c;
      color: white;
    }

    .btn-reset:hover {
      background: #c0392b;
    }

    .alert {
      font-size: 15px;
      padding: 12px 18px;
      border-radius: 10px;
      margin-bottom: 20px;
      border: none;
    }

    .text-center a {
      font-weight: 500;
      color: #3498db;
      text-decoration: none;
      font-size: 15px;
    }

    .text-center a:hover {
      text-decoration: underline;
      color: #2980b9;
    }
  </style>
</head>
<body>

<div class="reset-card">
  <h2><i class="bi bi-arrow-clockwise me-2"></i>Reset Password</h2>

  <?php if ($message): ?>
    <div class="alert alert-info d-flex align-items-center">
      <i class="bi bi-info-circle-fill me-2"></i><?= htmlspecialchars($message); ?>
    </div>
  <?php endif; ?>

  <!-- Password Reset Form -->
  <form action="reset_password.php" method="post" class="mb-3">
    <div class="mb-3">
      <label class="form-label">Username</label>
      <input type="text" name="reset_username" class="form-control" placeholder="Enter username" required>
    </div>
    <div class="mb-3">
      <label class="form-label">New Password</label>
      <div class="input-group">
        <input type="password" name="reset_password" id="resetPassword" class="form-control" placeholder="Enter new password" required>
        <button type="button" class="btn btn-outline-secondary" id="toggleResetPassword">
          <i class="bi bi-eye-slash" id="resetEyeIcon"></i>
        </button>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Confirm Password</label>
      <div class="input-group">
        <input type="password" name="confirm_password" id="confirmPassword" class="form-control" placeholder="Confirm new password" required>
        <button type="button" class="btn btn-outline-secondary" id="toggleConfirmPassword">
          <i class="bi bi-eye-slash" id="confirmEyeIcon"></i>
        </button>
      </div>
    </div>
    <button type="submit" class="btn btn-reset w-100">
      <i class="bi bi-arrow-clockwise"></i> Reset Password
    </button>
  </form>

  <div class="text-center">
    <a href="login.php"><i class="bi bi-box-arrow-in-right me-1"></i> Back to Login</a>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Toggle reset password visibility
  document.getElementById('toggleResetPassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('resetPassword');
    const eyeIcon = document.getElementById('resetEyeIcon');
    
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
  
  // Toggle confirm password visibility
  document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('confirmPassword');
    const eyeIcon = document.getElementById('confirmEyeIcon');
    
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