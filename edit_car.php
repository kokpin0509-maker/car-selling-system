<?php
session_start();
include 'db.php';

if (!isset($_SESSION["id"]) || !isset($_SESSION["role"]) || !in_array($_SESSION["role"], ["seller", "admin"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["id"];
$user_role = $_SESSION["role"];
$car = null;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    if ($user_role === 'seller') {
        $query = "SELECT * FROM cars WHERE id = ? AND seller_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $id, $user_id);
    } else {
        $query = "SELECT * FROM cars WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $car = $result->fetch_assoc();

    if (!$car) {
        echo "<script>alert('Car not found or unauthorized access!'); window.location='seller_dashboard.php';</script>";
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = intval($_POST['id']);
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $price = $_POST['price'];
    $year = $_POST['year'];
    $description = $_POST['description'];
    $image = $_POST['current_image'];

    $price = filter_var($price, FILTER_VALIDATE_FLOAT);
    $year = filter_var($year, FILTER_VALIDATE_INT);

    if (!$price || !$year) {
        echo "<script>alert('Please enter valid numeric values for Price and Year.');</script>";
        exit();
    }

    if (!empty($_FILES['image']['name'])) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $image_name = basename($_FILES['image']['name']);
        $image_path = $upload_dir . $image_name;

        $image_type = mime_content_type($_FILES['image']['tmp_name']);
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($image_type, $allowed_types)) {
            echo "<script>alert('Only JPEG, PNG, or GIF images are allowed.');</script>";
            exit();
        }

        if ($_FILES['image']['size'] > 5000000) {
            echo "<script>alert('Image size must be less than 5MB.');</script>";
            exit();
        }

        if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
            $image = $image_name;
        } else {
            echo "<script>alert('Image upload failed!');</script>";
            exit();
        }
    }

    if ($user_role === 'seller') {
        $updateQuery = "UPDATE cars SET brand=?, model=?, price=?, year=?, image=?, description=? WHERE id=? AND seller_id=?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ssdissii", $brand, $model, $price, $year, $image, $description, $id, $user_id);
    } else {
        $updateQuery = "UPDATE cars SET brand=?, model=?, price=?, year=?, image=?, description=? WHERE id=?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ssdissi", $brand, $model, $price, $year, $image, $description, $id);
    }

    if ($stmt->execute()) {
        $redirect = ($user_role === 'admin') ? 'admin_dashboard.php' : 'seller_dashboard.php';
        echo "<script>alert('Car updated successfully!'); window.location='$redirect';</script>";
    } else {
        echo "<script>alert('Error updating car: " . $conn->error . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Edit Car</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />

<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height: 100vh;
    padding: 0;
    overflow-x: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .main-container {
    width: 100%;
    max-width: 100vw;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }

  .form-container {
    width: 100%;
    max-width: 700px;
    background: #ffffff;
    color: #2d3748;
    padding: 40px 35px;
    border-radius: 20px;
    border: none;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
  }

  .page-title {
    font-weight: 700;
    text-align: center;
    color: #1a202c;
    margin-bottom: 35px;
    font-size: 2.2rem;
    padding-bottom: 15px;
    border-bottom: 3px solid #4f46e5;
  }

  .page-title i {
    color: #4f46e5;
    margin-right: 12px;
  }

  .form-group {
    margin-bottom: 22px;
  }

  .form-label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
    font-size: 1rem;
    display: block;
  }

  .form-control,
  textarea,
  .form-select {
    width: 100%;
    padding: 14px 16px;
    border-radius: 12px;
    border: 2px solid #d1d5db;
    font-size: 1rem;
    background-color: #f9fafb;
    color: #111827;
  }

  .form-control:focus,
  textarea:focus,
  .form-select:focus {
    border-color: #4f46e5;
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    background-color: #ffffff;
    outline: none;
  }

  textarea {
    resize: vertical;
    min-height: 130px;
    line-height: 1.5;
  }

  .image-preview {
    display: block;
    margin: 18px auto 0;
    max-width: 100%;
    max-height: 280px;
    border-radius: 12px;
    border: 3px solid #e5e7eb;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
    object-fit: contain;
    background: #f8fafc;
    padding: 8px;
  }

  .btn-primary-custom {
    font-weight: 700;
    border: none;
    padding: 16px 30px;
    font-size: 1.1rem;
    border-radius: 12px;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #ffffff;
    margin-top: 30px;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .btn-primary-custom:hover {
    background: linear-gradient(135deg, #0da271 0%, #047857 100%);
    color: #ffffff;
  }

  .back-link {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: #4f46e5;
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    padding: 12px 0;
    border-top: 1px solid #e5e7eb;
    margin-top: 10px;
  }

  .back-link:hover {
    color: #3730a3;
    text-decoration: underline;
  }

  .bi {
    font-size: 1.3rem;
  }

  @media (max-width: 768px) {
    .main-container {
      padding: 15px;
    }

    .form-container {
      padding: 30px 25px;
      border-radius: 18px;
    }

    .page-title {
      font-size: 1.8rem;
      margin-bottom: 28px;
    }

    .form-label {
      font-size: 0.95rem;
    }

    .form-control,
    textarea,
    .form-select {
      font-size: 0.95rem;
      padding: 12px 14px;
    }

    .btn-primary-custom {
      font-size: 1rem;
      padding: 14px 25px;
    }

    .form-group {
      margin-bottom: 18px;
    }

    .image-preview {
      max-height: 240px;
    }
    
    .back-link {
      font-size: 0.95rem;
    }
  }

  @media (max-width: 480px) {
    .main-container {
      padding: 10px;
    }

    .form-container {
      padding: 25px 20px;
      border-radius: 16px;
    }

    .page-title {
      font-size: 1.5rem;
      margin-bottom: 24px;
    }

    .image-preview {
      max-height: 200px;
    }

    .btn-primary-custom {
      padding: 13px 20px;
      font-size: 0.95rem;
    }
    
    .back-link {
      font-size: 0.9rem;
      padding: 10px 0;
    }
  }

  @media (max-width: 360px) {
    .form-container {
      padding: 20px 15px;
    }

    .page-title {
      font-size: 1.3rem;
    }

    .form-control,
    textarea,
    .form-select {
      padding: 10px 12px;
    }
  }
</style>
</head>
<body>

<div class="main-container">
  <div class="form-container">
    <h2 class="page-title"><i class="bi bi-pencil-square"></i>EDIT CAR DETAILS</h2>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= htmlspecialchars($car['id']); ?>" />
      <input type="hidden" name="current_image" value="<?= htmlspecialchars($car['image']); ?>" />

      <div class="form-group">
        <label class="form-label" for="brand">Brand:</label>
        <input type="text" id="brand" name="brand" class="form-control" value="<?= htmlspecialchars($car['brand']); ?>" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="model">Model:</label>
        <input type="text" id="model" name="model" class="form-control" value="<?= htmlspecialchars($car['model']); ?>" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="price">Price (RM):</label>
        <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" value="<?= htmlspecialchars($car['price']); ?>" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="year">Year:</label>
        <input type="number" id="year" name="year" class="form-control" min="1900" max="2099" value="<?= htmlspecialchars($car['year']); ?>" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="image">Image:</label>
        <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/gif" />
        <img src="<?= !empty($car['image']) ? 'uploads/' . htmlspecialchars($car['image']) : 'default.jpg'; ?>" alt="Current Car Image" class="image-preview mt-3" />
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Description:</label>
        <textarea id="description" name="description" class="form-control" required><?= htmlspecialchars($car['description']); ?></textarea>
      </div>

      <button type="submit" class="btn-primary-custom">
        <i class="bi bi-check-circle-fill"></i> UPDATE CAR
      </button>
      
      <a href="<?= $_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'seller_dashboard.php'; ?>" class="back-link">
        <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
      </a>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>