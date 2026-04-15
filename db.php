<?php
$servername = "localhost";  // Change if needed
$username = "root";         // Change to your database username
$password = "123456";             // Change to your database password
$dbname = "car_selling_system";    // Change to your actual database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}
?>
