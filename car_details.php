<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include 'db.php';
session_start();

if (!isset($_SESSION["id"]) || $_SESSION["role"] !== "buyer") {
    header("Location: login.php");
    exit();
}

$buyer_id = $_SESSION["id"];
$car_id   = $_GET["id"] ?? null;
if (!$car_id) { echo "Car ID is missing."; exit(); }

/* Fetch car & seller */
$stmt = $conn->prepare(
    "SELECT cars.*, users.contact_number, users.id AS seller_id
     FROM cars JOIN users ON cars.seller_id = users.id
     WHERE cars.id = ?"
);
$stmt->bind_param("i", $car_id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();
if (!$car) { echo "Car not found."; exit(); }

$seller_id     = $car["seller_id"];
$seller_phone  = $car["contact_number"];
$whatsapp_link = "https://wa.me/".urlencode($seller_phone).
    "?text=".urlencode("Hello, I'm interested in your {$car['brand']} {$car['model']}.");

/* Send message */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["message"])) {
    $msg = trim($_POST["message"]);
    if ($msg !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $buyer_id, $seller_id, $msg);
        $stmt->execute();
        echo "<script>alert('Message sent successfully'); location='car_details.php?id=$car_id';</script>";
        exit();
    }
}

/* Delete chat */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_messages"])) {
    $stmt = $conn->prepare(
        "DELETE FROM messages WHERE 
         (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)"
    );
    $stmt->bind_param("iiii", $buyer_id, $seller_id, $seller_id, $buyer_id);
    $stmt->execute();
    echo "<script>alert('All messages deleted'); location='car_details.php?id=$car_id';</script>";
    exit();
}

/* Load chat */
$stmt = $conn->prepare(
    "SELECT m.*, u.username AS sender_name
     FROM messages m JOIN users u ON m.sender_id = u.id
     WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)
     ORDER BY m.timestamp ASC"
);
$stmt->bind_param("iiii", $buyer_id, $seller_id, $seller_id, $buyer_id);
$stmt->execute();
$messages = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Car Details | Car Selling System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    background: linear-gradient(135deg, #8E2DE2 0%, #4A00E0 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    color: #333;
    min-height: 100vh;
  }

  .container-wrapper {
    max-width: 1300px;
    margin: 0 auto;
    padding: 20px;
  }

  .main-card {
    background: #ffffff;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
    border: none;
  }

  .page-title {
    text-align: center;
    color: #2c3e50;
    font-weight: 800;
    margin-bottom: 30px;
    font-size: 2.5rem;
  }

  .page-title i {
    color: #8E2DE2;
  }

  .section-title {
    color: #2c3e50;
    font-weight: 700;
    margin-bottom: 20px;
    font-size: 1.8rem;
  }

  .section-title i {
    color: #4A00E0;
  }

  .car-layout {
    display: flex;
    flex-wrap: wrap;
    gap: 35px;
    justify-content: space-between;
    margin-bottom: 40px;
  }

  .car-image-container {
    flex: 1;
    min-width: 300px;
  }

  .car-image-container img {
    width: 100%;
    height: 400px;
    border-radius: 12px;
    object-fit: cover;
    border: 3px solid #f0f0f0;
  }

  .car-details {
    flex: 1;
    min-width: 300px;
    background: #f9f9f9;
    border-radius: 12px;
    padding: 25px;
    border: 1px solid #eaeaea;
  }

  .car-details h3 {
    color: #2c3e50;
    font-weight: 700;
    margin-bottom: 20px;
    font-size: 1.8rem;
    border-bottom: 2px solid #8E2DE2;
    padding-bottom: 10px;
  }

  .car-details p {
    margin-bottom: 15px;
    font-weight: 500;
    color: #555;
    font-size: 1.1rem;
  }

  .car-details p i {
    color: #4A00E0;
    margin-right: 10px;
    width: 20px;
  }

  .btn-group-vertical {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-top: 20px;
  }

  .btn-custom {
    font-weight: 600;
    padding: 12px 20px;
    border: none;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    text-decoration: none;
    color: #fff;
    font-size: 1rem;
    transition: none;
  }

  .btn-back {
    background: #6c5ce7;
  }

  .btn-back:hover {
    background: #5b4fcf;
  }

  .btn-chat {
    background: #e17055;
  }

  .btn-chat:hover {
    background: #d65a3e;
  }

  .btn-whatsapp {
    background: #00b894;
  }

  .btn-whatsapp:hover {
    background: #00a085;
  }

  .btn-send {
    background: #0984e3;
    border-radius: 0 10px 10px 0;
    padding: 12px 25px;
  }

  .btn-send:hover {
    background: #0770c4;
  }

  .btn-delete {
    background: #d63031;
    border-radius: 10px;
    padding: 12px 25px;
  }

  .btn-delete:hover {
    background: #c23636;
  }

  .btn-custom i {
    margin-right: 8px;
    font-size: 1.2rem;
  }

  .chat-container {
    background: #f9f9f9;
    border-radius: 12px;
    padding: 25px;
    border: 1px solid #eaeaea;
  }

  .chat-box {
    height: 350px;
    overflow-y: auto;
    border-radius: 10px;
    background: #fff;
    padding: 20px;
    border: 1px solid #ddd;
    margin-bottom: 20px;
  }

  .message {
    max-width: 80%;
    padding: 12px 18px;
    border-radius: 12px;
    font-size: 1rem;
    margin-bottom: 15px;
    line-height: 1.5;
  }

  .sent {
    background: #dfe6ff;
    color: #2c3e50;
    margin-left: auto;
    border-bottom-right-radius: 4px;
  }

  .received {
    background: #f1f2f6;
    color: #2c3e50;
    margin-right: auto;
    border-bottom-left-radius: 4px;
  }

  .message strong {
    display: block;
    margin-bottom: 5px;
    font-size: 0.9rem;
    color: #636e72;
  }

  .timestamp {
    display: block;
    font-size: 0.8rem;
    color: #888;
    margin-top: 8px;
    text-align: right;
  }

  .no-messages {
    text-align: center;
    padding: 50px 20px;
    color: #888;
    font-style: italic;
    font-size: 1.1rem;
  }

  .chat-input-group {
    display: flex;
    margin-bottom: 20px;
  }

  .chat-input-group input {
    flex: 1;
    padding: 14px 20px;
    border: 2px solid #ddd;
    border-radius: 10px 0 0 10px;
    outline: none;
    font-size: 1rem;
  }

  .chat-input-group input:focus {
    border-color: #0984e3;
  }

  .delete-form {
    display: flex;
    justify-content: center;
  }

  @media (max-width: 992px) {
    .car-layout {
      flex-direction: column;
    }
    
    .car-image-container img {
      height: 350px;
    }
  }

  @media (max-width: 768px) {
    .container-wrapper {
      padding: 15px;
    }
    
    .main-card {
      padding: 20px;
    }
    
    .page-title {
      font-size: 2rem;
    }
    
    .section-title {
      font-size: 1.5rem;
    }
    
    .car-details h3 {
      font-size: 1.5rem;
    }
    
    .chat-box {
      height: 300px;
      padding: 15px;
    }
    
    .btn-custom {
      padding: 10px 15px;
      font-size: 0.95rem;
    }
  }

  @media (max-width: 576px) {
    .page-title {
      font-size: 1.7rem;
    }
    
    .car-image-container img {
      height: 280px;
    }
    
    .chat-box {
      height: 250px;
    }
    
    .message {
      max-width: 90%;
    }
  }
