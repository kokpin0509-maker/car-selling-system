<?php
// Show errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'db.php';
session_start();

// Check if the user is logged in and is a buyer
if (!isset($_SESSION["id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "buyer") {
    header("Location: login.php");
    exit();
}

$buyer_id = $_SESSION["id"];

// Handle favourite deletion
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM favourites WHERE id = ? AND buyer_id = ?");
    $stmt->bind_param("ii", $delete_id, $buyer_id);
    if ($stmt->execute()) {
        echo "<script>alert('Car removed from favourites!'); window.location='favourite_history.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error removing car from favourites.');</script>";
    }
}

// Retrieve favourite cars
$stmt = $conn->prepare(
    "SELECT f.id, c.brand, c.model, c.price, c.year, c.image, c.description
     FROM favourites f
     JOIN cars c ON f.car_id = c.id
     WHERE f.buyer_id = ?"
);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Favourite History | Car Selling System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />

<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    padding: 1.5rem 1rem;
    min-height: 100vh;
    overflow-x: hidden;
  }

  .container {
    background: #ffffff;
    color: #2d3748;
    max-width: 1400px;
    margin: auto;
    padding: 2rem 2.5rem;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
    border: none;
  }

  .page-title {
    text-align: center;
    color: #1a202c;
    font-weight: 700;
    margin-bottom: 2rem;
    font-size: 2rem;
  }

  .page-title i {
    color: #fa709a;
  }

  .top-bar {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 2rem;
  }

  .btn {
    font-weight: 600;
    padding: 0.65rem 1.5rem;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.95rem;
    text-decoration: none;
  }

  .btn-back {
    background: #805ad5;
    color: #ffffff;
  }

  .btn-back:hover {
    background: #6b46c1;
    color: #ffffff;
  }

  .btn-delete {
    background: #f56565;
    color: #ffffff;
  }

  .btn-delete:hover {
    background: #e53e3e;
    color: #ffffff;
  }

  .table-container {
    overflow-x: auto;
    border-radius: 12px;
  }

  .data-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.95rem;
  }

  .data-table thead th {
    background: #2d3748;
    color: #ffffff;
    padding: 1rem 0.75rem;
    text-align: center;
    font-weight: 600;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: none;
  }

  .data-table thead th:first-child {
    border-top-left-radius: 12px;
  }

  .data-table thead th:last-child {
    border-top-right-radius: 12px;
  }

  .data-table tbody td {
    background: #ffffff;
    color: #2d3748;
    padding: 1rem 0.75rem;
    text-align: center;
    vertical-align: middle;
    border-bottom: 1px solid #e2e8f0;
    font-size: 0.9rem;
  }

  .data-table tbody tr:hover td {
    background: #f7fafc;
  }

  .data-table tbody tr:last-child td {
    border-bottom: none;
  }

  .data-table tbody tr:last-child td:first-child {
    border-bottom-left-radius: 12px;
  }

  .data-table tbody tr:last-child td:last-child {
    border-bottom-right-radius: 12px;
  }

  .car-image {
    max-width: 100px;
    height: 70px;
    object-fit: cover;
    border-radius: 8px;
    border: 2px solid #e2e8f0;
  }

  .no-data {
    text-align: center;
    padding: 3rem 1rem;
    color: #718096;
    font-size: 1rem;
    font-style: italic;
  }

  @media (max-width: 992px) {
    .container {
      padding: 1.5rem;
    }

    .page-title {
      font-size: 1.5rem;
    }
  }

  @media (max-width: 768px) {
    body {
      padding: 1rem 0.5rem;
    }

    .container {
      padding: 1.25rem;
    }

    .data-table {
      font-size: 0.85rem;
    }

    .data-table thead th {
      padding: 0.75rem 0.5rem;
      font-size: 0.8rem;
    }

    .data-table tbody td {
      padding: 0.75rem 0.5rem;
    }

    .btn {
      font-size: 0.85rem;
      padding: 0.5rem 1rem;
    }

    .car-image {
      max-width: 80px;
      height: 60px;
    }
  }
</style>

</head>
<body>

  <div class="container">
    <h2 class="page-title"><i class="bi bi-heart-fill"></i> Favourite History</h2>
    <div class="top-bar">
      <a href="buyer_dashboard.php" class="btn btn-back">
        <i class="bi bi-house-door-fill"></i> Back to Dashboard
      </a>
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
            <td><img src="uploads/<?= htmlspecialchars($row["image"]); ?>" alt="Car Image" class="car-image" loading="lazy" /></td>
            <td><?= htmlspecialchars($row["description"]); ?></td>
            <td>
              <a href="favourite_history.php?delete_id=<?= $row['id']; ?>"
                 class="btn btn-delete"
                 onclick="return confirm('Are you sure you want to delete this favourite car?');">
                 <i class="bi bi-trash-fill"></i> Delete
              </a>
            </td>
          </tr>
          <?php endwhile; ?>

          <?php if ($result->num_rows === 0): ?>
          <tr>
            <td colspan="8" class="no-data">
              No favourite cars found.
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>