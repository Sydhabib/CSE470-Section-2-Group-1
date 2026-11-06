<?php
$host = 'localhost';
$username = 'root';
$password = '';

// Test connection
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    echo "Connection failed: " . $conn->connect_error;
} else {
    echo "Success! XAMPP and PHP are connected.";
}
?>