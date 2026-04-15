<?php
include 'db.php';
session_start();

if (!isset($_SESSION["id"]) || $_SESSION["role"] !== "seller") {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION["id"];

/* ---------- Delete car ---------- */
if (isset($_GET["delete_id"])) {
    $delete_id = intval($_GET["delete_id"]);
    $check = $conn->prepare("SELECT id FROM cars WHERE id = ? AND seller_id = ?");
    $check->bind_param("ii", $delete_id, $seller_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $check->close();
        $del = $conn->prepare("DELETE FROM cars WHERE id = ? AND seller_id = ?");
        $del->bind_param("ii", $delete_id, $seller_id);
        $del->execute();
        $del->close();
        echo "<script>alert('Car deleted successfully.'); window.location.href='seller_dashboard.php';</script>";
    } else {
        echo "<script>alert('Car not found or unauthorized.');</script>";
    }
}

/* ---------- Send message ---------- */
if (isset($_POST["receiver_id"], $_POST["message"])) {
    $receiver_id = intval($_POST["receiver_id"]);
    $message = trim($_POST["message"]);
    if ($message !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $seller_id, $receiver_id, $message);
        $stmt->execute();
        $stmt->close();
        echo "<script>alert('Message sent successfully.'); window.location.href='seller_dashboard.php?chat_with=$receiver_id';</script>";
    }
}

/* ---------- Delete all messages ---------- */
if (isset($_GET["delete_all_messages"])) {
    $buyer_id = intval($_GET["delete_all_messages"]);
    $stmt = $conn->prepare("DELETE FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)");
    $stmt->bind_param("iiii", $seller_id, $buyer_id, $buyer_id, $seller_id);
    $stmt->execute();
    $stmt->close();
    echo "<script>alert('All messages deleted.'); window.location.href='seller_dashboard.php?chat_with=$buyer_id';</script>";
}

/* ---------- Search & filter ---------- */
$search      = $_GET["search"] ?? '';
$brandFilter = $_GET["brand"]  ?? '';

$query  = "SELECT cars.*, users.contact_number FROM cars JOIN users ON cars.seller_id = users.id WHERE seller_id = ? ORDER BY cars.id ASC";
$params = [$seller_id];
$types  = "i";

if ($search) {
    $query .= " AND (brand LIKE ? OR model LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like;
    $types .= "ss";
}
if ($brandFilter) {
    $query .= " AND brand = ?";
    $params[] = $brandFilter;
    $types   .= "s";
}

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$cars = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

/* ---------- Buyers & chat ---------- */
$buyers = $conn->query("SELECT id, username FROM users WHERE role = 'buyer'");

