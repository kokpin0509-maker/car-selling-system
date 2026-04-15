<?php
include 'db.php';
session_start();

// Check if the user is logged in and is a buyer
if (!isset($_SESSION["id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "buyer") {
    header("Location: login.php");
    exit();
}

// Get buyer ID from session
$buyer_id = $_SESSION["id"];

// Check if car_id is provided
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["car_id"])) {
    $car_id = $_POST["car_id"];

    // Check if the car is already in favourites
    $checkQuery = "SELECT * FROM favourites WHERE buyer_id = ? AND car_id = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("ii", $buyer_id, $car_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('Car is already in your favourites!'); window.location.href='buyer_dashboard.php';</script>";
    } else {
        // Fetch car details from the cars table
        $carQuery = "SELECT brand, model, price, year, image FROM cars WHERE id = ?";
        $stmt = $conn->prepare($carQuery);
        $stmt->bind_param("i", $car_id);
        $stmt->execute();
        $carResult = $stmt->get_result();

        if ($carRow = $carResult->fetch_assoc()) {
            $brand = $carRow['brand'];
            $model = $carRow['model'];
            $price = $carRow['price'];
            $year = $carRow['year'];
            $image = $carRow['image'];

            // Insert into favourites table
            $insertQuery = "INSERT INTO favourites (buyer_id, car_id, brand, model, price, year, image) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("iissdis", $buyer_id, $car_id, $brand, $model, $price, $year, $image);
            if ($stmt->execute()) {
                echo "<script>alert('Add Favourite Successfully!'); window.location.href='buyer_dashboard.php';</script>";
            } else {
                echo "<script>alert('Failed to add favourite. Please try again.'); window.location.href='buyer_dashboard.php';</script>";
            }
        } else {
            echo "<script>alert('Car not found.'); window.location.href='buyer_dashboard.php';</script>";
        }
    }
} else {
    echo "<script>alert('Invalid request.'); window.location.href='buyer_dashboard.php';</script>";
}
?>
