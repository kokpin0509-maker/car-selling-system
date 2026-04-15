<?php
include 'db.php';
session_start();

/* ---------- Admin guard ---------- */
if (!isset($_SESSION["id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

/* ---------- Delete car ---------- */
if (isset($_GET['delete_car_id'])) {
    $car_id = intval($_GET['delete_car_id']);
    $stmt = $conn->prepare("DELETE FROM cars WHERE id = ?");
    $stmt->bind_param("i", $car_id);
    $stmt->execute();
    echo "<script>alert('Car deleted.'); location='admin_dashboard.php';</script>";
    exit();
}

/* ---------- Delete user ---------- */
if (isset($_GET['delete_user_id'])) {
    $user_id = intval($_GET['delete_user_id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    echo "<script>alert('User deleted.'); location='admin_dashboard.php';</script>";
    exit();
}

/* ---------- Fetch data ---------- */
$search = $_GET['search'] ?? '';
if ($search !== '') {
    $stmt = $conn->prepare(
        "SELECT cars.*, users.contact_number
         FROM cars JOIN users ON cars.seller_id = users.id
         WHERE cars.brand LIKE ? OR cars.model LIKE ?"
    );
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $cars = $stmt->get_result();
} else {
    $cars = $conn->query("SELECT cars.*, users.contact_number FROM cars JOIN users ON cars.seller_id = users.id");
}
$users = $conn->query("SELECT * FROM users WHERE role!='admin'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  body{
    min-height:100vh;
    background:linear-gradient(135deg,#4facfe,#00f2fe);
    font-family:'Segoe UI',sans-serif;padding:2rem 1rem;color:#fff;
    margin:0;
  }
  /* Header */
  .dashboard-header{
    background:rgba(255,255,255,.25);
    border-radius:24px;
    padding:1.4rem 2rem;
    box-shadow:0 12px 35px rgba(0,0,0,.25);
    backdrop-filter:blur(10px);
  }
  /* Card */
  .card-glass{
    background:rgba(255,255,255,.98);
    border-radius:28px;
    box-shadow:0 18px 45px rgba(0,0,0,.15);
    padding:2.8rem;
    margin-bottom:3.2rem;
    color:#1a1a2e;
  }
  .table img{max-width:110px;border-radius:14px;}
  .table thead{background:#1a202c;color:#fff;}
  /* Buttons base */
  .btn{
    font-weight:600;border:none;border-radius:12px;
    display:flex;align-items:center;justify-content:center;gap:8px;
    font-size:15px;
  }
  /* Specific buttons */
  .btn-edit{background:#4e73df;color:#fff;}
  .btn-delete{background:#e74c3c;color:#fff;}
  .btn-search{background:#f6993f;color:#fff;}
  .btn-logout{background:#6f42c1;color:#fff;}
  @media(max-width:768px){
    .table thead th,.table tbody td{font-size:1rem;padding:14px;}
    .dashboard-header h2{font-size:1.6rem;}
  }
</style>
</head>
<body>

<div class="container-xl">
  <!-- Header -->
  <div class="dashboard-header d-flex justify-content-between align-items-center mb-4">
    <h2 class="m-0"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>
    <a href="logout.php" class="btn btn-logout">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </div>

  <!-- Car Listings -->
  <div class="card-glass">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h4 class="m-0"><i class="bi bi-car-front-fill me-1"></i>Car Listings</h4>
      <form class="d-flex search-box" method="get">
        <input type="text" name="search" class="form-control me-2" placeholder="Search Brand or Model" value="<?= htmlspecialchars($search); ?>">
        <button class="btn btn-search"><i class="bi bi-search"></i> Search</button>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle">
        <thead>
          <tr>
            <th>ID</th><th>Brand</th><th>Model</th><th>Price (RM)</th><th>Year</th>
            <th>Image</th><th>Description</th><th>Contact</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while($car=$cars->fetch_assoc()): ?>
          <tr>
            <td><?= $car['id']; ?></td>
            <td><?= htmlspecialchars($car['brand']); ?></td>
            <td><?= htmlspecialchars($car['model']); ?></td>
            <td>RM <?= number_format($car['price'],2); ?></td>
            <td><?= $car['year']; ?></td>
            <td><img src="uploads/<?= htmlspecialchars($car['image']); ?>" alt="Car"></td>
            <td><?= htmlspecialchars($car['description']); ?></td>
            <td><?= htmlspecialchars($car['contact_number']); ?></td>
            <td class="d-flex flex-column gap-2">
              <a href="edit_car.php?id=<?= $car['id']; ?>" class="btn btn-sm btn-edit">
                <i class="bi bi-pencil-square"></i> Edit
              </a>
              <a href="?delete_car_id=<?= $car['id']; ?>" class="btn btn-sm btn-delete"
                 onclick="return confirm('Delete this car?');">
                <i class="bi bi-trash3-fill"></i> Delete
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Users -->
  <div class="card-glass">
    <h4 class="mb-3"><i class="bi bi-person-x-fill me-1"></i>Delete Users</h4>
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle">
        <thead>
          <tr><th>ID</th><th>Username</th><th>Role</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php while($user=$users->fetch_assoc()): ?>
          <tr>
            <td><?= $user['id']; ?></td>
            <td><?= htmlspecialchars($user['username']); ?></td>
            <td><?= $user['role']; ?></td>
            <td>
              <a href="?delete_user_id=<?= $user['id']; ?>" class="btn btn-sm btn-delete"
                 onclick="return confirm('Delete this user?');">
                <i class="bi bi-trash3-fill"></i> Delete
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>