$chat_with = isset($_GET["chat_with"]) ? intval($_GET["chat_with"]) : null;
$messages = [];
if ($chat_with) {
    $msgStmt = $conn->prepare(
        "SELECT messages.*, users.username 
         FROM messages 
         JOIN users ON messages.sender_id = users.id 
         WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) 
         ORDER BY created_at ASC"
    );
    $msgStmt->bind_param("iiii", $seller_id, $chat_with, $chat_with, $seller_id);
    $msgStmt->execute();
    $messages = $msgStmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Seller Dashboard</title>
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
      min-height: 100vh;
      background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
      color: #ffffff;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding: 30px 25px;
      overflow-x: hidden;
    }

    .container-xl {
      max-width: 1500px;
      width: 100%;
      margin: 0 auto;
    }

    .card-glass {
      background: #ffffff;
      border-radius: 20px;
      padding: 28px 32px;
      color: #2c3e50;
      border: none;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
      margin-bottom: 30px;
    }

    .header-section {
      background: #ffffff;
      border-radius: 20px;
      padding: 25px 30px;
      margin-bottom: 30px;
      border: none;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
    }

    .header-section h2 {
      color: #2980b9;
      font-weight: 800;
      font-size: 2.1rem;
      margin: 0;
    }

    .table {
      margin-bottom: 0;
      font-size: 1rem;
      border-collapse: separate;
      border-spacing: 0;
    }

    .table img {
      width: 140px;
      height: 100px;
      object-fit: cover;
      border-radius: 12px;
      border: 2px solid #dee2e6;
      display: block;
      margin: 0 auto;
    }

    .table thead {
      background: #2980b9;
      color: #ffffff;
    }

    .table thead th {
      font-weight: 700;
      border: none;
      padding: 18px 16px;
      font-size: 0.95rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 3px solid #ffffff;
    }

    .table tbody td {
      padding: 16px 15px;
      vertical-align: middle;
      border-color: #dee2e6;
      background: #ffffff;
    }

    .table tbody tr:hover td {
      background-color: #f8f9fa;
    }

    .btn {
      font-weight: 700;
      padding: 12px 24px;
      border-radius: 12px;
      font-size: 0.95rem;
      border: none;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn-add {
      background: #27ae60;
      color: white;
    }

    .btn-add:hover {
      background: #219653;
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

    .btn-search {
      background: #3498db;
      color: white;
      width: 100%;
    }

    .btn-search:hover {
      background: #2980b9;
      color: white;
    }

    .btn-edit {
      background: #9b59b6;
      color: white;
      width: 100%;
      margin-bottom: 8px;
    }

    .btn-edit:hover {
      background: #8e44ad;
      color: white;
    }

    .btn-delete {
      background: #7f8c8d;
      color: white;
      width: 100%;
    }

    .btn-delete:hover {
      background: #5d6d7e;
      color: white;
    }

    .btn-send {
      background: #2ecc71;
      color: white;
      flex: 1;
    }

    .btn-send:hover {
      background: #27ae60;
      color: white;
    }

    .btn-delete-all {
      background: #e67e22;
      color: white;
      flex: 1;
    }

    .btn-delete-all:hover {
      background: #d35400;
      color: white;
    }

    .form-control, .form-select {
      border-radius: 12px;
      border: 2px solid #dee2e6;
      padding: 12px 16px;
      font-size: 1rem;
      background: #ffffff;
      color: #2c3e50;
    }

    .form-control:focus, .form-select:focus {
      border-color: #3498db;
      box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
      background: #ffffff;
    }

    .chat-box {
      max-height: 350px;
      overflow-y: auto;
      background: #f8f9fa;
      border-radius: 15px;
      padding: 20px;
      border: 2px solid #dee2e6;
    }

    .chat-message {
      padding: 12px 16px;
      border-radius: 12px;
      max-width: 80%;
      margin-bottom: 12px;
      word-break: break-word;
      font-size: 0.95rem;
      line-height: 1.4;
    }

    .chat-message.buyer {
      background: #e3f2fd;
      color: #1565c0;
      margin-right: auto;
      border: 1px solid #bbdefb;
    }

    .chat-message.seller {
      background: #e8f5e8;
      color: #1b5e20;
      margin-left: auto;
      border: 1px solid #c8e6c9;
    }

    .chat-message small {
      font-size: 0.8rem;
      opacity: 0.9;
      font-weight: 600;
    }

    .chat-form textarea {
      resize: none;
      border-radius: 12px;
      min-height: 100px;
    }

    .section-title {
      color: #2980b9;
      font-weight: 800;
      font-size: 1.5rem;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #dee2e6;
    }

    .action-buttons-container {
      display: flex;
      flex-direction: column;
      gap: 8px;
      min-width: 120px;
    }

    @media (max-width: 1600px) {
      .container-xl {
        max-width: 95%;
      }
    }

    @media (max-width: 1400px) {
      .table img {
        width: 130px;
        height: 95px;
      }
    }

    @media (max-width: 1200px) {
      .card-glass {
        padding: 24px 28px;
      }
      
      .header-section {
        padding: 22px 26px;
      }
      
      .header-section h2 {
        font-size: 1.8rem;
      }
      
      .table img {
        width: 120px;
        height: 90px;
      }
    }

    @media (max-width: 992px) {
      body {
        padding: 25px 20px;
      }

      .card-glass {
        padding: 22px 24px;
      }

      .header-section {
        padding: 20px 22px;
      }

      .header-section h2 {
        font-size: 1.6rem;
      }

      .table thead th,
      .table tbody td {
        padding: 14px 12px;
        font-size: 0.9rem;
      }
      
      .table img {
        width: 110px;
        height: 85px;
      }
    }

    @media (max-width: 768px) {
      body {
        padding: 20px 15px;
      }

      .container-xl {
        max-width: 100%;
      }

      .card-glass {
        padding: 20px 22px;
        border-radius: 16px;
      }

      .header-section {
        padding: 18px 20px;
        border-radius: 16px;
      }

      .header-section h2 {
        font-size: 1.5rem;
      }

      .table {
        font-size: 0.9rem;
      }

      .table thead th {
        font-size: 0.85rem;
        padding: 12px 10px;
      }

      .table tbody td {
        padding: 12px 10px;
      }

      .table img {
        width: 100px;
        height: 80px;
      }

      .btn {
        font-size: 0.9rem;
        padding: 10px 20px;
      }

      .section-title {
        font-size: 1.3rem;
      }

      .chat-box {
        max-height: 300px;
        padding: 18px;
      }

      .chat-message {
        font-size: 0.9rem;
      }
    }

    @media (max-width: 576px) {
      body {
        padding: 15px 12px;
      }

      .card-glass {
        padding: 18px 20px;
      }

      .header-section {
        padding: 16px 18px;
      }

      .header-section h2 {
        font-size: 1.4rem;
      }

      .table-responsive {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #dee2e6;
      }

      .table {
        font-size: 0.85rem;
      }

      .table thead th {
        padding: 10px 8px;
        font-size: 0.8rem;
      }

      .table tbody td {
        padding: 10px 8px;
      }

      .table img {
        width: 90px;
        height: 70px;
      }

      .section-title {
        font-size: 1.2rem;
        margin-bottom: 16px;
      }

      .btn {
        padding: 9px 16px;
        font-size: 0.85rem;
      }

      .action-buttons-container {
        min-width: 110px;
      }
    }

    @media (max-width: 480px) {
      body {
        padding: 12px 10px;
      }

      .card-glass {
        padding: 16px 18px;
      }

      .header-section {
        padding: 14px 16px;
      }

      .header-section h2 {
        font-size: 1.3rem;
      }

      .table img {
        width: 80px;
        height: 65px;
      }

      .btn {
        padding: 8px 14px;
        font-size: 0.8rem;
      }
    }

    @media (max-width: 400px) {
      .table img {
        width: 75px;
        height: 60px;
      }
    }
  </style>
</head>
<body>

<div class="container-xl">

  <!-- Header -->
  <div class="header-section">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
      <h2><i class="bi bi-speedometer2"></i> Seller Dashboard</h2>
      <div class="d-flex gap-2">
        <a href="add_car.php" class="btn btn-add">
          <i class="bi bi-plus-circle-fill"></i> Add Car
        </a>
        <a href="logout.php" class="btn btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>
  </div>

  <!-- Search / Filter -->
  <div class="card-glass mb-4">
    <form class="row g-3" method="GET">
      <div class="col-md-5">
        <input type="text" name="search" class="form-control" placeholder="Search brand or model..."
               value="<?= htmlspecialchars($search); ?>">
      </div>
      <div class="col-md-4">
        <select name="brand" class="form-select">
          <option value="">All Brands</option>
          <?php
          $brands = ["Toyota","Honda","BMW","Tesla","Bugatti","BYD","Ferrari","McLaren","Qiantu Motors","Lotus","Proton",
                     "Lamborghini","Xiaomi","Maserati","Volvo","Porsche","Li Auto","Mercedes-Benz","Deus Automobiles",
                     "Koenigsegg","Mazda","Lexus","Bentley"];
          foreach ($brands as $b) {
              $sel = $brandFilter === $b ? 'selected' : '';
              echo "<option value=\"$b\" $sel>$b</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-md-3">
        <button class="btn btn-search">
          <i class="bi bi-search"></i> Search
        </button>
      </div>
    </form>
  </div>

  <!-- Car Listing -->
  <div class="card-glass mb-4">
    <h4 class="section-title"><i class="bi bi-car-front-fill"></i> My Cars</h4>
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Brand</th>
            <th>Model</th>
            <th>Price (RM)</th>
            <th>Year</th>
            <th>Image</th>
            <th>Description</th>
            <th>Contact</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cars as $c): ?>
            <tr>
              <td><?= $c['id']; ?></td>
              <td><?= htmlspecialchars($c['brand']); ?></td>
              <td><?= htmlspecialchars($c['model']); ?></td>
              <td><?= "RM ".number_format($c['price'], 2); ?></td>
              <td><?= $c['year']; ?></td>
              <td><img src="uploads/<?= htmlspecialchars($c['image']); ?>" alt="Car" class="img-fluid"></td>
              <td><?= htmlspecialchars($c['description']); ?></td>
              <td><?= htmlspecialchars($c['contact_number']); ?></td>
              <td>
                <div class="action-buttons-container">
                  <a href="edit_car.php?id=<?= $c['id']; ?>" class="btn btn-edit">
                    <i class="bi bi-pencil-square"></i> Edit
                  </a>
                  <a href="?delete_id=<?= $c['id']; ?>" class="btn btn-delete"
                     onclick="return confirm('Delete this car?');">
                    <i class="bi bi-trash3-fill"></i> Delete
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Chat Section -->
  <div class="card-glass">
    <h4 class="section-title"><i class="bi bi-chat-dots-fill"></i> Live Chat with Buyer</h4>
    <form class="mb-4" method="GET">
      <select name="chat_with" class="form-select" onchange="this.form.submit()">
        <option value="">Select Buyer</option>
        <?php while ($b = $buyers->fetch_assoc()): ?>
          <option value="<?= $b['id']; ?>" <?= $chat_with == $b['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($b['username']); ?>
          </option>
        <?php endwhile; ?>
      </select>
    </form>

    <?php if ($chat_with): ?>
      <div class="chat-box mb-3">
        <?php while ($m = $messages->fetch_assoc()): ?>
          <div class="chat-message <?= $m['sender_id']==$seller_id?'seller':'buyer'; ?>">
            <small class="fw-semibold"><?= htmlspecialchars($m['username']); ?>:</small><br>
            <?= htmlspecialchars($m['message']); ?>
          </div>
        <?php endwhile; ?>
      </div>

      <form method="POST" class="chat-form">
        <textarea class="form-control mb-3" name="message" rows="3" placeholder="Type your message..." required></textarea>
        <input type="hidden" name="receiver_id" value="<?= $chat_with; ?>">
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-send">
            <i class="bi bi-send-fill"></i> Send
          </button>
          <a href="?delete_all_messages=<?= $chat_with; ?>" class="btn btn-delete-all"
             onclick="return confirm('Delete ALL messages with this buyer?')">
            <i class="bi bi-trash3"></i> Delete All
          </a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>