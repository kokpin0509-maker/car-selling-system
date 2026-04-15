<?php
include 'db.php';
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = password_hash($_POST["password"], PASSWORD_BCRYPT);
    $role = $_POST["role"];
    $contact_number = $_POST["contact_number"];

    $check = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "<div class='alert alert-warning text-center'><i class='bi bi-exclamation-triangle-fill me-1'></i>Username is already taken!</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, contact_number) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $password, $role, $contact_number);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success text-center'><i class='bi bi-check-circle-fill me-1'></i>Registration successful! Please <a href='login.php' class='alert-link'>login</a>.</div>";
        } else {
            $message = "<div class='alert alert-danger text-center'><i class='bi bi-x-circle-fill me-1'></i>Registration failed! Please try again.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register | Car Selling System</title>

  <!-- Bootstrap 5 + Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(135deg, #8e24aa 0%, #5e35b1 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 40px 20px;
    }

    .register-box {
      background: #ffffff;
      padding: 50px 45px;
      border-radius: 20px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 500px;
      margin: 20px;
    }

    .register-box h2 {
      text-align: center;
      margin-bottom: 40px;
      font-weight: 800;
      color: #5e35b1;
      font-size: 2.5rem;
    }

    .form-label {
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 12px;
      font-size: 1.1rem;
    }

    .form-control, .form-select {
      border-radius: 12px;
      padding: 18px 20px;
      border: 2px solid #d1d5db;
      background-color: #f8fafc;
      font-size: 1.05rem;
    }

    .form-control:focus, .form-select:focus {
      border-color: #5e35b1;
      box-shadow: 0 0 0 4px rgba(94, 53, 177, 0.1);
      background-color: #ffffff;
      outline: none;
    }

    .input-group {
      border-radius: 12px;
      overflow: hidden;
      border: 2px solid #d1d5db;
    }

    .input-group .form-control {
      border: none;
      background-color: transparent;
    }

    .btn {
      font-weight: 700;
      padding: 18px 30px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      border: none;
      font-size: 1.15rem;
      text-decoration: none;
      cursor: pointer;
      width: 100%;
    }

    .btn-register {
      background: linear-gradient(135deg, #00c853 0%, #00b248 100%);
      color: #ffffff;
      margin-bottom: 25px;
    }

    .btn-register:hover {
      background: linear-gradient(135deg, #00b248 0%, #009624 100%);
    }

    .btn-login {
      background: linear-gradient(135deg, #ff6f00 0%, #ff8f00 100%);
      color: white;
      margin-top: 20px;
      padding: 16px 25px;
    }

    .btn-login:hover {
      background: linear-gradient(135deg, #ff8f00 0%, #ff6f00 100%);
    }

    .password-toggle-btn {
      background: #f8fafc;
      color: #6b7280;
      border: none;
      padding: 0 22px;
      font-size: 1.2rem;
      cursor: pointer;
    }

    .password-toggle-btn:hover {
      background: #f1f5f9;
      color: #4b5563;
    }

    .alert {
      font-size: 1.05rem;
      padding: 16px 22px;
      border-radius: 12px;
      margin-bottom: 25px;
      border: none;
    }

    .alert-warning {
      background: #fff8e1;
      color: #ff6f00;
      border-left: 5px solid #ff9800;
    }

    .alert-success {
      background: #e8f5e9;
      color: #2e7d32;
      border-left: 5px solid #4caf50;
    }

    .alert-danger {
      background: #ffebee;
      color: #c62828;
      border-left: 5px solid #f44336;
    }

    .alert-link {
      font-weight: 700;
      color: #5e35b1;
      text-decoration: none;
    }

    .alert-link:hover {
      text-decoration: underline;
    }

    @media (max-width: 768px) {
      body {
        padding: 30px 15px;
      }

      .register-box {
        padding: 40px 35px;
        border-radius: 18px;
        margin: 15px;
      }

      .register-box h2 {
        font-size: 2.2rem;
        margin-bottom: 35px;
      }

      .form-label {
        font-size: 1.05rem;
      }

      .form-control, .form-select {
        padding: 16px 18px;
        font-size: 1rem;
      }

      .btn {
        font-size: 1.1rem;
        padding: 16px 25px;
      }
    }

    @media (max-width: 480px) {
      body {
        padding: 20px 10px;
      }

      .register-box {
        padding: 35px 30px;
        border-radius: 16px;
        margin: 10px;
      }

      .register-box h2 {
        font-size: 1.9rem;
        margin-bottom: 30px;
      }

      .form-control, .form-select {
        padding: 14px 16px;
      }

      .btn {
        padding: 14px 20px;
        font-size: 1.05rem;
      }
    }

    @media (max-width: 360px) {
      .register-box {
        padding: 30px 25px;
      }

      .register-box h2 {
        font-size: 1.7rem;
        margin-bottom: 25px;
      }

      .form-control, .form-select {
        padding: 12px 14px;
      }
    }
  </style>
</head>
<body>

<div class="register-box">
  <h2><i class="bi bi-person-plus-fill"></i> Create Account</h2>

  <?= $message; ?>

  <form action="register.php" method="post">
    <div class="mb-4">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
    </div>

    <div class="mb-4">
      <label class="form-label">Password</label>
      <div class="input-group">
        <input type="password" name="password" id="registerPassword" class="form-control" placeholder="Enter your password" required>
        <button type="button" class="password-toggle-btn" id="toggleRegisterPassword">
          <i class="bi bi-eye-slash" id="registerEyeIcon"></i>
        </button>
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label">Contact Number</label>
      <input type="text" name="contact_number" class="form-control" placeholder="Enter your phone number" required>
    </div>

    <div class="mb-4">
      <label class="form-label">Role</label>
      <select name="role" class="form-select" required>
        <option value="">-- Select Role --</option>
        <option value="admin">Admin</option>
        <option value="seller">Seller</option>
        <option value="buyer">Buyer</option>
      </select>
    </div>

    <button type="submit" class="btn btn-register">
      <i class="bi bi-check-circle-fill"></i> Register
    </button>

    <div class="text-center mt-3">
      <a href="login.php" class="btn btn-login">
        <i class="bi bi-box-arrow-in-right"></i> Already have an account? Login
      </a>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  document.getElementById('toggleRegisterPassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('registerPassword');
    const eyeIcon = document.getElementById('registerEyeIcon');
    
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