</style>
<script>
  window.onload = () => {
    const chatBox = document.getElementById('chat-box');
    if (chatBox) {
      chatBox.scrollTop = chatBox.scrollHeight;
    }
  };
</script>
</head>
<body>

<div class="container-wrapper">
  <div class="main-card">
    <h2 class="page-title"><i class="bi bi-car-front-fill"></i> Car Details</h2>
    
    <div class="car-layout">
      <div class="car-image-container">
        <img src="uploads/<?= htmlspecialchars($car['image']); ?>" alt="<?= htmlspecialchars($car['model']); ?>">
      </div>
      
      <div class="car-details">
        <h3><?= htmlspecialchars($car['brand'])." ".htmlspecialchars($car['model']); ?></h3>
        <p><i class="bi bi-currency-dollar"></i> Price: RM <?= number_format($car['price'],2); ?></p>
        <p><i class="bi bi-calendar-date"></i> Year: <?= htmlspecialchars($car['year']); ?></p>
        <p><i class="bi bi-card-text"></i> Description: <?= htmlspecialchars($car['description']); ?></p>
        
        <div class="btn-group-vertical">
          <a href="buyer_dashboard.php" class="btn-custom btn-back">
            <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
          </a>
          <a href="#chat-section" class="btn-custom btn-chat">
            <i class="bi bi-chat-left-dots"></i> Contact Seller
          </a>
          <a href="<?= $whatsapp_link; ?>" target="_blank" class="btn-custom btn-whatsapp">
            <i class="bi bi-whatsapp"></i> WhatsApp Seller
          </a>
        </div>
      </div>
    </div>

    <div id="chat-section" class="chat-container">
      <h3 class="section-title"><i class="bi bi-chat-right-text"></i> Live Chat</h3>
      
      <div id="chat-box" class="chat-box" aria-live="polite">
        <?php while ($m = $messages->fetch_assoc()): ?>
          <div class="message <?= $m['sender_id'] == $buyer_id ? 'sent' : 'received'; ?>">
            <strong><?= htmlspecialchars($m['sender_name']); ?>:</strong>
            <?= nl2br(htmlspecialchars($m['message'])); ?>
            <span class="timestamp"><?= htmlspecialchars($m['timestamp']); ?></span>
          </div>
        <?php endwhile; ?>
        <?php if ($messages->num_rows === 0): ?>
          <p class="no-messages">No messages yet. Start chatting!</p>
        <?php endif; ?>
      </div>

      <form method="POST" class="chat-input-group">
        <input type="text" name="message" placeholder="Type your message here..." required>
        <button type="submit" class="btn-custom btn-send">
          <i class="bi bi-send"></i> Send
        </button>
      </form>

      <form method="POST" class="delete-form" onsubmit="return confirm('Delete all messages with this seller?');">
        <button type="submit" class="btn-custom btn-delete">
          <i class="bi bi-trash"></i> Delete All Messages
        </button>
        <input type="hidden" name="delete_messages" value="1">
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>