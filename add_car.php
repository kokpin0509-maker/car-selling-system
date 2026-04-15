<?php
include 'db.php';
session_start();

/* --- Seller guard --- */
if (!isset($_SESSION["id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "seller") {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION["id"];

/* --- Handle form submission --- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $brand       = $_POST["brand"];
    $model       = $_POST["model"];
    $year        = $_POST["year"];
    $price       = $_POST["price"];
    $description = $_POST["description"];

    $image       = $_FILES["image"]["name"];
    $image_tmp   = $_FILES["image"]["tmp_name"];
    $image_size  = $_FILES["image"]["size"];
    $image_type  = strtolower(pathinfo($image, PATHINFO_EXTENSION));

    if (!in_array($image_type, ['jpg','jpeg','png','gif'])) {
        echo "<script>alert('❌ Only JPG, JPEG, PNG, and GIF files are allowed.');</script>"; exit();
    }
    if ($image_size > 5*1024*1024) {
        echo "<script>alert('❌ Image size must be less than 5MB.');</script>"; exit();
    }

    $target_dir  = "uploads/";
    $target_file = $target_dir . basename($image);

    if (move_uploaded_file($image_tmp, $target_file)) {
        $query = "INSERT INTO cars (seller_id, brand, model, year, price, image, description)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt  = $conn->prepare($query);
        $stmt->bind_param("isssiss", $seller_id,$brand,$model,$year,$price,$image,$description);

        if ($stmt->execute()) {
            echo "<script>alert('✅ Car added successfully!'); location='seller_dashboard.php';</script>";
        } else {
            echo "<script>alert('❌ Failed to add car. Please try again.');</script>";
        }
    } else {
        echo "<script>alert('❌ Failed to upload image.');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Car | Car Selling System</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  min-height: 100vh;
  background: linear-gradient(135deg, #1abc9c 0%, #16a085 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  padding: 35px 25px;
}

.main-container {
  width: 100%;
  max-width: 1300px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.form-box {
  width: 100%;
  max-width: 750px;
  background: #ffffff;
  border-radius: 22px;
  padding: 48px 45px;
  border: none;
  box-shadow: 0 18px 45px rgba(0, 0, 0, 0.35);
  margin: 25px;
}

.page-title {
  font-weight: 900;
  text-align: center;
  margin-bottom: 45px;
  color: #1abc9c;
  font-size: 2.4rem;
  padding-bottom: 18px;
  border-bottom: 3px solid #1abc9c;
}

.page-title i {
  color: #1abc9c;
  margin-right: 15px;
}

.form-label {
  font-weight: 800;
  color: #2c3e50;
  margin-bottom: 12px;
  font-size: 1.1rem;
  display: block;
}

.form-control,
textarea,
.form-select,
.form-file {
  border-radius: 14px;
  border: 2px solid #d1d5db;
  padding: 16px 20px;
  background-color: #f8f9fa;
  font-size: 1.1rem;
  width: 100%;
  color: #2c3e50;
}

.form-control:focus,
textarea:focus,
.form-select:focus,
.form-file:focus {
  border-color: #1abc9c;
  box-shadow: 0 0 0 4px rgba(26, 188, 156, 0.15);
  outline: none;
  background-color: #ffffff;
}

.form-file {
  padding: 15px 20px;
}

textarea {
  resize: vertical;
  min-height: 150px;
  line-height: 1.6;
}

.form-group {
  margin-bottom: 28px;
}

.btn-primary-custom {
  font-weight: 800;
  border: none;
  border-radius: 14px;
  padding: 18px 40px;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 15px;
  font-size: 1.2rem;
  cursor: pointer;
  background: #e74c3c;
  color: #ffffff;
  margin-top: 35px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.btn-primary-custom:hover {
  background: #c0392b;
  color: #ffffff;
}

.back-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: #1abc9c;
  text-decoration: none;
  font-weight: 700;
  font-size: 1.1rem;
  padding: 16px 0;
  border-top: 2px solid #e5e7eb;
  margin-top: 25px;
}

.back-link:hover {
  color: #16a085;
  text-decoration: underline;
}

.bi {
  font-size: 1.5rem;
}

.image-note {
  font-size: 0.9rem;
  color: #7f8c8d;
  margin-top: 8px;
  padding-left: 5px;
}

@media (max-width: 1400px) {
  .form-box {
    max-width: 700px;
    padding: 45px 40px;
  }
}

@media (max-width: 1200px) {
  .form-box {
    max-width: 680px;
    padding: 42px 38px;
  }
  
  .page-title {
    font-size: 2.2rem;
  }
}

@media (max-width: 992px) {
  body {
    padding: 30px 22px;
  }
  
  .form-box {
    padding: 38px 35px;
    max-width: 650px;
  }
  
  .page-title {
    font-size: 2rem;
    margin-bottom: 40px;
  }
  
  .btn-primary-custom {
    padding: 17px 35px;
    font-size: 1.15rem;
  }
}

@media (max-width: 768px) {
  body {
    padding: 25px 18px;
  }

  .form-box {
    padding: 35px 30px;
    border-radius: 20px;
    margin: 20px;
  }

  .page-title {
    font-size: 1.8rem;
    margin-bottom: 35px;
  }

  .form-label {
    font-size: 1.05rem;
  }

  .form-control,
  textarea,
  .form-select,
  .form-file {
    font-size: 1.05rem;
    padding: 14px 18px;
  }

  .btn-primary-custom {
    font-size: 1.1rem;
    padding: 16px 30px;
  }

  .form-group {
    margin-bottom: 24px;
  }
  
  .back-link {
    font-size: 1.05rem;
    padding: 14px 0;
  }
  
  .bi {
    font-size: 1.4rem;
  }
}

@media (max-width: 576px) {
  body {
    padding: 20px 15px;
  }

  .form-box {
    padding: 30px 26px;
    border-radius: 18px;
    margin: 15px;
  }

  .page-title {
    font-size: 1.7rem;
    margin-bottom: 30px;
  }

  .btn-primary-custom {
    padding: 15px 28px;
    font-size: 1.05rem;
  }
  
  .back-link {
    font-size: 1rem;
    padding: 12px 0;
  }
  
  .form-control,
  textarea,
  .form-select,
  .form-file {
    padding: 13px 16px;
    font-size: 1rem;
  }
  
  .bi {
    font-size: 1.3rem;
  }
}

@media (max-width: 480px) {
  body {
    padding: 18px 12px;
  }

  .form-box {
    padding: 26px 22px;
  }

  .page-title {
    font-size: 1.5rem;
  }
  
  .btn-primary-custom {
    padding: 14px 24px;
    font-size: 1rem;
  }
  
  .back-link {
    font-size: 0.95rem;
    padding: 10px 0;
  }
}

@media (max-width: 400px) {
  body {
    padding: 15px 10px;
  }

  .form-box {
    padding: 24px 20px;
    border-radius: 16px;
  }

  .page-title {
    font-size: 1.4rem;
  }

  .form-control,
  textarea,
  .form-select,
  .form-file {
    padding: 12px 14px;
    font-size: 0.95rem;
  }
  
  .btn-primary-custom {
    padding: 13px 20px;
    font-size: 0.95rem;
  }
}
</style>
</head>
<body>

<div class="main-container">
  <div class="form-box">
    <h2 class="page-title"><i class="bi bi-plus-circle-fill"></i>ADD NEW CAR</h2>
    <form method="POST" enctype="multipart/form-data" novalidate>
      <div class="form-group">
        <label class="form-label" for="brand">Brand:</label>
        <input type="text" id="brand" name="brand" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="model">Model:</label>
        <input type="text" id="model" name="model" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="year">Year:</label>
        <input type="number" id="year" name="year" class="form-control" required min="1900" max="<?= date('Y'); ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="price">Price (RM):</label>
        <input type="number" id="price" name="price" class="form-control" required step="0.01">
      </div>
      <div class="form-group">
        <label class="form-label" for="image">Image:</label>
        <input type="file" id="image" name="image" class="form-control form-file" accept="image/*" required>
        <div class="image-note">Max size: 5MB | Formats: JPG, PNG, GIF</div>
      </div>
      <div class="form-group">
        <label class="form-label" for="description">Description:</label>
        <textarea id="description" name="description" class="form-control" rows="5" required></textarea>
      </div>

      <button type="submit" class="btn-primary-custom">
        <i class="bi bi-check-circle-fill"></i> ADD CAR
      </button>
      
      <a href="seller_dashboard.php" class="back-link">
        <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
      </a>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>