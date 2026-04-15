<?php
include 'db.php';
session_start();

if (!isset($_SESSION["id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "buyer") {
    header("Location: login.php");
    exit();
}

$buyer_id = $_SESSION["id"];
$search = $_GET["search"] ?? "";
$brandFilter = $_GET["brand"] ?? "";

$query = "SELECT * FROM cars WHERE (brand LIKE ? OR model LIKE ?)";
$params = ["%$search%", "%$search%"];

if (!empty($brandFilter)) {
    $query .= " AND brand = ?";
    $params[] = $brandFilter;
}

$stmt = $conn->prepare($query);
$stmt->bind_param(str_repeat("s", count($params)), ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Buyer Dashboard | Car Selling System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #0f2027 0%, #203a43 100%);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding: 2rem 1.5rem;
      color: #2d3748;
      min-height: 100vh;
    }

    .container {
      max-width: 1300px;
      background: #ffffff;
      border-radius: 18px;
      padding: 2.2rem 2.8rem;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
      border: none;
      margin: 0 auto;
    }

    .page-title {
      text-align: center;
      margin-bottom: 2.2rem;
      font-weight: 800;
      color: #1a202c;
      font-size: 2rem;
    }

    .page-title i {
      color: #3498db;
    }

    .top-bar {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 1.2rem;
      margin-bottom: 2.2rem;
      background: #f8f9fa;
      padding: 1.5rem;
      border-radius: 14px;
      border: 2px solid #dee2e6;
    }

    .search-form {
      flex-grow: 1;
      display: flex;
      flex-wrap: wrap;
      gap: 0.8rem;
      align-items: center;
    }

    .form-control, .form-select {
      flex-grow: 1;
      min-width: 200px;
      padding: 0.75rem 1.1rem;
      border-radius: 10px;
      border: 2px solid #ced4da;
      font-size: 0.95rem;
      background: #ffffff;
    }

    .form-control:focus, .form-select:focus {
      border-color: #3498db;
      box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
      outline: none;
    }

    .btn {
      font-weight: 700;
      padding: 0.75rem 1.8rem;
      border-radius: 10px;
      border: none;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.6rem;
      font-size: 0.95rem;
    }

    .btn-search {
      background: #2ecc71;
      color: white;
    }

    .btn-search:hover {
      background: #27ae60;
      color: white;
    }

    .btn-logout {
      background: #e74c3c;
      color: white;
    }

    .btn-logout:hover {
      background: #c0392b;
      color: white;
    }

    .btn-favourite {
      background: #f39c12;
      color: white;
    }

    .btn-favourite:hover {
      background: #d68910;
      color: white;
    }

    .btn-add-fav {
      background: #e84393;
      color: white;
      width: 100%;
      margin-bottom: 0.6rem;
    }

    .btn-add-fav:hover {
      background: #d63031;
      color: white;
    }

    .btn-view {
      background: transparent;
      border: 2px solid #3498db;
      color: #3498db;
      width: 100%;
    }

    .btn-view:hover {
      background: #3498db;
      color: white;
      border-color: #3498db;
    }

    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 0.8rem;
    }

    .table-container {
      overflow-x: auto;
      border-radius: 12px;
      border: 2px solid #dee2e6;
    }

    .data-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }

    .data-table thead th {
      background: #2c3e50;
      color: #ffffff;
      padding: 1.1rem 0.9rem;
      text-align: center;
      font-weight: 700;
      font-size: 0.95rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border: none;
    }

    .data-table thead th:first-child {
      border-top-left-radius: 10px;
    }

    .data-table thead th:last-child {
      border-top-right-radius: 10px;
    }

    .data-table tbody td {
      background: #ffffff;
      padding: 1.1rem 0.9rem;
      text-align: center;
      vertical-align: middle;
      border-bottom: 1px solid #dee2e6;
      font-size: 0.95rem;
    }

    .data-table tbody tr:hover td {
      background: #f8f9fa;
    }

    .data-table tbody tr:last-child td {
      border-bottom: none;
    }

    .data-table tbody tr:last-child td:first-child {
      border-bottom-left-radius: 10px;
    }

    .data-table tbody tr:last-child td:last-child {
      border-bottom-right-radius: 10px;
    }

    .car-image {
      max-width: 110px;
      height: 75px;
      object-fit: cover;
      border-radius: 8px;
      border: 2px solid #dee2e6;
    }

    .no-data {
      text-align: center;
      padding: 3rem 1rem;
      color: #6c757d;
      font-size: 1.1rem;
    }

    .action-cell {
      min-width: 180px;
    }

    .action-cell-content {
      display: flex;
      flex-direction: column;
      gap: 0.6rem;
      align-items: center;
    }

    @media (max-width: 1200px) {
      .container {
        padding: 2rem 2.2rem;
      }
    }

    @media (max-width: 992px) {
      .container {
        padding: 1.6rem 1.8rem;
        max-width: 95%;
      }

      .page-title {
        font-size: 1.7rem;
        margin-bottom: 1.8rem;
      }

      .top-bar {
        flex-direction: column;
        align-items: stretch;
        padding: 1.3rem;
        gap: 1rem;
      }

      .search-form {
        flex-direction: column;
        width: 100%;
      }

      .form-control, .form-select {
        width: 100%;
        min-width: 100%;
      }

      .btn-search {
        width: 100%;
      }

      .action-buttons {
        width: 100%;
        gap: 0.6rem;
      }

      .btn-favourite,
      .btn-logout {
        flex: 1;
      }
    }

    @media (max-width: 768px) {
      body {
        padding: 1.5rem 1rem;
      }

      .container {
        padding: 1.4rem;
        border-radius: 14px;
      }

      .page-title {
        font-size: 1.5rem;
      }

      .data-table thead th {
        padding: 0.9rem 0.7rem;
        font-size: 0.85rem;
      }

      .data-table tbody td {
        padding: 0.9rem 0.7rem;
        font-size: 0.85rem;
      }

      .btn {
        font-size: 0.85rem;
        padding: 0.65rem 1.3rem;
      }

      .car-image {
        max-width: 90px;
        height: 65px;
      }

      .action-cell {
        min-width: 160px;
      }
    }

    @media (max-width: 576px) {
      body {
        padding: 1rem 0.8rem;
      }

      .container {
        padding: 1.2rem;
      }

      .page-title {
        font-size: 1.3rem;
        margin-bottom: 1.4rem;
      }

      .top-bar {
        padding: 1.1rem;
      }

      .btn {
        padding: 0.6rem 1.1rem;
        font-size: 0.8rem;
      }

      .car-image {
        max-width: 75px;
        height: 55px;
      }

      .action-cell {
        min-width: 140px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="page-title"><i class="bi bi-speedometer2"></i> Buyer Dashboard</h2>
    
    <div class="top-bar">
      <form method="GET" class="search-form">
        <input type="text" name="search" class="form-control" placeholder="Search by Brand or Model..." value="<?= htmlspecialchars($search); ?>" />
        <select name="brand" class="form-select">
          <option value="">All Brands</option>
          <?php
          $brands = ["Bugatti", "Toyota", "Honda", "Proton", "Ferrari", "BYD", "McLaren", "Maserati", "Qiantu Motors", "Lamborghini", "Xiaomi", "Tesla", "BMW", "Volvo", "Mercedes", "Porsche", "Li Auto", "Lexus","Bentley"];
          foreach ($brands as $brand) {
              $selected = ($brandFilter == $brand) ? "selected" : "";
              echo "<option value=\"$brand\" $selected>$brand</option>";
          }
          ?>
        </select>
        <button type="submit" class="btn btn-search">
          <i class="bi bi-search"></i> Search
        </button>
      </form>
      <div class="action-buttons">
        <a href="favourite_history.php" class="btn btn-favourite">
          <i class="bi bi-star-fill"></i> Favourite History
        </a>
        <a href="logout.php" class="btn btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>

    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Brand</th>
            <th>Model</th>
            <th>Price (RM)</th>
            <th>Year</th>
            <th>Image</th>
            <th>Description</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row["id"]; ?></td>
            <td><?= htmlspecialchars($row["brand"]); ?></td>
            <td><?= htmlspecialchars($row["model"]); ?></td>
            <td>RM <?= number_format($row["price"], 2); ?></td>
            <td><?= $row["year"]; ?></td>
            <td><img src="uploads/<?= htmlspecialchars($row["image"]); ?>" alt="Car Image" class="car-image" /></td>
            <td><?= htmlspecialchars($row["description"]); ?></td>
            <td class="action-cell">
              <div class="action-cell-content">
                <form action="add_favourite.php" method="POST" style="width: 100%;">
                  <input type="hidden" name="car_id" value="<?= $row["id"]; ?>">
                  <button type="submit" class="btn btn-add-fav">
                    <i class="bi bi-heart-fill"></i> Add Favourite
                  </button>
                </form>
                <a href="car_details.php?id=<?= $row["id"]; ?>" class="btn btn-view">
                  <i class="bi bi-eye-fill"></i> View Details
                </a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
          <?php if ($result->num_rows === 0): ?>
          <tr>
            <td colspan="8" class="no-data">No cars found matching your criteria.</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>