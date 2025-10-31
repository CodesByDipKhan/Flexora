<?php
// db_connection.php

$servername = "localhost"; // Your database server name, usually 'localhost'
$username = "root";        // Your database username (default for XAMPP/WAMP is 'root')
$password = "";            // Your database password (default for XAMPP/WAMP is empty)
$dbname = "pft";           // The database name we just created

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// Set character set to UTF-8 for proper handling of diverse characters
$conn->set_charset("utf8mb4");

// You can remove the line below after confirming connection is successful
// echo "Database connected successfully!";
?>